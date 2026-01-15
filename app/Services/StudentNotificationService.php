<?php

namespace App\Services;

use App\Models\NotificationModel;
use App\Models\VehiclePassModel;
use App\Models\PreOrderModel;
use App\Models\ProductModel;
use App\Models\OrderModel;

class StudentNotificationService
{
    protected $notificationModel;
    protected $vehiclePassModel;
    protected $preOrderModel;
    protected $productModel;
    protected $orderModel;

    public function __construct()
    {
        $this->notificationModel = new NotificationModel();
        $this->vehiclePassModel = new VehiclePassModel();
        $this->preOrderModel = new PreOrderModel();
        $this->productModel = new ProductModel();
        $this->orderModel = new OrderModel();
    }

    /**
     * Create Order Status Notification
     */
    public function createOrderNotification(int $orderId, string $status, int $studentId, array $additionalData = []): bool
    {
        try {
            // Get order details
            $order = $this->orderModel->find($orderId);
            if (!$order) {
                log_message('error', "[NOTIFICATION] Order {$orderId} not found for notification");
                return false;
            }

            // Prepare notification data based on status
            $notificationData = $this->getOrderNotificationData($status, $order, $additionalData);
            
            if (!$notificationData) {
                log_message('warning', "[NOTIFICATION] No notification data for order status: {$status}");
                return false;
            }

            // Create the notification
            return $this->createNotification(
                $studentId,
                'order_update',
                $notificationData['message'],
                'order',
                $orderId,
                array_merge($notificationData['data'], $additionalData)
            );

        } catch (\Exception $e) {
            log_message('error', "[NOTIFICATION] Error creating order notification: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create Vehicle Pass Status Notification
     */
    public function createVehiclePassNotification(int $applicationId, string $status, int $studentId, array $additionalData = []): bool
    {
        try {
            // Get application details
            $application = $this->vehiclePassModel->find($applicationId);
            if (!$application) {
                log_message('error', "[NOTIFICATION] Vehicle pass application {$applicationId} not found for notification");
                return false;
            }

            // Prepare notification data based on status
            $notificationData = $this->getVehiclePassNotificationData($status, $application, $additionalData);
            
            if (!$notificationData) {
                log_message('warning', "[NOTIFICATION] No notification data for vehicle pass status: {$status}");
                return false;
            }

            // Create the notification
            return $this->createNotification(
                $studentId,
                'vehicle_pass_update',
                $notificationData['message'],
                'vehicle_pass',
                $applicationId,
                array_merge($notificationData['data'], $additionalData)
            );

        } catch (\Exception $e) {
            log_message('error', "[NOTIFICATION] Error creating vehicle pass notification: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create Sticker Assignment Notification
     */
    public function createStickerAssignmentNotification(int $applicationId, string $stickerNumber, int $studentId): bool
    {
        try {
            $application = $this->vehiclePassModel->find($applicationId);
            if (!$application) {
                return false;
            }

            $message = "Great news! Sticker #{$stickerNumber} has been assigned to your vehicle pass application #{$application['application_number']}. Please proceed to the GSU office for collection.";

            return $this->createNotification(
                $studentId,
                'vehicle_pass_update',
                $message,
                'sticker_assignment',
                $applicationId,
                [
                    'sticker_number' => $stickerNumber,
                    'application_number' => $application['application_number'],
                    'action_url' => base_url('route/vehicle-pass/view/' . $applicationId),
                    'action_text' => 'View Details'
                ]
            );

        } catch (\Exception $e) {
            log_message('error', "[NOTIFICATION] Error creating sticker assignment notification: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get Order Notification Data
     */
    protected function getOrderNotificationData(string $status, array $order, array $additionalData = []): ?array
    {
        $orderNumber = $order['order_number'] ?? '#' . $order['id'];
        $totalAmount = $order['total_amount'] ?? 0;
        
        switch ($status) {
            case 'confirmed':
            case 'order_confirmed':
                return [
                    'message' => "Great! Your order {$orderNumber} has been confirmed and is being prepared. Total: ₱" . number_format($totalAmount, 2),
                    'data' => [
                        'order_id' => $order['id'],
                        'order_number' => $orderNumber,
                        'status' => 'confirmed',
                        'total_amount' => $totalAmount,
                        'action_url' => base_url('route/orders/view/' . $order['id']),
                        'action_text' => 'View Order',
                        'priority' => 'high'
                    ]
                ];

            case 'ready':
            case 'ready_for_pickup':
                return [
                    'message' => "Your order {$orderNumber} is ready for pickup! Please proceed to the counter with your QR code.",
                    'data' => [
                        'order_id' => $order['id'],
                        'order_number' => $orderNumber,
                        'status' => 'ready_for_pickup',
                        'total_amount' => $totalAmount,
                        'action_url' => base_url('route/orders/view/' . $order['id']),
                        'action_text' => 'View QR Code',
                        'priority' => 'high'
                    ]
                ];

            case 'completed':
            case 'order_completed':
                return [
                    'message' => "Thank you! Your order {$orderNumber} has been completed. We hope you enjoyed your purchase!",
                    'data' => [
                        'order_id' => $order['id'],
                        'order_number' => $orderNumber,
                        'status' => 'completed',
                        'total_amount' => $totalAmount,
                        'action_url' => base_url('route/orders/view/' . $order['id']),
                        'action_text' => 'View Receipt',
                        'priority' => 'normal'
                    ]
                ];

            case 'cancelled':
            case 'order_cancelled':
                $reason = $additionalData['reason'] ?? 'Order cancelled';
                return [
                    'message' => "Your order {$orderNumber} has been cancelled. Reason: {$reason}",
                    'data' => [
                        'order_id' => $order['id'],
                        'order_number' => $orderNumber,
                        'status' => 'cancelled',
                        'total_amount' => $totalAmount,
                        'cancellation_reason' => $reason,
                        'action_url' => base_url('route/orders/view/' . $order['id']),
                        'action_text' => 'View Details',
                        'priority' => 'high'
                    ]
                ];

            case 'processing':
            case 'order_processing':
                return [
                    'message' => "Your order {$orderNumber} is being processed. We'll notify you once it's ready for pickup.",
                    'data' => [
                        'order_id' => $order['id'],
                        'order_number' => $orderNumber,
                        'status' => 'processing',
                        'total_amount' => $totalAmount,
                        'action_url' => base_url('route/orders/view/' . $order['id']),
                        'action_text' => 'View Order',
                        'priority' => 'normal'
                    ]
                ];

            default:
                // Generic status update
                return [
                    'message' => "Your order {$orderNumber} status has been updated to: " . ucfirst(str_replace('_', ' ', $status)),
                    'data' => [
                        'order_id' => $order['id'],
                        'order_number' => $orderNumber,
                        'status' => $status,
                        'total_amount' => $totalAmount,
                        'action_url' => base_url('route/orders/view/' . $order['id']),
                        'action_text' => 'View Details',
                        'priority' => 'normal'
                    ]
                ];
        }
    }

    /**
     * Get Vehicle Pass Notification Data
     */
    protected function getVehiclePassNotificationData(string $status, array $application, array $additionalData = []): ?array
    {
        $applicationNumber = $application['application_number'] ?? '#' . $application['id'];
        $vehicleInfo = trim(($application['vehicle_make'] ?? '') . ' ' . ($application['vehicle_model'] ?? ''));
        $plateNumber = $application['plate_number'] ?? 'N/A';
        
        switch ($status) {
            case 'approved':
                $message = "Congratulations! Your vehicle pass application {$applicationNumber} has been approved!";
                if ($vehicleInfo) {
                    $message .= " You can now bring your {$vehicleInfo} ({$plateNumber}) to campus.";
                }
                return [
                    'message' => $message,
                    'data' => [
                        'application_id' => $application['id'],
                        'application_number' => $applicationNumber,
                        'status' => 'approved',
                        'vehicle_info' => $vehicleInfo,
                        'plate_number' => $plateNumber,
                        'valid_from' => $application['valid_from'] ?? null,
                        'valid_until' => $application['valid_until'] ?? null,
                        'action_url' => base_url('route/vehicle-pass/view/' . $application['id']),
                        'action_text' => 'View Vehicle Pass',
                        'priority' => 'high'
                    ]
                ];

            case 'rejected':
                $reason = $additionalData['remarks'] ?? 'Requirements not met';
                return [
                    'message' => "Your vehicle pass application {$applicationNumber} requires attention. Reason: {$reason}",
                    'data' => [
                        'application_id' => $application['id'],
                        'application_number' => $applicationNumber,
                        'status' => 'rejected',
                        'rejection_reason' => $reason,
                        'vehicle_info' => $vehicleInfo,
                        'plate_number' => $plateNumber,
                        'action_url' => base_url('route/vehicle-pass/view/' . $application['id']),
                        'action_text' => 'View Details',
                        'priority' => 'high'
                    ]
                ];

            case 'under_review':
                return [
                    'message' => "Your vehicle pass application {$applicationNumber} is now under review. We'll notify you once it's processed.",
                    'data' => [
                        'application_id' => $application['id'],
                        'application_number' => $applicationNumber,
                        'status' => 'under_review',
                        'vehicle_info' => $vehicleInfo,
                        'plate_number' => $plateNumber,
                        'action_url' => base_url('route/vehicle-pass/view/' . $application['id']),
                        'action_text' => 'Check Status',
                        'priority' => 'normal'
                    ]
                ];

            case 'pending':
                return [
                    'message' => "🗎 Your vehicle pass application {$applicationNumber} is pending review. We'll process it soon.",
                    'data' => [
                        'application_id' => $application['id'],
                        'application_number' => $applicationNumber,
                        'status' => 'pending',
                        'vehicle_info' => $vehicleInfo,
                        'plate_number' => $plateNumber,
                        'action_url' => base_url('route/vehicle-pass/view/' . $application['id']),
                        'action_text' => 'View Application',
                        'priority' => 'normal'
                    ]
                ];

            case 'expired':
                return [
                    'message' => "Your vehicle pass application {$applicationNumber} has expired. Please submit a new application if you still need a vehicle pass.",
                    'data' => [
                        'application_id' => $application['id'],
                        'application_number' => $applicationNumber,
                        'status' => 'expired',
                        'action_url' => base_url('route/vehicle-pass/apply'),
                        'action_text' => 'Apply Again',
                        'priority' => 'normal'
                    ]
                ];

            default:
                // Generic status update
                return [
                    'message' => "🗎 Your vehicle pass application {$applicationNumber} status has been updated to: " . ucfirst(str_replace('_', ' ', $status)),
                    'data' => [
                        'application_id' => $application['id'],
                        'application_number' => $applicationNumber,
                        'status' => $status,
                        'vehicle_info' => $vehicleInfo,
                        'plate_number' => $plateNumber,
                        'action_url' => base_url('route/vehicle-pass/view/' . $application['id']),
                        'action_text' => 'View Details',
                        'priority' => 'normal'
                    ]
                ];
        }
    }

    /**
     * Get unread notification count for a student
     */
    public function getUnreadCount(int $studentId): int
    {
        try {
            $count = $this->notificationModel
                ->where('user_id', $studentId)
                ->where('is_read', false)
                ->countAllResults();

            log_message('info', "[STUDENT-NOTIFICATION] Unread count for student {$studentId}: {$count}");
            return $count;
        } catch (\Exception $e) {
            log_message('error', "[STUDENT-NOTIFICATION] Error getting unread count: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Check for new notifications since last check
     */
    public function checkForNewNotifications(int $studentId, string $lastCheckTime = null): array
    {
        try {
            // If no last check time, use 5 minutes ago
            if (!$lastCheckTime) {
                $lastCheckTime = date('Y-m-d H:i:s', strtotime('-5 minutes'));
            }

            // Get notifications created since last check
            $newNotifications = $this->notificationModel
                ->where('user_id', $studentId)
                ->where('created_at >', $lastCheckTime)
                ->orderBy('created_at', 'DESC')
                ->findAll();

            // Decode JSON data for each notification
            foreach ($newNotifications as &$notification) {
                $notification['data'] = json_decode($notification['data'] ?? '{}', true);
            }

            log_message('info', "[STUDENT-NOTIFICATION] Found " . count($newNotifications) . " new notifications for student {$studentId}");

            return [
                'success' => true,
                'newNotifications' => $newNotifications,
                'count' => count($newNotifications),
                'unreadCount' => $this->getUnreadCount($studentId),
                'lastCheck' => date('Y-m-d H:i:s')
            ];

        } catch (\Exception $e) {
            log_message('error', "[STUDENT-NOTIFICATION] Error checking notifications: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'newNotifications' => [],
                'count' => 0,
                'unreadCount' => 0
            ];
        }
    }

    /**
     * Mark notification as read
     */
    public function markAsRead(int $notificationId, int $studentId): bool
    {
        try {
            $result = $this->notificationModel
                ->where('id', $notificationId)
                ->where('user_id', $studentId)
                ->set(['is_read' => true, 'read_at' => date('Y-m-d H:i:s')])
                ->update();

            log_message('info', "[STUDENT-NOTIFICATION] Marked notification {$notificationId} as read for student {$studentId}");
            return $result;
        } catch (\Exception $e) {
            log_message('error', "[STUDENT-NOTIFICATION] Error marking notification as read: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Mark all notifications as read for a student
     */
    public function markAllAsRead(int $studentId): bool
    {
        try {
            $result = $this->notificationModel
                ->where('user_id', $studentId)
                ->where('is_read', false)
                ->set(['is_read' => true, 'read_at' => date('Y-m-d H:i:s')])
                ->update();

            log_message('info', "[STUDENT-NOTIFICATION] Marked all notifications as read for student {$studentId}");
            return $result;
        } catch (\Exception $e) {
            log_message('error', "[STUDENT-NOTIFICATION] Error marking all notifications as read: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create a new notification for a student
     */
    public function createNotification(int $studentId, string $type, string $message, string $referenceType = null, int $referenceId = null, array $additionalData = []): bool
    {
        try {
            // Determine notification title based on type
            $title = $this->getNotificationTitle($type, $referenceType);
            
            // Prepare notification data
            $data = [
                'reference_type' => $referenceType,
                'reference_id' => $referenceId
            ];
            
            // Merge additional data
            if (!empty($additionalData)) {
                $data = array_merge($data, $additionalData);
            }
            
            // Prepare action URL and text from data if available
            $actionUrl = $additionalData['action_url'] ?? null;
            $actionText = $additionalData['action_text'] ?? null;
            
            // Insert notification using user_id (not student_id)
            $notificationId = $this->notificationModel->insert([
                'user_id' => $studentId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'data' => json_encode($data),
                'action_url' => $actionUrl,
                'action_text' => $actionText,
                'is_read' => false,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            if ($notificationId) {
                log_message('info', "[STUDENT-NOTIFICATION] Created notification {$notificationId} for student {$studentId}, type: {$type}");
                return true;
            }
            
            return false;
            
        } catch (\Exception $e) {
            log_message('error', "[STUDENT-NOTIFICATION] Error creating notification: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get notification title based on type and reference
     */
    protected function getNotificationTitle(string $type, string $referenceType = null): string
    {
        // Order notifications
        if ($type === 'order_update') {
            return '🛒 Order Update';
        }
        
        // Vehicle pass notifications
        if ($type === 'vehicle_pass_update') {
            if ($referenceType === 'sticker_assignment') {
                return '🏷️ Sticker Assigned';
            }
            return '🚗 Vehicle Pass Update';
        }
        
        // Default titles
        $titles = [
            'vehicle_pass_status' => '🚗 Vehicle Pass Update',
            'vehicle_pass_approved' => '🎉 Vehicle Pass Approved',
            'vehicle_pass_rejected' => '⚠️ Vehicle Pass Needs Attention', 
            'vehicle_pass_under_review' => '👀 Vehicle Pass Under Review',
            'pre_order_available' => '📦 Product Available',
            'pre_order' => '📦 Pre-order Update',
            'stock_alert' => '📦 Stock Alert',
            'system' => '📢 System Notification',
            'promotion' => '🎯 Special Offer',
            'payment_reminder' => '💳 Payment Reminder'
        ];
        
        return $titles[$type] ?? '📝 Notification';
    }

    /**
     * Get recent notifications for a student
     */
    public function getRecentNotifications(int $studentId, int $limit = 10): array
    {
        try {
            $notifications = $this->notificationModel
                ->where('user_id', $studentId)
                ->orderBy('created_at', 'DESC')
                ->limit($limit)
                ->findAll();

            // Decode JSON data for each notification
            foreach ($notifications as &$notification) {
                $notification['data'] = json_decode($notification['data'] ?? '{}', true);
            }

            return [
                'success' => true,
                'notifications' => $notifications,
                'count' => count($notifications)
            ];
        } catch (\Exception $e) {
            log_message('error', "[STUDENT-NOTIFICATION] Error getting recent notifications: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'notifications' => [],
                'count' => 0
            ];
        }
    }

    /**
     * Delete old notifications (older than 30 days)
     */
    public function cleanupOldNotifications(): int
    {
        try {
            $cutoffDate = date('Y-m-d H:i:s', strtotime('-30 days'));
            
            $deletedCount = $this->notificationModel
                ->where('created_at <', $cutoffDate)
                ->where('is_read', true)
                ->delete();

            log_message('info', "[STUDENT-NOTIFICATION] Cleaned up {$deletedCount} old notifications");
            return $deletedCount;
        } catch (\Exception $e) {
            log_message('error', "[STUDENT-NOTIFICATION] Error cleaning up old notifications: " . $e->getMessage());
            return 0;
        }
    }
}