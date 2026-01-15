<?php

namespace App\Services;

use App\Models\PreOrderModel;
use App\Models\ProductModel;

/**
 * NotificationService - Handles stock-related notifications for pre-orders
 * 
 * This service is responsible for:
 * - Processing pre-order stock alerts when products come back in stock
 * - Integrating with ComprehensiveNotificationService for actual notification delivery
 * - Logging all notification activities for debugging
 */
class NotificationService
{
    protected $preOrderModel;
    protected $productModel;
    protected $comprehensiveNotificationService;

    public function __construct()
    {
        $this->preOrderModel = new PreOrderModel();
        $this->productModel = new ProductModel();
        $this->comprehensiveNotificationService = new \App\Services\ComprehensiveNotificationService();
    }

    /**
     * Process pre-order stock alerts when a product comes back in stock
     * 
     * @param int $productId The product that came back in stock
     * @param int $newStock New stock quantity
     * @param int $oldStock Previous stock quantity
     * @return array Result with success status and details
     */
    public function processPreOrderStockAlerts($productId, $newStock, $oldStock)
    {
        log_message('debug', "[NOTIFICATION-SERVICE] Processing pre-order alerts for product {$productId} - Old Stock: {$oldStock}, New Stock: {$newStock}");

        try {
            // Only process if stock went from 0 or negative to positive
            if ($oldStock > 0 || $newStock <= 0) {
                log_message('debug', "[NOTIFICATION-SERVICE] No pre-order notifications needed - stock conditions not met");
                return [
                    'success' => true,
                    'message' => 'Stock conditions not met for pre-order notifications',
                    'notifications_sent' => 0
                ];
            }

            // Get product details
            $product = $this->productModel->find($productId);
            if (!$product) {
                log_message('error', "[NOTIFICATION-SERVICE] Product {$productId} not found");
                return [
                    'success' => false,
                    'message' => 'Product not found',
                    'notifications_sent' => 0
                ];
            }

            // Get all users who have pre-ordered this product
            $preOrderUsers = $this->preOrderModel->getUsersWithProductPreOrder($productId);
            log_message('debug', "[NOTIFICATION-SERVICE] Found " . count($preOrderUsers) . " users with pre-orders for product {$productId}");

            if (empty($preOrderUsers)) {
                log_message('debug', "[NOTIFICATION-SERVICE] No pre-order users found for product {$productId}");
                return [
                    'success' => true,
                    'message' => 'No users with pre-orders found',
                    'notifications_sent' => 0
                ];
            }

            $notificationsSent = 0;
            $errors = [];
            $notifiedUserIds = [];

            // Create notifications for each pre-order user
            foreach ($preOrderUsers as $user) {
                try {
                    // Create notification title and message
                    $title = "🎉 Pre-Order Item Available!";
                    $message = "Great news! '{$product['name']}' is now back in stock! Your pre-order item is available for purchase.";
                    
                    // Prepare notification data
                    $data = [
                        'product_id' => $productId,
                        'product_name' => $product['name'],
                        'new_stock' => $newStock,
                        'old_stock' => $oldStock,
                        'pre_order_id' => $user['id'] ?? null,
                        'priority' => 'high',
                        'notification_source' => 'system_to_student'
                    ];
                    
                    $actionUrl = base_url('student/products');
                    $actionText = 'View Products';
                    
                    // Create the notification using ComprehensiveNotificationService
                    $notificationResult = $this->comprehensiveNotificationService->createNotification(
                        $user['student_id'],
                        'pre_order_stock_available',
                        $title,
                        $message,
                        $data,
                        'product',
                        $productId,
                        $actionUrl,
                        $actionText
                    );
                    
                    if ($notificationResult) {
                        $notificationsSent++;
                        $notifiedUserIds[] = $user['student_id'];
                        log_message('info', "[NOTIFICATION-SERVICE] Pre-order notification sent to user {$user['student_id']} for product {$productId}");
                    } else {
                        $errors[] = "Failed to notify user {$user['student_id']}";
                        log_message('error', "[NOTIFICATION-SERVICE] Failed to send notification to user {$user['student_id']}");
                    }
                    
                } catch (\Exception $e) {
                    $errors[] = "Exception notifying user {$user['student_id']}: " . $e->getMessage();
                    log_message('error', "[NOTIFICATION-SERVICE] Exception while notifying user {$user['student_id']}: " . $e->getMessage());
                }
            }

            // Log the stock change in the tracking table
            try {
                $db = \Config\Database::connect();
                $db->table('stock_change_notifications')->insert([
                    'product_id' => $productId,
                    'old_stock' => $oldStock,
                    'new_stock' => $newStock,
                    'change_type' => 'restock',
                    'notified_users' => json_encode($notifiedUserIds),
                    'notification_count' => $notificationsSent,
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            } catch (\Exception $e) {
                log_message('error', "[NOTIFICATION-SERVICE] Failed to log stock change: " . $e->getMessage());
            }

            // Return results
            $result = [
                'success' => $notificationsSent > 0,
                'message' => $notificationsSent > 0 ? 
                    "Successfully sent {$notificationsSent} pre-order notifications" : 
                    "No notifications were sent",
                'notifications_sent' => $notificationsSent,
                'total_users' => count($preOrderUsers),
                'product_name' => $product['name']
            ];

            if (!empty($errors)) {
                $result['errors'] = $errors;
                $result['message'] .= '. Some notifications failed: ' . implode(', ', $errors);
            }

            log_message('info', "[NOTIFICATION-SERVICE] Pre-order notification process completed - Product: {$productId}, Sent: {$notificationsSent}, Total Users: " . count($preOrderUsers));
            
            return $result;

        } catch (\Exception $e) {
            log_message('error', "[NOTIFICATION-SERVICE] Exception in processPreOrderStockAlerts: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Exception occurred: ' . $e->getMessage(),
                'notifications_sent' => 0
            ];
        }
    }

    /**
     * Alias for processPreOrderStockAlerts for backward compatibility
     */
    public function processStockAlerts($productId, $newStock, $oldStock)
    {
        return $this->processPreOrderStockAlerts($productId, $newStock, $oldStock);
    }

    /**
     * Get pre-order notification statistics
     * 
     * @param int|null $productId Optional product ID to filter by
     * @return array Statistics about pre-order notifications
     */
    public function getPreOrderNotificationStats($productId = null)
    {
        try {
            $db = \Config\Database::connect();
            $builder = $db->table('notifications');
            
            $builder->where('type', 'pre_order_stock_available');
            
            if ($productId) {
                $builder->where('reference_id', $productId);
                $builder->where('reference_type', 'product_stock');
            }
            
            $totalNotifications = $builder->countAllResults();
            
            // Reset builder for read notifications
            $builder = $db->table('notifications');
            $builder->where('type', 'pre_order_stock_available');
            $builder->where('read_at IS NOT', null);
            
            if ($productId) {
                $builder->where('reference_id', $productId);
                $builder->where('reference_type', 'product_stock');
            }
            
            $readNotifications = $builder->countAllResults();
            
            return [
                'success' => true,
                'total_notifications' => $totalNotifications,
                'read_notifications' => $readNotifications,
                'unread_notifications' => $totalNotifications - $readNotifications,
                'read_percentage' => $totalNotifications > 0 ? round(($readNotifications / $totalNotifications) * 100, 2) : 0
            ];
            
        } catch (\Exception $e) {
            log_message('error', "[NOTIFICATION-SERVICE] Error getting pre-order stats: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Clean up old pre-order notifications
     * 
     * @param int $daysOld Number of days old to consider for cleanup (default: 30)
     * @return array Cleanup results
     */
    public function cleanupOldPreOrderNotifications($daysOld = 30)
    {
        try {
            $db = \Config\Database::connect();
            $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$daysOld} days"));
            
            $deletedCount = $db->table('notifications')
                ->where('type', 'pre_order_stock_available')
                ->where('created_at <', $cutoffDate)
                ->delete();
                
            log_message('info', "[NOTIFICATION-SERVICE] Cleaned up {$deletedCount} old pre-order notifications (older than {$daysOld} days)");
            
            return [
                'success' => true,
                'deleted_count' => $deletedCount,
                'cutoff_date' => $cutoffDate
            ];
            
        } catch (\Exception $e) {
            log_message('error', "[NOTIFICATION-SERVICE] Error during cleanup: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}