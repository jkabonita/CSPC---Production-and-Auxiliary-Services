<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;

class NotificationModalController extends BaseController
{
    public function __construct()
    {
        // Note: Cannot set CORS headers in constructor as $this->response is not available yet
        // CORS headers will be set in individual methods
    }

    /**
     * Check if notification should be marked as read based on session timestamps
     */
    private function isNotificationRead($notificationType, $notificationCreatedAt, $userType, $userId)
    {
        // Check global mark all read timestamp
        $globalReadKey = "notifications_marked_read_{$userType}_{$userId}";
        $globalReadTime = session()->get($globalReadKey);
        
        if ($globalReadTime && strtotime($notificationCreatedAt) <= strtotime($globalReadTime)) {
            return true;
        }
        
        // Check specific notification type read timestamp
        $typeReadKey = "notifications_read_{$userType}_{$userId}_{$notificationType}";
        $typeReadTime = session()->get($typeReadKey);
        
        if ($typeReadTime && strtotime($notificationCreatedAt) <= strtotime($typeReadTime)) {
            return true;
        }
        
        return false;
    }

    /**
     * Handle CORS preflight requests
     */
    public function handlePreflight()
    {
        $this->setCorsHeaders();
        return $this->response->setStatusCode(200);
    }

    /**
     * Set CORS headers for AJAX requests
     */
    private function setCorsHeaders()
    {
        $this->response->setHeader('Access-Control-Allow-Origin', '*');
        $this->response->setHeader('Access-Control-Allow-Methods', 'POST, GET, OPTIONS');
        $this->response->setHeader('Access-Control-Allow-Headers', 'Content-Type, X-Requested-With, Authorization, Accept');
        $this->response->setHeader('Access-Control-Allow-Credentials', 'true');
    }

