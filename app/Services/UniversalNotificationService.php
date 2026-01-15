<?php

namespace App\Services;

use App\Models\UniversalNotificationModel;
use App\Models\UniversalNotificationPreferencesModel;
use App\Models\PreOrderModel;

class UniversalNotificationService
{
    protected $notificationModel;
    protected $preferencesModel;
    protected $preOrderModel;

    public function __construct()
    {
        $this->notificationModel = new UniversalNotificationModel();
        $this->preferencesModel = new UniversalNotificationPreferencesModel();
        $this->preOrderModel = new PreOrderModel();
    }

    /**
     * Create a notification for specific user
     */
    public function createNotification($userId, $userType, $title, $message, $type = 'system', $data = null, $expiresAt = null)
    {
        // Check if user can receive this type of notification
        if (!$this->canSendNotification($userId, $userType, $type)) {
            return false;
        }

        return $this->notificationModel->createNotification(
            $userId, $userType, $title, $message, $type, $data, $expiresAt
        );
    }

    /**
     * Check if user can receive notification based on preferences
     */
    public function canSendNotification($userId, $userType, $type)
    {
        return $this->preferencesModel->canReceiveNotification($userId, $userType, $type);
    }

    /**
     * Create role-specific notifications (for all users of a role)
     */
    public function notifyUserRole($userType, $title, $message, $notificationType = 'system', $data = null, $expiresAt = null)
    {
        return $this->notificationModel->createRoleSpecificNotification(
            $userType, $title, $message, $notificationType, $data, $expiresAt
        );
    }

    /**
     * Process stock alerts for pre-order notifications
     */
    public function processStockAlerts($productId, $newStock, $oldStock = 0)
    {
        if ($oldStock > 0 || $newStock <= 0) {
            return false; // Only notify when stock goes from 0 to available
        }

        // Get product details
        $productModel = new \App\Models\ProductModel();
        $product = $productModel->find($productId);
        
        if (!$product) {
            return false;
        }

        // Get users who have pre-ordered this product
        $usersWithPreOrder = $this->preOrderModel->getUsersWithProductPreOrder($productId);
        
        if (empty($usersWithPreOrder)) {
            return false;
        }

        $title = "Stock Alert: {$product['name']} is back!";
        $message = "Good news! {$product['name']} is now back in stock with {$newStock} units available. Your pre-order can now be fulfilled!";
        
        $data = [
            'product_id' => $productId,
            'product_name' => $product['name'],
            'new_stock' => $newStock,
            'price' => $product['price']
        ];

        $notifications = [];
        foreach ($usersWithPreOrder as $user) {
            if ($this->canSendNotification($user['student_id'], 'student', 'stock_alert')) {
                $notifications[] = [
                    'user_id' => $user['student_id'],
                    'user_type' => 'student'
                ];
            }
        }

        if (!empty($notifications)) {
            return $this->notificationModel->createBulkNotifications(
                $notifications, $title, $message, 'stock_alert', $data
            );
        }

        return false;
    }

    /**
     * Notify admins of new orders
     */
    public function notifyNewOrder($orderId, $orderTotal, $customerName)
    {
        $title = "New Order Received";
        $message = "New order #{$orderId} from {$customerName} worth ₱" . number_format($orderTotal, 2);
        
        $data = [
            'order_id' => $orderId,
            'order_total' => $orderTotal,
            'customer_name' => $customerName
        ];

        return $this->notifyUserRole('admin', $title, $message, 'new_order', $data);
    }

    /**
     * Notify cashiers of orders ready for pickup
     */
    public function notifyOrderReady($orderId, $customerName)
    {
        $title = "Order Ready for Pickup";
        $message = "Order #{$orderId} for {$customerName} is ready for pickup";
        
        $data = [
            'order_id' => $orderId,
            'customer_name' => $customerName,
            'action' => 'pickup_ready'
        ];

        return $this->notifyUserRole('cashier', $title, $message, 'order_update', $data);
    }

    /**
     * Notify admins of low stock
     */
    public function notifyLowStock($productId, $productName, $currentStock, $threshold = 10)
    {
        if ($currentStock > $threshold) {
            return false;
        }

        $title = "Low Stock Alert";
        $message = "Product '{$productName}' is running low with only {$currentStock} units remaining";
        
        $data = [
            'product_id' => $productId,
            'product_name' => $productName,
            'current_stock' => $currentStock,
            'threshold' => $threshold
        ];

        return $this->notifyUserRole('admin', $title, $message, 'low_stock', $data);
    }

