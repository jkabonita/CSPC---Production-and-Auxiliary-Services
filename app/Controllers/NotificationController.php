<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\NotificationModel;
use App\Models\NotificationPreferencesModel;
use App\Models\OrderModel;
use App\Models\ProductModel;
use App\Models\PreOrderModel;

class NotificationController extends BaseController
{
    protected $notificationModel;
    protected $preferencesModel;
    protected $orderModel;
    protected $productModel;
    protected $preOrderModel;
    protected $session;

    public function __construct()
    {
        $this->notificationModel = new NotificationModel();
        $this->preferencesModel = new NotificationPreferencesModel();
        $this->orderModel = new OrderModel();
        $this->productModel = new ProductModel();
        $this->preOrderModel = new PreOrderModel();
        $this->session = session();
    }

    /**
     * Get current user info based on session
     */
    private function getCurrentUser()
    {
        $session = session();
        
        // Check for student session
        if ($session->get('student_logged_in')) {
            return [
                'user_id' => $session->get('student_id'),
                'user_type' => 'student',
                'authenticated' => true
            ];
        }
        
        // Check for admin session
        if ($session->get('admin_logged_in')) {
            return [
                'user_id' => $session->get('admin_id'),
                'user_type' => 'admin',
                'authenticated' => true
            ];
        }
        
        // Check for cashier session
        if ($session->get('cashier_logged_in')) {
            return [
                'user_id' => $session->get('cashier_id'),
                'user_type' => 'cashier',
                'authenticated' => true
            ];
        }
        
        // Check for GSU admin session
        if ($session->get('gsu_admin_logged_in')) {
            return [
                'user_id' => $session->get('gsu_admin_id'),
                'user_type' => 'gsu',
                'authenticated' => true
            ];
        }

        // Legacy authentication check
        if ($session->get('logged_in')) {
            return [
                'user_id' => $session->get('user_id'),
                'user_type' => 'student', // Default fallback
                'authenticated' => true
            ];
        }
        
        return [
            'user_id' => null,
            'user_type' => null,
            'authenticated' => false
        ];
    }