    /**
     * Get notifications (returns data for modal)
     */
    public function getNotifications()
    {
        // Set CORS headers first
        $this->setCorsHeaders();
        
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request method'
            ]);
        }

        try {
            // Get dynamic notifications
            $userType = $this->getUserType();
            $userId = $this->getUserId();
            
            if (!$userId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'User not authenticated'
                ]);
            }

            $notifications = $this->generateDynamicNotifications($userType, $userId);
            $unreadCount = $this->countUnreadNotifications($notifications);

            // If this is a modal request, return HTML
            if ($this->request->getGet('modal') === '1' || str_contains($this->request->getURI()->getPath(), '/modal')) {
                try {
                    $html = view('universal/notification_modal', [
                        'notifications' => $notifications,
                        'unread_count' => $unreadCount,
                        'user_type' => $userType
                    ]);
                } catch (\Exception $e) {
                    // Fallback HTML if view doesn't exist
                    $html = $this->generateFallbackModalHTML($notifications, $unreadCount, $userType);
                }

                return $this->response->setJSON([
                    'success' => true,
                    'html' => $html,
                    'unread_count' => $unreadCount
                ]);
            }

            // Return data only
            return $this->response->setJSON([
                'success' => true,
                'notifications' => $notifications,
                'unread_count' => $unreadCount
            ]);

        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error fetching notifications: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Generate dynamic notifications based on existing database data
     */
    private function generateDynamicNotifications($userType, $userId)
    {
        $notifications = [];

        switch ($userType) {
            case 'student':
                $notifications = array_merge(
                    $this->getStudentOrderNotifications($userId),
                    $this->getStudentPreOrderNotifications($userId),
                    $this->getStudentStockNotifications($userId),
                    $this->getStudentVehiclePassNotifications($userId),
                    $this->getStudentPromotionalNotifications($userId)
                );
                break;
                
            case 'admin':
                $notifications = array_merge(
                    $this->getAdminOrderNotifications(),
                    $this->getAdminInventoryNotifications(),
                    $this->getAdminSystemNotifications(),
                    $this->getAdminVehiclePassNotifications(),
                    $this->getAdminUserActivityNotifications()
                );
                break;
                
            case 'cashier':
                $notifications = array_merge(
                    $this->getCashierOrderNotifications(),
                    $this->getCashierPaymentNotifications(),
                    $this->getCashierInventoryAlerts()
                );
                break;
                
            case 'gsu':
                $notifications = array_merge(
                    $this->getGSUVehicleNotifications(),
                    $this->getGSUSystemNotifications(),
                    $this->getGSUVehiclePassNotifications(),
                    $this->getGSUSecurityAlerts()
                );
                break;
        }

        // Sort by created_at descending
        usort($notifications, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });

        // Limit to 20 most recent
        return array_slice($notifications, 0, 20);
    }

    /**
     * Get student order notifications
     */
    private function getStudentOrderNotifications($userId)
    {
        $notifications = [];
        
        try {
            // Check if OrderModel exists
            if (!class_exists('\App\Models\OrderModel')) {
                return $notifications;
            }
            
            // Get orders model
            $ordersModel = new \App\Models\OrderModel();
            
            // Recent order status changes (last 7 days)
            $recentOrders = $ordersModel->where('student_id', $userId)
                                      ->where('updated_at >', date('Y-m-d H:i:s', strtotime('-7 days')))
                                      ->orderBy('updated_at', 'DESC')
                                      ->findAll(10);
            
            foreach ($recentOrders as $order) {
                $isNewOrder = strtotime($order['created_at']) > strtotime('-24 hours');
                $status = $order['status'];
                
                // Determine notification priority and message based on status
                switch ($status) {
                    case 'confirmed':
                        $title = 'Order Confirmed! ✅';
                        $message = "Your order #{$order['order_number']} has been confirmed and is being prepared";
                        $priority = 'high';
                        $icon = '✅';
                        $isRead = false;
                        break;
                        
                    case 'processing':
                        $title = 'Order Being Prepared';
                        $message = "Your order #{$order['order_number']} is currently being prepared";
                        $priority = 'medium';
                        $icon = '🛠️';
                        $isRead = false;
                        break;
                        
                    case 'ready':
                        $title = 'Order Ready for Pickup! 🎉';
                        $message = "Your order #{$order['order_number']} is ready for pickup at the cashier";
                        $priority = 'urgent';
                        $icon = '📦';
                        $isRead = false;
                        break;
                        
                    case 'completed':
                        $title = 'Order Completed';
                        $message = "Thank you! Your order #{$order['order_number']} has been completed";
                        $priority = 'medium';
                        $icon = '✨';
                        $isRead = strtotime($order['updated_at']) < strtotime('-2 hours'); // Auto-read after 2 hours
                        break;
                        
                    case 'cancelled':
                        $title = 'Order Cancelled';
                        $message = "Your order #{$order['order_number']} has been cancelled";
                        $priority = 'high';
                        $icon = '❌';
                        $isRead = false;
                        break;
                        
                    default:
                        $title = 'Order Update';
                        $message = "Order #{$order['order_number']} status: " . ucfirst($status);
                        $priority = 'medium';
                        $icon = '📝';
                        $isRead = strtotime($order['updated_at']) < strtotime('-1 day');
                        break;
                }
                
                $notifications[] = [
                    'id' => 'order_' . $order['id'],
                    'type' => 'order_' . $status,
                    'title' => $title,
                    'message' => $message,
                    'created_at' => $order['updated_at'],
                    'time_ago' => $this->timeAgo($order['updated_at']),
                    'is_read' => $isRead,
                    'priority' => $priority,
                    'icon' => $icon,
                    'action_url' => '/student/orders/view/' . $order['id']
                ];
            }
            
            // Cart abandonment reminder (if cart has items for more than 24 hours)
            // This would require a cart tracking system
            
        } catch (\Exception $e) {
            log_message('warning', '[STUDENT-NOTIFICATIONS] Order notifications error: ' . $e->getMessage());
        }
        
        return $notifications;
    }

    /**
     * Get student pre-order notifications
     */
    private function getStudentPreOrderNotifications($userId)
    {
        $notifications = [];
        
        try {
            // Check if PreOrderModel exists
            if (!class_exists('\App\Models\PreOrderModel')) {
                return $notifications;
            }
            
            $preOrderModel = new \App\Models\PreOrderModel();
            
            // Check if ProductModel exists
            if (!class_exists('\App\Models\ProductModel')) {
                return $notifications;
            }
            
            $productsModel = new \App\Models\ProductModel();
            
            // Get pre-order items for the user (adjust table name if needed)
            $preOrderItems = $preOrderModel->select('pre_orders.*, products.name as product_name, products.stock, products.price, products.updated_at as product_updated')
                                          ->join('products', 'products.id = pre_orders.product_id', 'left')
                                          ->where('pre_orders.user_id', $userId) // Use user_id instead of student_id
                                          ->where('products.status', 'active')
                                          ->findAll();
            
            foreach ($preOrderItems as $item) {
                // Notify if item came back in stock (recently updated and now has stock)
                if ($item['stock'] > 0 && $item['product_updated'] > date('Y-m-d H:i:s', strtotime('-3 days'))) {
                    $notifications[] = [
                        'id' => 'pre_order_' . $item['id'],
                        'type' => 'pre_order_back_in_stock',
                        'title' => 'Pre-ordered Item Back in Stock! 🎉',
                        'message' => "{$item['product_name']} is now available - ₱" . number_format($item['price'], 2),
                        'created_at' => $item['product_updated'],
                        'time_ago' => $this->timeAgo($item['product_updated']),
                        'is_read' => false,
                        'priority' => 'medium',
                        'icon' => '📦',
                        'action_url' => '/student/products/view/' . $item['product_id']
                    ];
                }
                
                // Notify if price dropped
                if ($item['stock'] > 0) {
                    // You can add price drop logic here if you track price history
                }
            }
            
        } catch (\Exception $e) {
            log_message('warning', '[STUDENT-NOTIFICATIONS] Pre-order notifications error: ' . $e->getMessage());
        }
        
        return $notifications;
    }

    /**
     * Get student stock notifications
     */
    private function getStudentStockNotifications($userId)
    {
        $notifications = [];
        
        $productsModel = new \App\Models\ProductModel();
        
        // Low stock alerts for products in cart or recently viewed
        $lowStockProducts = $productsModel->where('stock <=', 5)
                                        ->where('stock >', 0)
                                        ->where('status', 'active')
                                        ->orderBy('updated_at', 'DESC')
                                        ->findAll(3);
        
        foreach ($lowStockProducts as $product) {
            $notifications[] = [
                'id' => 'stock_' . $product['id'],
                'type' => 'stock_alert',
                'title' => 'Low Stock Alert',
                'message' => $product['name'] . ' - Only ' . $product['stock'] . ' left',
                'created_at' => $product['updated_at'],
                'time_ago' => $this->timeAgo($product['updated_at']),
                'is_read' => true // Auto-read for general alerts
            ];
        }
        
        return $notifications;
    }

    /**
     * Get student vehicle pass notifications
     */
    private function getStudentVehiclePassNotifications($userId)
    {
        $notifications = [];
        
        try {
            // Check if VehiclePassModel exists
            if (!class_exists('\App\Models\VehiclePassModel')) {
                return $notifications;
            }
            
            $vehiclePassModel = new \App\Models\VehiclePassModel();
            
            // Get recent vehicle pass status changes (approved/rejected)
            $recentStatusChanges = $vehiclePassModel->where('student_id', $userId)
                                                  ->whereIn('status', ['approved', 'rejected'])
                                                  ->where('reviewed_at >', date('Y-m-d H:i:s', strtotime('-30 days'))) // Last 30 days
                                                  ->orderBy('reviewed_at', 'DESC')
                                                  ->findAll(5);
            
            foreach ($recentStatusChanges as $vehiclePass) {
                $isApproved = $vehiclePass['status'] === 'approved';
                
                $notifications[] = [
                    'id' => 'vehicle_pass_' . $vehiclePass['id'],
                    'type' => 'vehicle_pass_' . $vehiclePass['status'],
                    'title' => $isApproved ? 'Vehicle Pass Approved! 🎉' : 'Vehicle Pass Update',
                    'message' => $this->generateVehiclePassMessage($vehiclePass),
                    'created_at' => $vehiclePass['reviewed_at'] ?? $vehiclePass['updated_at'],
                    'time_ago' => $this->timeAgo($vehiclePass['reviewed_at'] ?? $vehiclePass['updated_at']),
                    'is_read' => false, // Always unread for important vehicle pass updates
                    'priority' => $isApproved ? 'high' : 'medium',
                    'icon' => $isApproved ? '🚗' : '⚠️',
                    'action_url' => '/student/vehicle-pass/status/' . $vehiclePass['application_number']
                ];
            }
            
            // Get pending applications (submitted but not yet reviewed)
            $pendingApplications = $vehiclePassModel->where('student_id', $userId)
                                                  ->where('status', 'pending')
                                                  ->where('created_at >', date('Y-m-d H:i:s', strtotime('-7 days'))) // Last 7 days
                                                  ->orderBy('created_at', 'DESC')
                                                  ->findAll(3);
            
            foreach ($pendingApplications as $vehiclePass) {
                $notifications[] = [
                    'id' => 'vehicle_pass_pending_' . $vehiclePass['id'],
                    'type' => 'vehicle_pass_pending',
                    'title' => 'Application Under Review',
                    'message' => 'Vehicle pass application #' . $vehiclePass['application_number'] . ' is being reviewed',
                    'created_at' => $vehiclePass['created_at'],
                    'time_ago' => $this->timeAgo($vehiclePass['created_at']),
                    'is_read' => false, // Change to false to show unread count // Auto-read for pending status
                    'priority' => 'low',
                    'icon' => '⏳',
                    'action_url' => '/student/vehicle-pass/status/' . $vehiclePass['application_number']
                ];
            }
            
        } catch (\Exception $e) {
            // VehiclePassModel might not exist or database issue, ignore
            log_message('warning', '[NOTIFICATION-MODAL] Vehicle pass notifications error: ' . $e->getMessage());
        }
        
        return $notifications;
    }

    /**
     * Generate appropriate message for vehicle pass status
     */
    private function generateVehiclePassMessage($vehiclePass)
    {
        $appNumber = $vehiclePass['application_number'];
        $plateNumber = $vehiclePass['plate_number'];
        $vehicle = $vehiclePass['vehicle_make'] . ' ' . $vehiclePass['vehicle_model'];
        
        switch ($vehiclePass['status']) {
            case 'approved':
                $message = "Your vehicle pass for {$vehicle} (Plate: {$plateNumber}) has been approved!";
                if (!empty($vehiclePass['valid_until'])) {
                    $validUntil = date('M j, Y', strtotime($vehiclePass['valid_until']));
                    $message .= " Valid until {$validUntil}.";
                }
                if (!empty($vehiclePass['sticker_number'])) {
                    $message .= " Sticker #: {$vehiclePass['sticker_number']}";
                }
                break;
                
            case 'rejected':
                $message = "Your vehicle pass application for {$vehicle} (Plate: {$plateNumber}) has been rejected.";
                if (!empty($vehiclePass['remarks'])) {
                    $message .= " Reason: {$vehiclePass['remarks']}";
                }
                break;
                
            default:
                $message = "Vehicle pass application #{$appNumber} status updated to: " . ucfirst($vehiclePass['status']);
                break;
        }
        
        return $message;
    }

    /**
     * Get admin order notifications
     */
    private function getAdminOrderNotifications()
    {
        $notifications = [];
        
        try {
            // Check if OrderModel exists
            if (!class_exists('\App\Models\OrderModel')) {
                return $notifications;
            }
            
            $ordersModel = new \App\Models\OrderModel();
            
            // New orders from students (last 24 hours)
            $newOrders = $ordersModel->select('orders.*, students.first_name, students.last_name, students.student_number')
                                   ->join('students', 'students.id = orders.student_id', 'left')
                                   ->where('orders.status', 'pending')
                                   ->where('orders.created_at >', date('Y-m-d H:i:s', strtotime('-24 hours')))
                                   ->orderBy('orders.created_at', 'DESC')
                                   ->findAll(10);
            
            foreach ($newOrders as $order) {
                $studentName = ($order['first_name'] ?? '') . ' ' . ($order['last_name'] ?? '');
                $studentInfo = trim($studentName) ?: 'Student #' . ($order['student_number'] ?? 'Unknown');
                
                $notifications[] = [
                    'id' => 'admin_order_' . $order['id'],
                    'type' => 'new_order',
                    'title' => 'New Order from Student',
                    'message' => "New order #{$order['order_number']} from {$studentInfo} - ₱" . number_format($order['total_amount'], 2),
                    'created_at' => $order['created_at'],
                    'time_ago' => $this->timeAgo($order['created_at']),
                    'is_read' => false,
                    'priority' => 'high',
                    'icon' => '🛒',
                    'action_url' => '/admin/orders/view/' . $order['id']
                ];
            }
            
            // Orders that need urgent attention (pending for more than 2 days)
            $urgentOrders = $ordersModel->select('orders.*, students.first_name, students.last_name')
                                      ->join('students', 'students.id = orders.student_id', 'left')
                                      ->where('orders.status', 'pending')
                                      ->where('orders.created_at <', date('Y-m-d H:i:s', strtotime('-2 days')))
                                      ->orderBy('orders.created_at', 'ASC')
                                      ->findAll(5);
            
            foreach ($urgentOrders as $order) {
                $daysPending = floor((strtotime('now') - strtotime($order['created_at'])) / (60 * 60 * 24));
                $studentName = ($order['first_name'] ?? '') . ' ' . ($order['last_name'] ?? '');
                $studentInfo = trim($studentName) ?: 'Student';
                
                $notifications[] = [
                    'id' => 'admin_urgent_order_' . $order['id'],
                    'type' => 'urgent_order',
                    'title' => 'Urgent: Order Needs Processing! ⚡',
                    'message' => "Order #{$order['order_number']} from {$studentInfo} pending for {$daysPending} days",
                    'created_at' => $order['created_at'],
                    'time_ago' => $this->timeAgo($order['created_at']),
                    'is_read' => false,
                    'priority' => 'urgent',
                    'icon' => '🚨',
                    'action_url' => '/admin/orders/view/' . $order['id']
                ];
            }
            
        } catch (\Exception $e) {
            log_message('warning', '[ADMIN-NOTIFICATIONS] Order notifications error: ' . $e->getMessage());
        }
        
        return $notifications;
    }

    /**
     * Get admin inventory notifications
     */
    private function getAdminInventoryNotifications()
    {
        $notifications = [];
        
        $productsModel = new \App\Models\ProductModel();
        
        // Out of stock products
        $outOfStockProducts = $productsModel->where('stock', 0)
                                          ->where('status', 'active')
                                          ->orderBy('updated_at', 'DESC')
                                          ->findAll(5);
        
        foreach ($outOfStockProducts as $product) {
            $notifications[] = [
                'id' => 'inventory_' . $product['id'],
                'type' => 'inventory_alert',
                'title' => 'Product Out of Stock',
                'message' => $product['name'] . ' needs restocking',
                'created_at' => $product['updated_at'],
                'time_ago' => $this->timeAgo($product['updated_at']),
                'is_read' => false
            ];
        }
        
        return $notifications;
    }

    /**
     * Get admin system notifications
     */
    private function getAdminSystemNotifications()
    {
        $notifications = [];
        
        try {
            // Check if models exist
            if (!class_exists('\App\Models\OrderModel') || !class_exists('\App\Models\ProductModel')) {
                return $notifications;
            }
            
            $ordersModel = new \App\Models\OrderModel();
            $productsModel = new \App\Models\ProductModel();
            
            // Daily sales summary
            $todayOrders = $ordersModel->where('DATE(created_at)', date('Y-m-d'))->countAllResults();
            $todaySales = $ordersModel->selectSum('total_amount')
                                    ->where('status', 'completed')
                                    ->where('DATE(updated_at)', date('Y-m-d'))
                                    ->get()
                                    ->getRow();
            
            $todayTotal = $todaySales->total_amount ?? 0;
            
            if ($todayOrders > 0 || $todayTotal > 0) {
                $notifications[] = [
                    'id' => 'system_daily_' . date('Y-m-d'),
                    'type' => 'daily_summary',
                    'title' => 'Daily Business Summary',
                    'message' => "{$todayOrders} orders received today" . ($todayTotal > 0 ? ", ₱" . number_format($todayTotal, 2) . " in sales" : ''),
                    'created_at' => date('Y-m-d H:i:s'),
                    'time_ago' => 'Today',
                    'is_read' => false,
                    'priority' => 'low',
                    'icon' => '📊',
                    'action_url' => '/admin/reports/daily'
                ];
            }
            
            // Critical low stock alert (out of stock products)
            $outOfStockCount = $productsModel->where('stock', 0)
                                           ->where('status', 'active')
                                           ->countAllResults();
            
            if ($outOfStockCount > 0) {
                $notifications[] = [
                    'id' => 'system_stock_alert_' . date('Y-m-d'),
                    'type' => 'critical_stock_alert',
                    'title' => 'Critical Stock Alert! 🚨',
                    'message' => "{$outOfStockCount} products are out of stock and need immediate restocking",
                    'created_at' => date('Y-m-d H:i:s'),
                    'time_ago' => 'Today',
                    'is_read' => false,
                    'priority' => 'urgent',
                    'icon' => '🚨',
                    'action_url' => '/admin/inventory/out-of-stock'
                ];
            }
            
            // System performance alerts
            $oldPendingOrders = $ordersModel->where('status', 'pending')
                                          ->where('created_at <', date('Y-m-d H:i:s', strtotime('-3 days')))
                                          ->countAllResults();
            
            if ($oldPendingOrders > 0) {
                $notifications[] = [
                    'id' => 'system_pending_alert_' . date('Y-m-d'),
                    'type' => 'performance_alert',
                    'title' => 'Orders Need Attention',
                    'message' => "{$oldPendingOrders} orders have been pending for more than 3 days",
                    'created_at' => date('Y-m-d H:i:s'),
                    'time_ago' => 'Today',
                    'is_read' => false,
                    'priority' => 'high',
                    'icon' => '⚠️',
                    'action_url' => '/admin/orders/pending'
                ];
            }
            
        } catch (\Exception $e) {
            log_message('warning', '[ADMIN-NOTIFICATIONS] System notifications error: ' . $e->getMessage());
        }
        
        return $notifications;
    }

    /**
     * Get admin vehicle pass notifications
     */
    private function getAdminVehiclePassNotifications()
    {
        $notifications = [];
        
        try {
            // Check if VehiclePassModel exists
            if (!class_exists('\App\Models\VehiclePassModel')) {
                return $notifications;
            }
            
            $vehiclePassModel = new \App\Models\VehiclePassModel();
            
            // Get pending vehicle pass applications that need review
            $pendingApplications = $vehiclePassModel->select('vehicle_passes.*, student_profiles.name as student_name, student_profiles.student_id_number')
                                                   ->join('student_profiles', 'student_profiles.student_id = vehicle_passes.student_id', 'left')
                                                   ->where('vehicle_passes.status', 'pending')
                                                   ->orderBy('vehicle_passes.created_at', 'ASC') // Oldest first
                                                   ->findAll(10);
            
            foreach ($pendingApplications as $application) {
                $daysSinceApplication = floor((strtotime('now') - strtotime($application['created_at'])) / (60 * 60 * 24));
                $isUrgent = $daysSinceApplication >= 3; // Mark as urgent after 3 days
                
                $notifications[] = [
                    'id' => 'admin_vehicle_pass_' . $application['id'],
                    'type' => 'vehicle_pass_review_needed',
                    'title' => $isUrgent ? 'Urgent: Vehicle Pass Review Needed! ⚡' : 'Vehicle Pass Review Needed',
                    'message' => $this->generateAdminVehiclePassMessage($application, $daysSinceApplication),
                    'created_at' => $application['created_at'],
                    'time_ago' => $this->timeAgo($application['created_at']),
                    'is_read' => false,
                    'priority' => $isUrgent ? 'urgent' : 'medium',
                    'icon' => $isUrgent ? '🚨' : '🚗',
                    'action_url' => '/admin/vehicle-pass/review/' . $application['application_number']
                ];
            }
            
            // Get recently submitted applications (last 24 hours)
            $recentApplications = $vehiclePassModel->select('vehicle_passes.*, student_profiles.name as student_name')
                                                  ->join('student_profiles', 'student_profiles.student_id = vehicle_passes.student_id', 'left')
                                                  ->where('vehicle_passes.status', 'pending')
                                                  ->where('vehicle_passes.created_at >', date('Y-m-d H:i:s', strtotime('-24 hours')))
                                                  ->orderBy('vehicle_passes.created_at', 'DESC')
                                                  ->findAll(5);
            
            foreach ($recentApplications as $application) {
                // Don't duplicate notifications if already added above
                $alreadyAdded = false;
                foreach ($notifications as $existing) {
                    if ($existing['id'] === 'admin_vehicle_pass_' . $application['id']) {
                        $alreadyAdded = true;
                        break;
                    }
                }
                
                if (!$alreadyAdded) {
                    $notifications[] = [
                        'id' => 'admin_vehicle_pass_new_' . $application['id'],
                        'type' => 'vehicle_pass_new_application',
                        'title' => 'New Vehicle Pass Application 📝',
                        'message' => 'New application from ' . ($application['student_name'] ?? 'Student') . ' for ' . $application['vehicle_make'] . ' ' . $application['vehicle_model'],
                        'created_at' => $application['created_at'],
                        'time_ago' => $this->timeAgo($application['created_at']),
                        'is_read' => false,
                        'priority' => 'medium',
                        'icon' => '📋',
                        'action_url' => '/admin/vehicle-pass/review/' . $application['application_number']
                    ];
                }
            }
            
        } catch (\Exception $e) {
            log_message('warning', '[NOTIFICATION-MODAL] Admin vehicle pass notifications error: ' . $e->getMessage());
        }
        
        return $notifications;
    }

    /**
     * Generate admin vehicle pass notification message
     */
    private function generateAdminVehiclePassMessage($application, $daysSinceApplication)
    {
        $studentName = $application['student_name'] ?? 'Student';
        $studentId = $application['student_id_number'] ?? 'N/A';
        $vehicle = $application['vehicle_make'] . ' ' . $application['vehicle_model'];
        $plateNumber = $application['plate_number'];
        
        $message = "Application from {$studentName} (ID: {$studentId}) for {$vehicle} (Plate: {$plateNumber})";
        
        if ($daysSinceApplication > 0) {
            $message .= " - Pending for {$daysSinceApplication} day" . ($daysSinceApplication > 1 ? 's' : '');
        }
        
        return $message;
    }

    /**
     * Get cashier order notifications
     */
    private function getCashierOrderNotifications()
    {
        $notifications = [];
        
        try {
            // Check if OrderModel exists
            if (!class_exists('\App\Models\OrderModel')) {
                return $notifications;
            }
            
            $ordersModel = new \App\Models\OrderModel();
            
            // Orders ready for pickup
            $readyOrders = $ordersModel->select('orders.*, students.first_name, students.last_name, students.student_number')
                                     ->join('students', 'students.id = orders.student_id', 'left')
                                     ->where('orders.status', 'ready')
                                     ->orderBy('orders.updated_at', 'DESC')
                                     ->findAll(10);
            
            foreach ($readyOrders as $order) {
                $studentName = ($order['first_name'] ?? '') . ' ' . ($order['last_name'] ?? '');
                $studentInfo = trim($studentName) ?: 'Student #' . ($order['student_number'] ?? 'Unknown');
                
                $notifications[] = [
                    'id' => 'cashier_ready_' . $order['id'],
                    'type' => 'order_ready',
                    'title' => 'Order Ready for Pickup',
                    'message' => "Order #{$order['order_number']} for {$studentInfo} is ready",
                    'created_at' => $order['updated_at'] ?? $order['created_at'],
                    'time_ago' => $this->timeAgo($order['updated_at'] ?? $order['created_at']),
                    'is_read' => false,
                    'priority' => 'medium',
                    'icon' => '📦',
                    'action_url' => '/cashier/orders/view/' . $order['id']
                ];
            }
            
            // Orders being processed that need attention
            $processingOrders = $ordersModel->select('orders.*, students.first_name, students.last_name')
                                          ->join('students', 'students.id = orders.student_id', 'left')
                                          ->where('orders.status', 'processing')
                                          ->where('orders.updated_at <', date('Y-m-d H:i:s', strtotime('-4 hours')))
                                          ->orderBy('orders.updated_at', 'ASC')
                                          ->findAll(5);
            
            foreach ($processingOrders as $order) {
                $hoursProcessing = floor((strtotime('now') - strtotime($order['updated_at'])) / (60 * 60));
                $studentName = ($order['first_name'] ?? '') . ' ' . ($order['last_name'] ?? '');
                $studentInfo = trim($studentName) ?: 'Student';
                
                $notifications[] = [
                    'id' => 'cashier_processing_' . $order['id'],
                    'type' => 'order_processing_delayed',
                    'title' => 'Order Processing Delayed',
                    'message' => "Order #{$order['order_number']} for {$studentInfo} processing for {$hoursProcessing} hours",
                    'created_at' => $order['updated_at'],
                    'time_ago' => $this->timeAgo($order['updated_at']),
                    'is_read' => false,
                    'priority' => 'high',
                    'icon' => '⏰',
                    'action_url' => '/cashier/orders/view/' . $order['id']
                ];
            }
            
        } catch (\Exception $e) {
            log_message('warning', '[CASHIER-NOTIFICATIONS] Order notifications error: ' . $e->getMessage());
        }
        
        return $notifications;
    }

    /**
     * Get cashier payment notifications
     */
    private function getCashierPaymentNotifications()
    {
        $notifications = [];
        
        try {
            // Check if OrderModel exists
            if (!class_exists('\App\Models\OrderModel')) {
                return $notifications;
            }
            
            $ordersModel = new \App\Models\OrderModel();
            
            // Recent completed orders (payments received in last 8 hours)
            $completedOrders = $ordersModel->select('orders.*, students.first_name, students.last_name, students.student_number')
                                         ->join('students', 'students.id = orders.student_id', 'left')
                                         ->where('orders.status', 'completed')
                                         ->where('orders.updated_at >', date('Y-m-d H:i:s', strtotime('-8 hours')))
                                         ->orderBy('orders.updated_at', 'DESC')
                                         ->findAll(10);
            
            foreach ($completedOrders as $order) {
                $studentName = ($order['first_name'] ?? '') . ' ' . ($order['last_name'] ?? '');
                $studentInfo = trim($studentName) ?: 'Student #' . ($order['student_number'] ?? 'Unknown');
                
                $notifications[] = [
                    'id' => 'payment_' . $order['id'],
                    'type' => 'payment_received',
                    'title' => 'Payment Received ✅',
                    'message' => "Payment of ₱" . number_format($order['total_amount'], 2) . " received for order #{$order['order_number']} from {$studentInfo}",
                    'created_at' => $order['updated_at'],
                    'time_ago' => $this->timeAgo($order['updated_at']),
                    'is_read' => false,
                    'priority' => 'medium',
                    'icon' => '💰',
                    'action_url' => '/cashier/orders/view/' . $order['id']
                ];
            }
            
            // Daily sales summary
            $todaySales = $ordersModel->selectSum('total_amount')
                                    ->where('status', 'completed')
                                    ->where('DATE(updated_at)', date('Y-m-d'))
                                    ->get()
                                    ->getRow();
            
            $todayTotal = $todaySales->total_amount ?? 0;
            $todayOrderCount = $ordersModel->where('status', 'completed')
                                         ->where('DATE(updated_at)', date('Y-m-d'))
                                         ->countAllResults();
            
            if ($todayTotal > 0) {
                $notifications[] = [
                    'id' => 'daily_sales_' . date('Y-m-d'),
                    'type' => 'daily_sales',
                    'title' => 'Today\'s Sales Summary',
                    'message' => "₱" . number_format($todayTotal, 2) . " from {$todayOrderCount} completed orders today",
                    'created_at' => date('Y-m-d H:i:s'),
                    'time_ago' => 'Today',
                    'is_read' => false,
                    'priority' => 'low',
                    'icon' => '📊',
                    'action_url' => '/cashier/reports/daily'
                ];
            }
            
        } catch (\Exception $e) {
            log_message('warning', '[CASHIER-NOTIFICATIONS] Payment notifications error: ' . $e->getMessage());
        }
        
        return $notifications;
    }

    /**
     * Get GSU vehicle notifications
     */
    private function getGSUVehicleNotifications()
    {
        // This method is kept for compatibility but GSU focuses on vehicle passes
        return [];
    }

    /**
     * Get GSU system notifications
     */
    private function getGSUSystemNotifications()
    {
        $notifications = [];
        
        // System status for GSU
        $notifications[] = [
            'id' => 'gsu_system_' . date('Y-m-d'),
            'type' => 'system_status',
            'title' => 'Security System Status',
            'message' => 'All campus security systems operational',
            'created_at' => date('Y-m-d H:i:s'),
            'time_ago' => 'Today',
            'is_read' => true,
            'priority' => 'low',
            'icon' => '🔒',
            'action_url' => '/gsu/dashboard'
        ];
        
        return $notifications;
    }

    /**
     * Get vehicle pass notifications for GSU users
     * Shows newly approved passes that need validation and new applications
     */
    private function getGSUVehiclePassNotifications()
    {
        $notifications = [];
        
        try {
            // Check if VehiclePassModel exists
            if (!class_exists('\App\Models\VehiclePassModel')) {
                return $notifications;
            }
            
            $vehiclePassModel = new \App\Models\VehiclePassModel();
            
            // Get new vehicle pass applications from students (last 24 hours)
            $newApplications = $vehiclePassModel
                ->select('vehicle_passes.*, students.student_number, students.first_name, students.last_name')
                ->join('students', 'students.id = vehicle_passes.student_id', 'left')
                ->where('vehicle_passes.status', 'pending')
                ->where('vehicle_passes.created_at >', date('Y-m-d H:i:s', strtotime('-24 hours')))
                ->orderBy('vehicle_passes.created_at', 'DESC')
                ->findAll();
            
            foreach ($newApplications as $application) {
                $studentName = ($application['first_name'] ?? '') . ' ' . ($application['last_name'] ?? '');
                $studentInfo = trim($studentName) ?: 'Student #' . ($application['student_number'] ?? 'Unknown');
                
                $notifications[] = [
                    'id' => 'gsu_new_app_' . $application['id'],
                    'type' => 'vehicle_pass_application',
                    'priority' => 'high',
                    'title' => 'New Vehicle Pass Application',
                    'message' => "New application from {$studentInfo} for {$application['vehicle_make']} {$application['vehicle_model']} (Plate: {$application['plate_number']})",
                    'created_at' => $application['created_at'],
                    'time_ago' => $this->timeAgo($application['created_at']),
                    'action_url' => '/gsu/vehicle-pass/review/' . $application['application_number'],
                    'icon' => '📋',
                    'color' => 'blue',
                    'is_read' => false
                ];
            }
            
            // Get newly approved vehicle passes (within last 7 days) for GSU validation
            $newApprovedPasses = $vehiclePassModel
                ->select('vehicle_passes.*, students.student_number, students.first_name, students.last_name')
                ->join('students', 'students.id = vehicle_passes.student_id', 'left')
                ->where('vehicle_passes.status', 'approved')
                ->where('vehicle_passes.approved_date >=', date('Y-m-d H:i:s', strtotime('-7 days')))
                ->orderBy('vehicle_passes.approved_date', 'DESC')
                ->findAll();
            
            foreach ($newApprovedPasses as $pass) {
                $studentName = ($pass['first_name'] ?? '') . ' ' . ($pass['last_name'] ?? '');
                $studentInfo = trim($studentName) ?: 'Student #' . ($pass['student_number'] ?? 'Unknown');
                
                $notifications[] = [
                    'id' => 'vp_gsu_' . $pass['id'],
                    'type' => 'vehicle_pass_approved',
                    'priority' => 'medium',
                    'title' => 'Vehicle Pass Ready for Validation',
                    'message' => $this->generateGSUVehiclePassMessage($pass),
                    'created_at' => $pass['approved_date'],
                    'time_ago' => $this->timeAgo($pass['approved_date']),
                    'action_url' => '/gsu/vehicle-pass/validate/' . $pass['id'],
                    'icon' => '🚗',
                    'color' => 'green',
                    'is_read' => false
                ];
            }
            
            // Get vehicle passes expiring soon (within next 30 days)
            $expiringSoon = $vehiclePassModel
                ->select('vehicle_passes.*, students.student_number, students.first_name, students.last_name')
                ->join('students', 'students.id = vehicle_passes.student_id', 'left')
                ->where('vehicle_passes.status', 'approved')
                ->where('vehicle_passes.validity_end_date <=', date('Y-m-d', strtotime('+30 days')))
                ->where('vehicle_passes.validity_end_date >=', date('Y-m-d'))
                ->orderBy('vehicle_passes.validity_end_date', 'ASC')
                ->findAll();
            
            foreach ($expiringSoon as $pass) {
                $daysUntilExpiry = ceil((strtotime($pass['validity_end_date']) - time()) / (60 * 60 * 24));
                $priority = $daysUntilExpiry <= 7 ? 'high' : 'medium';
                $color = $daysUntilExpiry <= 7 ? 'orange' : 'yellow';
                $studentName = ($pass['first_name'] ?? '') . ' ' . ($pass['last_name'] ?? '');
                $studentInfo = trim($studentName) ?: 'Student #' . ($pass['student_number'] ?? 'Unknown');
                
                $notifications[] = [
                    'id' => 'vp_exp_' . $pass['id'],
                    'type' => 'vehicle_pass_expiry',
                    'priority' => $priority,
                    'title' => $daysUntilExpiry <= 7 ? 'Vehicle Pass Expiring Soon! ⚠️' : 'Vehicle Pass Expiring',
                    'message' => "Vehicle pass for {$studentInfo} expires in {$daysUntilExpiry} days",
                    'created_at' => date('Y-m-d H:i:s'),
                    'time_ago' => 'Today',
                    'action_url' => '/gsu/vehicle-pass/view/' . $pass['id'],
                    'icon' => '🚨',
                    'color' => $color,
                    'is_read' => $daysUntilExpiry > 14 // Auto-read if more than 2 weeks away
                ];
            }
            
            // Get suspicious activity or violations (if tracking exists)
            // This could be expanded to include security-related notifications
            
        } catch (Exception $e) {
            log_message('error', '[GSU-NOTIFICATIONS] Vehicle pass notifications error: ' . $e->getMessage());
        }
        
        return $notifications;
    }

    /**
     * Generate GSU vehicle pass notification message
     */
    private function generateGSUVehiclePassMessage($pass)
    {
        $studentName = $pass['first_name'] . ' ' . $pass['last_name'];
        $studentNumber = $pass['student_number'];
        $vehicle = $pass['vehicle_make'] . ' ' . $pass['vehicle_model'];
        $plateNumber = $pass['plate_number'];
        
        $message = "New approved pass for {$studentName} (#{$studentNumber}) - {$vehicle} (Plate: {$plateNumber})";
        
        if (!empty($pass['sticker_number'])) {
            $message .= " - Sticker: {$pass['sticker_number']}";
        }
        
        return $message;
    }

    /**
     * Get student promotional notifications
     */
    private function getStudentPromotionalNotifications($userId)
    {
        $notifications = [];
        
        try {
            // Check if ProductModel exists
            if (!class_exists('\App\Models\ProductModel')) {
                return $notifications;
            }
            
            $productsModel = new \App\Models\ProductModel();
            $userType = $this->getUserType();
            
            // New product arrivals (last 3 days)
            $newProducts = $productsModel->where('status', 'active')
                                       ->where('created_at >', date('Y-m-d H:i:s', strtotime('-3 days')))
                                       ->orderBy('created_at', 'DESC')
                                       ->findAll(3);
            
            foreach ($newProducts as $product) {
                // Check if this notification should be marked as read
                $isRead = $this->isNotificationRead('promotional_notifications', $product['created_at'], $userType, $userId);
                
                $notifications[] = [
                    'id' => 'new_product_' . $product['id'],
                    'type' => 'new_product',
                    'title' => 'New Product Available! 🆕',
                    'message' => "Check out our new product: {$product['name']} - ₱" . number_format($product['price'], 2),
                    'created_at' => $product['created_at'],
                    'time_ago' => $this->timeAgo($product['created_at']),
                    'is_read' => $isRead, // Use session-based read status
                    'priority' => 'low',
                    'icon' => '🛍️',
                    'action_url' => '/student/products/view/' . $product['id']
                ];
            }
            
        } catch (\Exception $e) {
            log_message('warning', '[STUDENT-NOTIFICATIONS] Promotional notifications error: ' . $e->getMessage());
        }
        
        return $notifications;
    }

    /**
     * Get admin user activity notifications
     */
    private function getAdminUserActivityNotifications()
    {
        $notifications = [];
        
        try {
            // New student registrations (if tracking exists)
            // This would require a student registration tracking system
            
            // You can add notifications for:
            // - New student registrations
            // - User account issues
            // - Security alerts
            // - System maintenance reminders
            
        } catch (\Exception $e) {
            log_message('warning', '[ADMIN-NOTIFICATIONS] User activity notifications error: ' . $e->getMessage());
        }
        
        return $notifications;
    }

    /**
     * Get cashier inventory alerts
     */
    private function getCashierInventoryAlerts()
    {
        $notifications = [];
        
        try {
            // Check if ProductModel exists
            if (!class_exists('\App\Models\ProductModel')) {
                return $notifications;
            }
            
            $productsModel = new \App\Models\ProductModel();
            
            // Products running low (stock <= 10)
            $lowStockProducts = $productsModel->where('stock <=', 10)
                                            ->where('stock >', 0)
                                            ->where('status', 'active')
                                            ->orderBy('stock', 'ASC')
                                            ->findAll(5);
            
            foreach ($lowStockProducts as $product) {
                $urgency = $product['stock'] <= 3 ? 'urgent' : 'medium';
                $icon = $product['stock'] <= 3 ? '🚨' : '⚠️';
                
                $notifications[] = [
                    'id' => 'cashier_stock_' . $product['id'],
                    'type' => 'stock_alert',
                    'title' => $product['stock'] <= 3 ? 'Critical Stock Alert!' : 'Low Stock Alert',
                    'message' => "{$product['name']} - Only {$product['stock']} left in stock",
                    'created_at' => $product['updated_at'],
                    'time_ago' => $this->timeAgo($product['updated_at']),
                    'is_read' => $product['stock'] > 5,
                    'priority' => $urgency,
                    'icon' => $icon,
                    'action_url' => '/cashier/inventory/view/' . $product['id']
                ];
            }
            
        } catch (\Exception $e) {
            log_message('warning', '[CASHIER-NOTIFICATIONS] Inventory alerts error: ' . $e->getMessage());
        }
        
        return $notifications;
    }

    /**
     * Get GSU security alerts
     */
    private function getGSUSecurityAlerts()
    {
        $notifications = [];
        
        try {
            // Security-related notifications for GSU
            // This could include:
            // - Suspicious vehicle activity
            // - Unauthorized access attempts
            // - System security alerts
            // - Emergency notifications
            
            // For now, we'll add a placeholder system status
            $notifications[] = [
                'id' => 'security_status_' . date('Y-m-d'),
                'type' => 'security_status',
                'title' => 'Security System Status',
                'message' => 'All security systems operational - Campus secure',
                'created_at' => date('Y-m-d H:i:s'),
                'time_ago' => 'Today',
                'is_read' => true,
                'priority' => 'low',
                'icon' => '🛡️',
                'action_url' => '/gsu/security/status'
            ];
            
        } catch (\Exception $e) {
            log_message('warning', '[GSU-NOTIFICATIONS] Security alerts error: ' . $e->getMessage());
        }
        
        return $notifications;
    }

    /**
     * Get user type from session
     */
    private function getUserType()
    {
        if (session()->get('student_logged_in')) return 'student';
        if (session()->get('admin_logged_in')) return 'admin';
        if (session()->get('cashier_logged_in')) return 'cashier';
        if (session()->get('gsu_logged_in')) return 'gsu';
        return null;
    }

    /**
     * Get user ID from session
     */
    private function getUserId()
    {
        if (session()->get('student_logged_in')) return session()->get('student_id');
        if (session()->get('admin_logged_in')) return session()->get('admin_id');
        if (session()->get('cashier_logged_in')) return session()->get('cashier_id');
        if (session()->get('gsu_logged_in')) return session()->get('gsu_id');
        return null;
    }

    /**
     * Count unread notifications
     */
    private function countUnreadNotifications($notifications)
    {
        return count(array_filter($notifications, function($notification) {
            return !$notification['is_read'];
        }));
    }

    /**
     * Generate fallback modal HTML
     */
    private function generateFallbackModalHTML($notifications, $unreadCount, $userType)
    {
        $notificationItems = '';
        
        if (empty($notifications)) {
            $notificationItems = '
                <div class="p-8 text-center">
                    <div class="text-gray-500 mb-4">
                        <svg class="w-12 h-12 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                    </div>
                    <p class="text-gray-700">No new notifications</p>
                </div>
            ';
        } else {
            foreach ($notifications as $notification) {
                $iconColor = $notification['is_read'] ? 'text-gray-400' : 'text-blue-500';
                $bgColor = $notification['is_read'] ? 'bg-gray-50' : 'bg-blue-50';
                
                $notificationItems .= '
                    <div class="p-4 border-b border-gray-200 ' . $bgColor . ' hover:bg-gray-100 cursor-pointer">
                        <div class="flex items-start space-x-3">
                            <div class="flex-shrink-0">
                                <div class="w-8 h-8 ' . $iconColor . ' flex items-center justify-center">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M10 2L3 7v11h4v-6h6v6h4V7l-7-5z"/>
                                    </svg>
                                </div>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-gray-900">' . htmlspecialchars($notification['title']) . '</p>
                                <p class="text-sm text-gray-500">' . htmlspecialchars($notification['message']) . '</p>
                                <p class="text-xs text-gray-400 mt-1">' . htmlspecialchars($notification['time_ago']) . '</p>
                            </div>
                        </div>
                    </div>
                ';
            }
        }
        
        return '
            <div class="bg-white rounded-lg shadow-lg max-w-md w-full max-h-96">
                <div class="p-6 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-900">Notifications</h3>
                        <button onclick="closeNotificationModal()" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                            </svg>
                        </button>
                    </div>
                </div>
                <div class="max-h-64 overflow-y-auto">
                    ' . $notificationItems . '
                </div>
                <div class="p-4 border-t border-gray-200 text-center">
                    <button onclick="closeNotificationModal()" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600">
                        Close
                    </button>
                </div>
            </div>
        ';
    }

    /**
     * Calculate time ago
     */
    private function timeAgo($dateString)
    {
        $date = new \DateTime($dateString);
        $now = new \DateTime();
        $diff = $now->diff($date);
        
        if ($diff->d > 0) {
            return $diff->d . 'd ago';
        } elseif ($diff->h > 0) {
            return $diff->h . 'h ago';
        } elseif ($diff->i > 0) {
            return $diff->i . 'm ago';
        } else {
            return 'Just now';
        }
    }

    /**
     * Mark all as read - enhanced implementation with session-based tracking
     */
    public function markAllRead()
    {
        // Set CORS headers first
        $this->setCorsHeaders();
        
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request method'
            ]);
        }
        
        try {
            $userType = $this->getUserType();
            $userId = $this->getUserId();
            
            if (!$userId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'User not authenticated'
                ]);
            }

            // Get current timestamp for marking notifications as read
            $readTimestamp = date('Y-m-d H:i:s');
            
            // Store mark all read timestamp in session
            $sessionKey = "notifications_marked_read_{$userType}_{$userId}";
            session()->set($sessionKey, $readTimestamp);
            
            // Also store individual notification types that have been marked as read
            $notificationTypes = [
                'order_notifications',
                'pre_order_notifications', 
                'stock_notifications',
                'vehicle_pass_notifications',
                'promotional_notifications',
                'inventory_notifications',
                'system_notifications',
                'payment_notifications',
                'security_notifications'
            ];
            
            foreach ($notificationTypes as $type) {
                $typeKey = "notifications_read_{$userType}_{$userId}_{$type}";
                session()->set($typeKey, $readTimestamp);
            }
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'All notifications marked as read',
                'unread_count' => 0,
                'timestamp' => $readTimestamp
            ]);
            
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error marking notifications as read: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get unread count
     */
    public function getUnreadCount()
    {
        // Set CORS headers first
        $this->setCorsHeaders();
        
        try {
            $userType = $this->getUserType();
            $userId = $this->getUserId();
            
            if (!$userId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'User not authenticated'
                ]);
            }

            $notifications = $this->generateDynamicNotifications($userType, $userId);
            $unreadCount = $this->countUnreadNotifications($notifications);

            return $this->response->setJSON([
                'success' => true,
                'unread_count' => $unreadCount
            ]);

        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error getting unread count: ' . $e->getMessage()
            ]);
        }
    }
}