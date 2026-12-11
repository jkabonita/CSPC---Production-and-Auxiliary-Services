<?php

// CACHE BUSTER: Updated 2025-10-07 02:08 - Force opcache reload - NO created_at in allowedFields

namespace App\Models;

use CodeIgniter\Model;

class NotificationModel extends Model
{
    protected $table = 'notifications';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'student_id',
        'admin_id',
        'related_id',
        'type',
        'title',
        'message',
        'data',
        'action_url',
        'action_text',
        'is_read',
        'read_at'  // created_at is auto-handled by useTimestamps, so removed from here
    ];
    
    protected $useTimestamps = false; // Database has DEFAULT current_timestamp(), don't use CodeIgniter timestamps
    protected $createdField = 'created_at';
    protected $updatedField = null; // No auto-update for notifications
    
    protected $validationRules = [
        'student_id' => 'permit_empty|integer',
        'admin_id' => 'permit_empty|integer',
        'related_id' => 'permit_empty|integer',
        'type' => 'required|max_length[100]', // Flexible - database is now VARCHAR(100)
        'title' => 'required|max_length[255]',
        'message' => 'required|max_length[1000]',
        'data' => 'permit_empty',
        'action_url' => 'permit_empty|max_length[500]',
        'action_text' => 'permit_empty|max_length[100]',
        'is_read' => 'permit_empty|in_list[0,1]'
    ];
    
    protected $validationMessages = [
        'student_id' => [
            'integer' => 'Student ID must be a valid integer'
        ],
        'admin_id' => [
            'integer' => 'Admin ID must be a valid integer'
        ],
        'type' => [
            'required' => 'Notification type is required',
            'in_list' => 'Invalid notification type'
        ],
        'title' => [
            'required' => 'Notification title is required',
            'max_length' => 'Title cannot exceed 255 characters'
        ],
        'message' => [
            'required' => 'Notification message is required',
            'max_length' => 'Message cannot exceed 1000 characters'
        ]
    ];

    /**
     * Create a notification with optional action button
     * FIXED: Now properly uses student_id/admin_id instead of non-existent user_id field
     */
    public function createNotification($userId, $type, $title, $message, $data = null, $actionUrl = null, $actionText = null, $isAdmin = false)
    {
        $notificationData = [
            'student_id' => $isAdmin ? null : $userId,
            'admin_id' => $isAdmin ? $userId : null,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => $data ? json_encode($data) : null,
            'action_url' => $actionUrl,
            'action_text' => $actionText,
            'is_read' => 0
        ];
        
        log_message('info', '[NOTIFICATION-MODEL] Attempting to insert: ' . json_encode($notificationData));
        
        $result = $this->insert($notificationData);
        
        if ($result) {
            log_message('info', '[NOTIFICATION-MODEL] ✅ Notification created successfully with ID: ' . $result);
            return [
                'success' => true,
                'notification_id' => $result,
                'message' => 'Notification created successfully'
            ];
        } else {
            $errors = $this->errors();
            log_message('error', '[NOTIFICATION-MODEL] ❌ Failed to create notification. Errors: ' . json_encode($errors));
            return [
                'success' => false,
                'message' => 'Failed to create notification',
                'errors' => $errors
            ];
        }
    }

    /**
     * Create vehicle pass notification
     */
    public function createVehiclePassNotification($userId, $status, $applicationNumber, $applicationId)
    {
        $statusMessages = [
            'under_review' => [
                'title' => 'Vehicle Pass Under Review',
                'message' => 'Your vehicle pass application #' . $applicationNumber . ' is now under review.',
                'action_text' => 'View Application'
            ],
            'approved' => [
                'title' => 'Vehicle Pass Approved!',
                'message' => 'Congratulations! Your vehicle pass application #' . $applicationNumber . ' has been approved.',
                'action_text' => 'View Details'
            ],
            'rejected' => [
                'title' => 'Vehicle Pass Rejected',
                'message' => 'Your vehicle pass application #' . $applicationNumber . ' has been rejected. Please check the remarks for more information.',
                'action_text' => 'View Reason'
            ],
            'ready' => [
                'title' => 'Vehicle Pass Ready for Pickup',
                'message' => 'Your vehicle pass #' . $applicationNumber . ' is ready for pickup at the GSU office.',
                'action_text' => 'Get Directions'
            ],
            'cancelled' => [
                'title' => 'Vehicle Pass Cancelled',
                'message' => 'Your vehicle pass application #' . $applicationNumber . ' has been cancelled.',
                'action_text' => 'View Details'
            ]
        ];

        if (!isset($statusMessages[$status])) {
            return ['success' => false, 'message' => 'Invalid status for notification'];
        }

        $messageData = $statusMessages[$status];
        $actionUrl = '/student/vehicle-pass/view/' . $applicationId; // Store relative path only

        return $this->createNotification(
            $userId,
            'vehicle_pass_update',
            $messageData['title'],
            $messageData['message'],
            [
                'application_number' => $applicationNumber,
                'application_id' => $applicationId,
                'status' => $status,
                'timestamp' => date('Y-m-d H:i:s')
            ],
            $actionUrl,
            $messageData['action_text']
        );
    }

    /**
     * Get user notifications with pagination and filtering
     */
    public function getUserNotifications($userId, $options = [])
    {
        $builder = $this->where(!empty($options['is_admin']) ? 'admin_id' : 'student_id', $userId);
        
        // Filter by read status
        if (isset($options['unread_only']) && $options['unread_only']) {
            $builder->where('is_read', 0);
        }
        
        // Filter by type
        if (isset($options['type']) && !empty($options['type'])) {
            $builder->where('type', $options['type']);
        }
        
        // Order by creation date (newest first)
        $builder->orderBy('created_at', 'DESC');
        
        // Pagination
        $limit = $options['limit'] ?? 20;
        $offset = $options['offset'] ?? 0;
        $builder->limit($limit, $offset);
        
        $notifications = $builder->get()->getResultArray();
        
        // Decode JSON data for each notification
        foreach ($notifications as &$notification) {
            if ($notification['data']) {
                $notification['data'] = json_decode($notification['data'], true);
            }
        }
        
        return $notifications;
    }

    /**
     * Get unread notification count
     */
    public function getUnreadCount($userId, bool $isAdmin = false)
    {
        return $this->where([
            ($isAdmin ? 'admin_id' : 'student_id') => $userId,
            'is_read' => 0
        ])->countAllResults();
    }

    /**
     * Mark notification as read
     */
    public function markAsRead($notificationId, $userId = null, bool $isAdmin = false)
    {
        $builder = $this->where('id', $notificationId);
        
        if ($userId) {
            $builder->where($isAdmin ? 'admin_id' : 'student_id', $userId);
        }
        
        return $builder->update(null, ['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')]);
    }

    /**
     * Mark all notifications as read for a user
     */
    public function markAllAsRead($userId, bool $isAdmin = false)
    {
        return $this->where($isAdmin ? 'admin_id' : 'student_id', $userId)
                   ->where('is_read', 0)
                   ->update(null, ['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')]);
    }

    /**
     * Get notification stats for user
     */
    public function getNotificationStats($userId, bool $isAdmin = false)
    {
        $stats = [
            'total' => $this->where($isAdmin ? 'admin_id' : 'student_id', $userId)->countAllResults(),
            'unread' => $this->getUnreadCount($userId, $isAdmin),
            'by_type' => []
        ];
        
        // Get count by type
        $types = ['vehicle_pass_update', 'stock_alert', 'order_update', 'system', 'promotion', 'pre_order'];
        foreach ($types as $type) {
            $stats['by_type'][$type] = $this->where([
                ($isAdmin ? 'admin_id' : 'student_id') => $userId,
                'type' => $type
            ])->countAllResults();
        }
        
        return $stats;
    }

    /**
     * Get recent notifications for real-time polling
     */
    public function getRecentNotifications($userId, $since = null, $limit = 10, bool $isAdmin = false)
    {
        $builder = $this->where($isAdmin ? 'admin_id' : 'student_id', $userId);
        
        if ($since) {
            $builder->where('created_at >', $since);
        }
        
        $notifications = $builder->orderBy('created_at', 'DESC')
                                ->limit($limit)
                                ->get()
                                ->getResultArray();
        
        // Decode JSON data
        foreach ($notifications as &$notification) {
            if ($notification['data']) {
                $notification['data'] = json_decode($notification['data'], true);
            }
        }
        
        return $notifications;
    }

    /**
     * Clean up old read notifications (keep for 30 days)
     */
    public function cleanupOldNotifications()
    {
        $cutoffDate = date('Y-m-d H:i:s', strtotime('-30 days'));
        
        return $this->where('is_read', 1)
                   ->where('created_at <', $cutoffDate)
                   ->delete();
    }

    /**
     * Create enhanced order status notifications
     */
    public function createOrderStatusNotification($userId, $orderId, $status, $orderDetails = [])
    {
        $statusMessages = [
            'placed' => [
                'title' => 'Order Placed Successfully',
                'message' => 'Your order #' . $orderId . ' has been placed successfully.',
                'action_text' => 'View Order'
            ],
            'confirmed' => [
                'title' => 'Order Confirmed',
                'message' => 'Your order #' . $orderId . ' has been confirmed by the admin and is being prepared.',
                'action_text' => 'Track Order'
            ],
            'prepared' => [
                'title' => 'Order Prepared',
                'message' => 'Your order #' . $orderId . ' has been prepared and is getting ready for pickup.',
                'action_text' => 'View Details'
            ],
            'ready' => [
                'title' => 'Order Ready for Pickup',
                'message' => 'Your order #' . $orderId . ' is ready for pickup! Please visit the pickup location.',
                'action_text' => 'View Order'
            ],
            'completed' => [
                'title' => 'Order Completed',
                'message' => 'Your order #' . $orderId . ' has been successfully completed. Thank you!',
                'action_text' => 'View Order'
            ],
            'cancelled' => [
                'title' => 'Order Cancelled',
                'message' => 'Your order #' . $orderId . ' has been cancelled.',
                'action_text' => 'View Details'
            ]
        ];

        if (!isset($statusMessages[$status])) {
            return ['success' => false, 'message' => 'Invalid order status for notification'];
        }

        $messageData = $statusMessages[$status];
        $actionUrl = '/student/orders/view/' . $orderId; // Store relative path only
        $notificationType = in_array($status, ['confirmed', 'prepared', 'ready']) ? 'order_' . $status : 'order_update';

        return $this->createNotification(
            $userId,
            $notificationType,
            $messageData['title'],
            $messageData['message'],
            [
                'order_id' => $orderId,
                'status' => $status,
                'order_details' => $orderDetails,
                'timestamp' => date('Y-m-d H:i:s')
            ],
            $actionUrl,
            $messageData['action_text']
        );
    }

    /**
     * Create product restock notifications
     */
    public function createProductRestockNotification($userId, $productId, $productName, $previousStock, $newStock)
    {
        $title = 'Product Back in Stock!';
        $message = $productName . ' is now back in stock with ' . $newStock . ' items available.';
        $actionUrl = '/student/products/' . $productId; // Store relative path only

        return $this->createNotification(
            $userId,
            'product_restock',
            $title,
            $message,
            [
                'product_id' => $productId,
                'product_name' => $productName,
                'previous_stock' => $previousStock,
                'new_stock' => $newStock,
                'timestamp' => date('Y-m-d H:i:s')
            ],
            $actionUrl,
            'View Product'
        );
    }

    /**
     * Create pre-order availability notification
     */
    public function createPreOrderAvailableNotification($userId, $productId, $productName, $stock)
    {
        $title = 'Pre-order Item Available!';
        $message = 'Great news! ' . $productName . ' that you pre-ordered is now available with ' . $stock . ' items in stock.';
        $actionUrl = '/student/products/' . $productId; // Store relative path only

        return $this->createNotification(
            $userId,
            'pre_order',
            $title,
            $message,
            [
                'product_id' => $productId,
                'product_name' => $productName,
                'stock' => $stock,
                'timestamp' => date('Y-m-d H:i:s')
            ],
            $actionUrl,
            'Add to Cart'
        );
    }

    /**
     * Create enhanced vehicle pass notification with remarks
     */
    public function createEnhancedVehiclePassNotification($userId, $status, $applicationNumber, $applicationId, $remarks = null)
    {
        $statusMessages = [
            'under_review' => [
                'title' => 'Vehicle Pass Under Review',
                'message' => 'Your vehicle pass application #' . $applicationNumber . ' is now under review by the GSU office.',
                'action_text' => 'View Status'
            ],
            'approved' => [
                'title' => 'Vehicle Pass Approved! 🎉',
                'message' => 'Congratulations! Your vehicle pass application #' . $applicationNumber . ' has been approved.' . ($remarks ? ' Remarks: ' . $remarks : ''),
                'action_text' => 'View Pass'
            ],
            'rejected' => [
                'title' => 'Vehicle Pass Rejected',
                'message' => 'Your vehicle pass application #' . $applicationNumber . ' has been rejected.' . ($remarks ? ' Reason: ' . $remarks : ' Please check the application details.'),
                'action_text' => 'View Details'
            ],
            'ready' => [
                'title' => 'Vehicle Pass Ready for Pickup 📋',
                'message' => 'Your vehicle pass #' . $applicationNumber . ' is ready for pickup at the GSU office.' . ($remarks ? ' Note: ' . $remarks : ''),
                'action_text' => 'Get Directions'
            ],
            'with_remarks' => [
                'title' => 'Vehicle Pass Application Updated',
                'message' => 'There are new remarks on your vehicle pass application #' . $applicationNumber . ': ' . ($remarks ?: 'Please check your application.'),
                'action_text' => 'View Remarks'
            ]
        ];

        if (!isset($statusMessages[$status])) {
            return ['success' => false, 'message' => 'Invalid vehicle pass status for notification'];
        }

        $messageData = $statusMessages[$status];
        $actionUrl = '/student/vehicle-pass/view/' . $applicationId; // Store relative path only

        return $this->createNotification(
            $userId,
            'vehicle_pass_update',
            $messageData['title'],
            $messageData['message'],
            [
                'application_number' => $applicationNumber,
                'application_id' => $applicationId,
                'status' => $status,
                'remarks' => $remarks,
                'timestamp' => date('Y-m-d H:i:s')
            ],
            $actionUrl,
            $messageData['action_text']
        );
    }
}