    /**
     * Get unread notification count for current user
     */
    public function getUnreadCount()
    {
        $user = $this->getCurrentUser();
        
        if (!$user['authenticated']) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Authentication required',
                'count' => 0
            ])->setStatusCode(401);
        }

        try {
            $count = $this->notificationModel->getUnreadCount($user['user_id'], $user['user_type'] !== 'student');

            return $this->response->setJSON([
                'success' => true,
                'count' => $count,
                'user_type' => $user['user_type'],
                'timestamp' => date('Y-m-d H:i:s')
            ]);

        } catch (\Exception $e) {
            log_message('error', '[UNIFIED-NOTIFICATION-COUNT] Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to get notification count',
                'count' => 0
            ])->setStatusCode(500);
        }
    }

    /**
     * Get user notifications with pagination and enhanced filtering
     */
    public function getUserNotifications()
    {
        $user = $this->getCurrentUser();
        
        if (!$user['authenticated']) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Authentication required',
                'notifications' => []
            ])->setStatusCode(401);
        }

        try {
            // Get query parameters
            $limit = $this->request->getGet('limit') ?? 20;
            $offset = $this->request->getGet('offset') ?? 0;
            $unreadOnly = $this->request->getGet('unread_only') ?? false;
            $type = $this->request->getGet('type') ?? null;
            $includeDynamic = $this->request->getGet('include_dynamic') ?? true;

            $options = [
                'limit' => (int) $limit,
                'offset' => (int) $offset,
                'unread_only' => filter_var($unreadOnly, FILTER_VALIDATE_BOOLEAN),
                'type' => $type,
                'is_admin' => $user['user_type'] !== 'student'
            ];

            // Get stored notifications
            $storedNotifications = $this->notificationModel->getUserNotifications($user['user_id'], $options);
            
            // Get dynamic notifications if requested
            $allNotifications = $storedNotifications;
            if (filter_var($includeDynamic, FILTER_VALIDATE_BOOLEAN)) {
                $dynamicNotifications = $this->generateDynamicNotifications($user['user_type'], $user['user_id']);
                $allNotifications = array_merge($storedNotifications, $dynamicNotifications);
                
                // Sort by created_at descending
                usort($allNotifications, function($a, $b) {
                    return strtotime($b['created_at']) - strtotime($a['created_at']);
                });
                
                // Apply limit after merging
                $allNotifications = array_slice($allNotifications, $options['offset'], $options['limit']);
            }

            $totalUnread = $this->notificationModel->getUnreadCount($user['user_id'], $user['user_type'] !== 'student');

            return $this->response->setJSON([
                'success' => true,
                'notifications' => $allNotifications,
                'total_unread' => $totalUnread,
                'user_type' => $user['user_type'],
                'has_more' => count($allNotifications) == $options['limit'],
                'pagination' => [
                    'limit' => $options['limit'],
                    'offset' => $options['offset'],
                    'next_offset' => $options['offset'] + $options['limit']
                ]
            ]);

        } catch (\Exception $e) {
            log_message('error', '[UNIFIED-NOTIFICATION-LIST] Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to get notifications',
                'notifications' => []
            ])->setStatusCode(500);
        }
    }

    /**
     * Generate dynamic notifications based on existing database data
     */
    private function generateDynamicNotifications($userType, $userId)
    {
        $notifications = [];

        try {
            switch ($userType) {
                case 'student':
                    $notifications = array_merge(
                        $this->getStudentOrderNotifications($userId),
                        $this->getStudentPreOrderNotifications($userId),
                        $this->getStudentStockNotifications($userId)
                    );
                    break;
                    
                case 'admin':
                    $notifications = array_merge(
                        $this->getAdminOrderNotifications(),
                        $this->getAdminInventoryNotifications(),
                        $this->getAdminSystemNotifications()
                    );
                    break;
                    
                case 'cashier':
                    $notifications = array_merge(
                        $this->getCashierOrderNotifications(),
                        $this->getCashierPaymentNotifications()
                    );
                    break;
                    
                case 'gsu':
                    $notifications = array_merge(
                        $this->getGSUVehicleNotifications(),
                        $this->getGSUSystemNotifications()
                    );
                    break;
            }

            // Sort by created_at descending
            usort($notifications, function($a, $b) {
                return strtotime($b['created_at']) - strtotime($a['created_at']);
            });

            // Limit to 10 most recent dynamic notifications
            return array_slice($notifications, 0, 10);
        } catch (\Exception $e) {
            log_message('error', '[DYNAMIC-NOTIFICATIONS] Exception: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get student order notifications
     */
    private function getStudentOrderNotifications($userId)
    {
        $notifications = [];
        
        try {
            // Recent orders
            $recentOrders = $this->orderModel->where('student_id', $userId)
                                             ->where('created_at >', date('Y-m-d H:i:s', strtotime('-7 days')))
                                             ->orderBy('created_at', 'DESC')
                                             ->findAll(5);
            
            foreach ($recentOrders as $order) {
                $notifications[] = [
                    'id' => 'order_' . $order['id'],
                    'type' => 'order_update',
                    'title' => 'Order ' . $order['order_number'],
                    'message' => 'Status: ' . ucfirst($order['status']),
                    'created_at' => $order['created_at'],
                    'time_ago' => $this->timeAgo($order['created_at']),
                    'is_read' => strtotime($order['created_at']) < strtotime('-1 day'), // Auto-read after 1 day
                    'action_url' => '/student/orders/view/' . $order['id'],
                    'action_text' => 'View Order',
                    'data' => ['order_id' => $order['id'], 'dynamic' => true]
                ];
            }
        } catch (\Exception $e) {
            log_message('error', '[STUDENT-ORDER-NOTIFICATIONS] Exception: ' . $e->getMessage());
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
            // Check for pre-order items that came back in stock
            $preOrderItems = $this->preOrderModel->getUserPreOrdersWithProducts($userId);
            
            foreach ($preOrderItems as $item) {
                if ($item['stock'] > 0 && $item['notify_when_available']) {
                    $notifications[] = [
                        'id' => 'preorder_' . $item['id'],
                        'type' => 'stock_alert',
                        'title' => $item['product_name'] . ' is back in stock!',
                        'message' => 'Your pre-ordered item is now available (Stock: ' . $item['stock'] . ')',
                        'created_at' => $item['updated_at'] ?? $item['created_at'],
                        'time_ago' => $this->timeAgo($item['updated_at'] ?? $item['created_at']),
                        'is_read' => false,
                        'action_url' => '/student/products/show/' . $item['product_id'],
                        'action_text' => 'View Product',
                        'data' => ['product_id' => $item['product_id'], 'preorder_id' => $item['id'], 'dynamic' => true]
                    ];
                }
            }
        } catch (\Exception $e) {
            log_message('error', '[STUDENT-PREORDER-NOTIFICATIONS] Exception: ' . $e->getMessage());
        }
        
        return $notifications;
    }

    /**
     * Get student stock notifications
     */
    private function getStudentStockNotifications($userId)
    {
        $notifications = [];
        
        try {
            // Low stock alerts for products in cart or recently viewed
            $lowStockProducts = $this->productModel->where('stock <=', 5)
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
                    'is_read' => true, // Auto-read for general alerts
                    'action_url' => '/student/products/show/' . $product['id'],
                    'action_text' => 'View Product',
                    'data' => ['product_id' => $product['id'], 'stock' => $product['stock'], 'dynamic' => true]
                ];
            }
        } catch (\Exception $e) {
            log_message('error', '[STUDENT-STOCK-NOTIFICATIONS] Exception: ' . $e->getMessage());
        }
        
        return $notifications;
    }

    /**
     * Get admin order notifications
     */
    private function getAdminOrderNotifications()
    {
        $notifications = [];
        
        try {
            // Pending orders
            $pendingOrders = $this->orderModel->where('status', 'pending')
                                             ->orderBy('created_at', 'DESC')
                                             ->findAll(10);
            
            foreach ($pendingOrders as $order) {
                $notifications[] = [
                    'id' => 'admin_order_' . $order['id'],
                    'type' => 'new_order',
                    'title' => 'New Order Received',
                    'message' => 'Order ' . $order['order_number'] . ' needs processing',
                    'created_at' => $order['created_at'],
                    'time_ago' => $this->timeAgo($order['created_at']),
                    'is_read' => false,
                    'action_url' => '/admin/orders/view/' . $order['id'],
                    'action_text' => 'Process Order',
                    'data' => ['order_id' => $order['id'], 'dynamic' => true]
                ];
            }
        } catch (\Exception $e) {
            log_message('error', '[ADMIN-ORDER-NOTIFICATIONS] Exception: ' . $e->getMessage());
        }
        
        return $notifications;
    }

    /**
     * Get admin inventory notifications
     */
    private function getAdminInventoryNotifications()
    {
        $notifications = [];
        
        try {
            // Out of stock products
            $outOfStockProducts = $this->productModel->where('stock', 0)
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
                    'is_read' => false,
                    'action_url' => '/admin/products/edit/' . $product['id'],
                    'action_text' => 'Manage Stock',
                    'data' => ['product_id' => $product['id'], 'dynamic' => true]
                ];
            }
        } catch (\Exception $e) {
            log_message('error', '[ADMIN-INVENTORY-NOTIFICATIONS] Exception: ' . $e->getMessage());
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
            // System stats as notifications
            $todayOrders = $this->orderModel->where('DATE(created_at)', date('Y-m-d'))->countAllResults();
            
            if ($todayOrders > 0) {
                $notifications[] = [
                    'id' => 'system_daily_' . date('Y-m-d'),
                    'type' => 'system',
                    'title' => 'Daily Sales Report',
                    'message' => $todayOrders . ' orders received today',
                    'created_at' => date('Y-m-d H:i:s'),
                    'time_ago' => 'Today',
                    'is_read' => true,
                    'action_url' => '/admin/reports',
                    'action_text' => 'View Reports',
                    'data' => ['orders_count' => $todayOrders, 'dynamic' => true]
                ];
            }
        } catch (\Exception $e) {
            log_message('error', '[ADMIN-SYSTEM-NOTIFICATIONS] Exception: ' . $e->getMessage());
        }
        
        return $notifications;
    }

    /**
     * Get cashier order notifications
     */
    private function getCashierOrderNotifications()
    {
        $notifications = [];
        
        try {
            // Ready orders
            $readyOrders = $this->orderModel->where('status', 'ready')
                                           ->orderBy('created_at', 'DESC')
                                           ->findAll(10);
            
            foreach ($readyOrders as $order) {
                $notifications[] = [
                    'id' => 'cashier_order_' . $order['id'],
                    'type' => 'order_update',
                    'title' => 'Order Ready for Pickup',
                    'message' => 'Order ' . $order['order_number'] . ' awaiting customer',
                    'created_at' => $order['updated_at'] ?? $order['created_at'],
                    'time_ago' => $this->timeAgo($order['updated_at'] ?? $order['created_at']),
                    'is_read' => false,
                    'action_url' => '/cashier/dashboard',
                    'action_text' => 'Process Payment',
                    'data' => ['order_id' => $order['id'], 'dynamic' => true]
                ];
            }
        } catch (\Exception $e) {
            log_message('error', '[CASHIER-ORDER-NOTIFICATIONS] Exception: ' . $e->getMessage());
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
            // Recent completed orders (payments received)
            $completedOrders = $this->orderModel->where('status', 'completed')
                                               ->where('updated_at >', date('Y-m-d H:i:s', strtotime('-1 day')))
                                               ->orderBy('updated_at', 'DESC')
                                               ->findAll(5);
            
            foreach ($completedOrders as $order) {
                $notifications[] = [
                    'id' => 'payment_' . $order['id'],
                    'type' => 'payment_received',
                    'title' => 'Payment Received',
                    'message' => 'Order ' . $order['order_number'] . ' - ₱' . number_format($order['total'], 2),
                    'created_at' => $order['updated_at'],
                    'time_ago' => $this->timeAgo($order['updated_at']),
                    'is_read' => true,
                    'action_url' => '/cashier/receipt/' . $order['id'],
                    'action_text' => 'Print Receipt',
                    'data' => ['order_id' => $order['id'], 'amount' => $order['total'], 'dynamic' => true]
                ];
            }
        } catch (\Exception $e) {
            log_message('error', '[CASHIER-PAYMENT-NOTIFICATIONS] Exception: ' . $e->getMessage());
        }
        
        return $notifications;
    }

    /**
     * Get GSU vehicle notifications
     */
    private function getGSUVehicleNotifications()
    {
        $notifications = [];
        
        try {
            // Check if vehicle_passes table exists
            if ($this->db->tableExists('vehicle_passes')) {
                $vehiclePassModel = new \App\Models\VehiclePassModel();
                
                // Pending vehicle pass applications
                $pendingApplications = $vehiclePassModel->where('status', 'pending')
                                                       ->orderBy('created_at', 'DESC')
                                                       ->findAll(10);
                
                foreach ($pendingApplications as $application) {
                    $notifications[] = [
                        'id' => 'vehicle_pass_' . $application['id'],
                        'type' => 'vehicle_pass',
                        'title' => 'Vehicle Pass Application',
                        'message' => 'Application #' . $application['application_number'] . ' pending review',
                        'created_at' => $application['created_at'],
                        'time_ago' => $this->timeAgo($application['created_at']),
                        'is_read' => false,
                        'action_url' => '/gsu/vehicle-pass/view/' . $application['id'],
                        'action_text' => 'Review Application',
                        'data' => ['application_id' => $application['id'], 'dynamic' => true]
                    ];
                }
            }
        } catch (\Exception $e) {
            log_message('error', '[GSU-VEHICLE-NOTIFICATIONS] Exception: ' . $e->getMessage());
        }
        
        return $notifications;
    }

    /**
     * Get GSU system notifications
     */
    private function getGSUSystemNotifications()
    {
        $notifications = [];
        
        try {
            // General system notifications for GSU
            $notifications[] = [
                'id' => 'gsu_system_' . date('Y-m-d'),
                'type' => 'system',
                'title' => 'System Status',
                'message' => 'All systems operational',
                'created_at' => date('Y-m-d H:i:s'),
                'time_ago' => 'Today',
                'is_read' => true,
                'action_url' => '/gsu/dashboard',
                'action_text' => 'View Dashboard',
                'data' => ['dynamic' => true]
            ];
        } catch (\Exception $e) {
            log_message('error', '[GSU-SYSTEM-NOTIFICATIONS] Exception: ' . $e->getMessage());
        }
        
        return $notifications;
    }

    /**
     * Mark notification as read
     */
    public function markAsRead($notificationId = null)
    {
        $user = $this->getCurrentUser();
        
        if (!$user['authenticated']) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Authentication required'
            ])->setStatusCode(401);
        }

        // Get notification ID from URL parameter or POST data
        if (!$notificationId) {
            $input = str_contains($this->request->getHeaderLine('Content-Type'), 'application/json')
                ? ($this->request->getJSON(true) ?? []) : $this->request->getPost();
            $notificationId = $input['notification_id'] ?? null;
        }

        if (!$notificationId) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Notification ID is required'
            ])->setStatusCode(400);
        }

        try {
            $result = $this->notificationModel->markAsRead($notificationId, $user['user_id'], $user['user_type'] !== 'student');

            if ($result) {
                // Get updated unread count
                $unreadCount = $this->notificationModel->getUnreadCount($user['user_id'], $user['user_type'] !== 'student');

                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Notification marked as read',
                    'unread_count' => $unreadCount
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Failed to mark notification as read'
                ])->setStatusCode(400);
            }

        } catch (\Exception $e) {
            log_message('error', '[UNIFIED-NOTIFICATION-MARK-READ] Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to mark notification as read'
            ])->setStatusCode(500);
        }
    }

    /**
     * Mark all notifications as read
     */
    public function markAllAsRead()
    {
        $user = $this->getCurrentUser();
        
        if (!$user['authenticated']) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Authentication required'
            ])->setStatusCode(401);
        }

        try {
            $result = $this->notificationModel->markAllAsRead($user['user_id'], $user['user_type'] !== 'student');

            if ($result) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'All notifications marked as read',
                    'unread_count' => 0
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Failed to mark notifications as read'
                ])->setStatusCode(400);
            }

        } catch (\Exception $e) {
            log_message('error', '[UNIFIED-NOTIFICATION-MARK-ALL-READ] Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to mark notifications as read'
            ])->setStatusCode(500);
        }
    }

    /**
     * Get recent notifications for real-time updates and header dropdown
     */
    public function getRecentNotifications()
    {
        $user = $this->getCurrentUser();
        
        if (!$user['authenticated']) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Authentication required',
                'notifications' => []
            ])->setStatusCode(401);
        }

        try {
            // Get since parameter for polling
            $since = $this->request->getGet('since');
            $limit = $this->request->getGet('limit') ?? 10;
            $includeDynamic = $this->request->getGet('include_dynamic') ?? true;

            $notifications = $this->notificationModel->getRecentNotifications(
                $user['user_id'], 
                $since, 
                max(1, min(100, (int) $limit)),
                $user['user_type'] !== 'student'
            );

            // Add dynamic notifications if requested
            if (filter_var($includeDynamic, FILTER_VALIDATE_BOOLEAN)) {
                $dynamicNotifications = $this->generateDynamicNotifications($user['user_type'], $user['user_id']);
                $notifications = array_merge($notifications, $dynamicNotifications);
                
                // Sort by created_at descending
                usort($notifications, function($a, $b) {
                    return strtotime($b['created_at']) - strtotime($a['created_at']);
                });
                
                // Limit to requested amount
                $notifications = array_slice($notifications, 0, (int) $limit);
            }

            $unreadCount = $this->notificationModel->getUnreadCount($user['user_id'], $user['user_type'] !== 'student');

            return $this->response->setJSON([
                'success' => true,
                'notifications' => $notifications,
                'unread_count' => $unreadCount,
                'user_type' => $user['user_type'],
                'timestamp' => date('Y-m-d H:i:s'),
                'has_new' => !empty($notifications)
            ]);

        } catch (\Exception $e) {
            log_message('error', '[UNIFIED-NOTIFICATION-RECENT] Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to get recent notifications',
                'notifications' => [],
                'unread_count' => 0
            ])->setStatusCode(500);
        }
    }

    /**
     * Get notification statistics
     */
    public function getStats()
    {
        $user = $this->getCurrentUser();
        
        if (!$user['authenticated']) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Authentication required'
            ])->setStatusCode(401);
        }

        try {
            $stats = $this->notificationModel->getNotificationStats($user['user_id'], $user['user_type'] !== 'student');

            return $this->response->setJSON([
                'success' => true,
                'stats' => $stats,
                'user_type' => $user['user_type'],
                'timestamp' => date('Y-m-d H:i:s')
            ]);

        } catch (\Exception $e) {
            log_message('error', '[UNIFIED-NOTIFICATION-STATS] Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to get notification stats'
            ])->setStatusCode(500);
        }
    }

    /**
     * Get user notification preferences
     */
    public function getPreferences()
    {
        $user = $this->getCurrentUser();
        
        if (!$user['authenticated']) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Authentication required'
            ])->setStatusCode(401);
        }

        try {
            $preferences = $this->preferencesModel->getUserPreferences($user['user_id']);

            return $this->response->setJSON([
                'success' => true,
                'preferences' => $preferences,
                'user_type' => $user['user_type'],
                'timestamp' => date('Y-m-d H:i:s')
            ]);

        } catch (\Exception $e) {
            log_message('error', '[UNIFIED-NOTIFICATION-PREFERENCES] Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to get notification preferences'
            ])->setStatusCode(500);
        }
    }

    /**
     * Update user notification preferences
     */
    public function updatePreferences()
    {
        $user = $this->getCurrentUser();
        
        if (!$user['authenticated']) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Authentication required'
            ])->setStatusCode(401);
        }

        try {
            $preferences = [
                'stock_alerts' => $this->request->getPost('stock_alerts') ? 1 : 0,
                'order_updates' => $this->request->getPost('order_updates') ? 1 : 0,
                'system_notifications' => $this->request->getPost('system_notifications') ? 1 : 0,
                'promotions' => $this->request->getPost('promotions') ? 1 : 0,
                'preorder_notifications' => $this->request->getPost('preorder_notifications') ? 1 : 0,
                'vehicle_pass_notifications' => $this->request->getPost('vehicle_pass_notifications') ? 1 : 0,
                'email_notifications' => $this->request->getPost('email_notifications') ? 1 : 0,
                'push_notifications' => $this->request->getPost('push_notifications') ? 1 : 0
            ];
            
            $result = $this->preferencesModel->updatePreferences($user['user_id'], $preferences);
            
            return $this->response->setJSON($result);

        } catch (\Exception $e) {
            log_message('error', '[UNIFIED-NOTIFICATION-UPDATE-PREFERENCES] Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to update notification preferences'
            ])->setStatusCode(500);
        }
    }

    /**
     * Real-time notification polling for updates
     */
    public function poll()
    {
        $user = $this->getCurrentUser();
        
        if (!$user['authenticated']) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Authentication required'
            ])->setStatusCode(401);
        }

        try {
            $lastCheck = $this->request->getGet('last_check');
            
            // Get notifications created after last check
            $builder = $this->notificationModel->where($user['user_type'] === 'student' ? 'student_id' : 'admin_id', $user['user_id']);
            
            if ($lastCheck) {
                $builder->where('created_at >', $lastCheck);
            }
            
            $newNotifications = $builder->orderBy('created_at', 'DESC')
                                       ->limit(10)
                                       ->get()
                                       ->getResultArray();
            
            // Decode JSON data for each notification
            foreach ($newNotifications as &$notification) {
                if ($notification['data']) {
                    $notification['data'] = json_decode($notification['data'], true);
                }
            }
            
            $unreadCount = $this->notificationModel->getUnreadCount($user['user_id'], $user['user_type'] !== 'student');
            
            return $this->response->setJSON([
                'success' => true,
                'new_notifications' => $newNotifications,
                'unread_count' => $unreadCount,
                'has_new' => !empty($newNotifications),
                'user_type' => $user['user_type'],
                'timestamp' => date('Y-m-d H:i:s')
            ]);

        } catch (\Exception $e) {
            log_message('error', '[UNIFIED-NOTIFICATION-POLL] Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to poll notifications'
            ])->setStatusCode(500);
        }
    }

    /**
     * Create a test notification (for development/testing)
     */
    public function createTestNotification()
    {
        // Only allow in development mode
        if (ENVIRONMENT !== 'development') {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Test endpoints only available in development mode'
            ])->setStatusCode(403);
        }

        $user = $this->getCurrentUser();
        
        if (!$user['authenticated']) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Authentication required'
            ])->setStatusCode(401);
        }

        try {
            $result = $this->notificationModel->createNotification(
                $user['user_id'],
                'system',
                'Test Notification',
                'This is a unified test notification created at ' . date('Y-m-d H:i:s'),
                ['test' => true, 'created_at' => date('Y-m-d H:i:s'), 'user_type' => $user['user_type']],
                $user['user_type'] === 'student' ? '/student/dashboard' : '/' . $user['user_type'] . '/dashboard',
                'Go to Dashboard'
            );

            return $this->response->setJSON($result);

        } catch (\Exception $e) {
            log_message('error', '[UNIFIED-NOTIFICATION-TEST] Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to create test notification'
            ])->setStatusCode(500);
        }
    }

    /**
     * Calculate time ago
     */
    private function timeAgo($dateString)
    {
        try {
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
        } catch (\Exception $e) {
            return 'Unknown';
        }
    }
}