    /**
     * Notify GSU admins of vehicle pass applications
     */
    public function notifyVehiclePassApplication($applicationId, $studentName, $vehicleType)
    {
        $title = "New Vehicle Pass Application";
        $message = "New vehicle pass application from {$studentName} for {$vehicleType}";
        
        $data = [
            'application_id' => $applicationId,
            'student_name' => $studentName,
            'vehicle_type' => $vehicleType,
            'action' => 'review_required'
        ];

        return $this->notifyUserRole('gsu', $title, $message, 'approval_required', $data);
    }

    /**
     * Notify student of order status update
     */
    public function notifyOrderStatusUpdate($studentId, $orderId, $status, $message = null)
    {
        $statusMessages = [
            'confirmed' => 'Your order has been confirmed and is being prepared',
            'preparing' => 'Your order is being prepared',
            'ready' => 'Your order is ready for pickup!',
            'completed' => 'Your order has been completed. Thank you!',
            'cancelled' => 'Your order has been cancelled'
        ];

        $title = "Order Update - Order #{$orderId}";
        $notificationMessage = $message ?: ($statusMessages[$status] ?? "Your order status has been updated to {$status}");
        
        $data = [
            'order_id' => $orderId,
            'status' => $status,
            'action' => $status === 'ready' ? 'pickup_now' : 'view_order'
        ];

        return $this->createNotification(
            $studentId, 'student', $title, $notificationMessage, 'order_update', $data
        );
    }

    /**
     * Notify admins of inventory alerts
     */
    public function notifyInventoryAlert($message, $type = 'general', $data = null)
    {
        $title = "Inventory Alert";
        
        return $this->notifyUserRole('admin', $title, $message, 'inventory_alert', $data);
    }

    /**
     * Notify users of system maintenance
     */
    public function notifySystemMaintenance($title, $message, $userTypes = ['student', 'admin', 'cashier'], $expiresAt = null)
    {
        $data = [
            'maintenance' => true,
            'priority' => 'high'
        ];

        $results = [];
        foreach ($userTypes as $userType) {
            $results[$userType] = $this->notifyUserRole($userType, $title, $message, 'system', $data, $expiresAt);
        }

        return $results;
    }

    /**
     * Send promotional notifications to students
     */
    public function sendPromotionalNotification($title, $message, $data = null, $expiresAt = null)
    {
        return $this->notifyUserRole('student', $title, $message, 'promotional', $data, $expiresAt);
    }

    /**
     * Notify payment received
     */
    public function notifyPaymentReceived($orderId, $amount, $paymentMethod)
    {
        $title = "Payment Received";
        $message = "Payment of ₱" . number_format($amount, 2) . " received for order #{$orderId} via {$paymentMethod}";
        
        $data = [
            'order_id' => $orderId,
            'amount' => $amount,
            'payment_method' => $paymentMethod
        ];

        return $this->notifyUserRole('admin', $title, $message, 'payment_received', $data);
    }

    /**
     * Get user notifications with pagination
     */
    public function getUserNotifications($userId, $userType, $limit = 50, $offset = 0, $unreadOnly = false)
    {
        return $this->notificationModel->getUserNotifications($userId, $userType, $limit, $offset, $unreadOnly);
    }

    /**
     * Get unread notification count
     */
    public function getUnreadCount($userId, $userType)
    {
        return $this->notificationModel->getUnreadCount($userId, $userType);
    }

    /**
     * Mark notification as read
     */
    public function markAsRead($notificationId, $userId = null, $userType = null)
    {
        return $this->notificationModel->markAsRead($notificationId, $userId, $userType);
    }

    /**
     * Mark all notifications as read
     */
    public function markAllAsRead($userId, $userType)
    {
        return $this->notificationModel->markAllAsRead($userId, $userType);
    }

    /**
     * Get notification statistics
     */
    public function getNotificationStats($userId, $userType)
    {
        return $this->notificationModel->getNotificationStats($userId, $userType);
    }

    /**
     * Clean up old notifications
     */
    public function cleanupNotifications()
    {
        // Clean expired notifications
        $expiredCount = $this->notificationModel->cleanupExpiredNotifications();
        
        // Clean old read notifications (older than 30 days)
        $oldCount = $this->notificationModel->cleanupOldNotifications(30);
        
        return [
            'expired_cleaned' => $expiredCount,
            'old_cleaned' => $oldCount
        ];
    }

    /**
     * Get user preferences
     */
    public function getUserPreferences($userId, $userType)
    {
        return $this->preferencesModel->getUserPreferences($userId, $userType);
    }

    /**
     * Update user preferences
     */
    public function updateUserPreferences($userId, $userType, $preferences)
    {
        return $this->preferencesModel->updatePreferences($userId, $userType, $preferences);
    }

    /**
     * Get available notification types for user
     */
    public function getAvailableNotificationTypes($userType)
    {
        return $this->preferencesModel->getAvailableNotificationTypes($userType);
    }
}