<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\NotificationModel;

/**
 * API Notification Controller for Universal Modal System
 * Provides endpoints for the universal modal notification system
 */
class NotificationController extends BaseController
{
    private $notificationModel;

    public function __construct()
    {
        $this->notificationModel = new NotificationModel();
    }

    /**
     * Get user authentication info and database field name
     */
    private function getUserInfo()
    {
        if (session()->has('student_id')) {
            return [
                'user_id' => session()->get('student_id'),
                'user_type' => 'student',
                'field_name' => 'user_id'  // notifications table uses user_id, not student_id
            ];
        } elseif (session()->has('admin_id')) {
            return [
                'user_id' => session()->get('admin_id'),
                'user_type' => 'admin', 
                'field_name' => 'user_id'
            ];
        } elseif (session()->has('cashier_id')) {
            return [
                'user_id' => session()->get('cashier_id'),
                'user_type' => 'cashier',
                'field_name' => 'user_id'
            ];
        } elseif (session()->has('gsu_id')) {
            return [
                'user_id' => session()->get('gsu_id'),
                'user_type' => 'gsu',
                'field_name' => 'user_id'
            ];
        }
        
        return null;
    }

    /**
     * Get notifications for the universal modal system
     */
    public function index()
    {
        $userInfo = $this->getUserInfo();
        
        if (!$userInfo) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Not authenticated',
                'notifications' => []
            ]);
        }

        try {
            $limit = (int) ($this->request->getGet('limit') ?? 20);
            
            // For now, only support student notifications
            // Other user types can be added later
            if ($userInfo['user_type'] === 'student') {
                $notifications = $this->notificationModel
                    ->where($userInfo['field_name'], $userInfo['user_id'])
                    ->orderBy('created_at', 'DESC')
                    ->limit($limit)
                    ->findAll();

                // Count unread notifications
                $unreadCount = $this->notificationModel
                    ->where($userInfo['field_name'], $userInfo['user_id'])
                    ->where('is_read', 0)
                    ->countAllResults();

                // Format notifications for the modal
                $formattedNotifications = [];
                foreach ($notifications as $notification) {
                    $data = null;
                    if (!empty($notification['data'])) {
                        $data = is_string($notification['data']) 
                            ? json_decode($notification['data'], true) 
                            : $notification['data'];
                    }

                    $formattedNotifications[] = [
                        'id' => $notification['id'],
                        'type' => $notification['type'],
                        'title' => $notification['title'],
                        'message' => $notification['message'],
                        'created_at' => $notification['created_at'],
                        'time_ago' => $this->formatTimeAgo($notification['created_at']),
                        'is_read' => ($notification['is_read'] == 1),
                        'action_url' => $data['action_url'] ?? null,
                        'action_text' => $this->getActionText($notification['type']),
                        'data' => $data
                    ];
                }

                return $this->response->setJSON([
                    'success' => true,
                    'notifications' => $formattedNotifications,
                    'total_unread' => $unreadCount,
                    'user_type' => $userInfo['user_type'],
                    'user_id' => $userInfo['user_id']
                ]);
            } else {
                // For other user types, return empty for now
                return $this->response->setJSON([
                    'success' => true,
                    'notifications' => [],
                    'total_unread' => 0,
                    'message' => 'Notifications not yet implemented for ' . $userInfo['user_type'],
                    'user_type' => $userInfo['user_type'],
                    'user_id' => $userInfo['user_id']
                ]);
            }

        } catch (\Exception $e) {
            log_message('error', 'API Notification error: ' . $e->getMessage());
            log_message('error', 'API Notification error trace: ' . $e->getTraceAsString());
            log_message('error', 'API Notification user info: ' . json_encode($userInfo));
            
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Internal server error',
                'notifications' => [],
                'debug' => [
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'user_info' => $userInfo
                ]
            ]);
        }
    }

    /**
     * Get unread notification count
     */
    public function unreadCount()
    {
        $userInfo = $this->getUserInfo();
        
        if (!$userInfo) {
            return $this->response->setJSON([
                'success' => false,
                'count' => 0,
                'message' => 'Not authenticated'
            ]);
        }

        try {
            $count = 0;
            
            // For now, only support student notifications
            if ($userInfo['user_type'] === 'student') {
                $count = $this->notificationModel
                    ->where($userInfo['field_name'], $userInfo['user_id'])
                    ->where('is_read', 0)
                    ->countAllResults();
            }

            return $this->response->setJSON([
                'success' => true,
                'count' => $count,
                'user_type' => $userInfo['user_type']
            ]);

        } catch (\Exception $e) {
            log_message('error', 'API Notification count error: ' . $e->getMessage());
            
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'count' => 0,
                'message' => 'Internal server error'
            ]);
        }
    }

    /**
     * Mark notification as read
     */
    public function markAsRead($notificationId = null)
    {
        if (!$notificationId) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'message' => 'Notification ID is required'
            ]);
        }

        $userInfo = $this->getUserInfo();
        
        if (!$userInfo) {
            return $this->response->setStatusCode(401)->setJSON([
                'success' => false,
                'message' => 'Not authenticated'
            ]);
        }

        try {
            // For now, only support student notifications
            if ($userInfo['user_type'] === 'student') {
                // Find the notification and ensure it belongs to this user
                $notification = $this->notificationModel
                    ->where('id', $notificationId)
                    ->where($userInfo['field_name'], $userInfo['user_id'])
                    ->first();

                if (!$notification) {
                    return $this->response->setStatusCode(404)->setJSON([
                        'success' => false,
                        'message' => 'Notification not found'
                    ]);
                }

                // Mark as read
                $this->notificationModel->update($notificationId, [
                    'is_read' => 1,
                    'read_at' => date('Y-m-d H:i:s')
                ]);

                // Get updated unread count
                $unreadCount = $this->notificationModel
                    ->where($userInfo['field_name'], $userInfo['user_id'])
                    ->where('is_read', 0)
                    ->countAllResults();

                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Notification marked as read',
                    'unread_count' => $unreadCount
                ]);
            } else {
                return $this->response->setStatusCode(403)->setJSON([
                    'success' => false,
                    'message' => 'Operation not supported for ' . $userInfo['user_type']
                ]);
            }

        } catch (\Exception $e) {
            log_message('error', 'API Mark as read error: ' . $e->getMessage());
            
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Internal server error'
            ]);
        }
    }

    /**
     * Mark all notifications as read
     */
    public function markAllAsRead()
    {
        $userInfo = $this->getUserInfo();
        
        if (!$userInfo) {
            return $this->response->setStatusCode(401)->setJSON([
                'success' => false,
                'message' => 'Not authenticated'
            ]);
        }

        try {
            // For now, only support student notifications
            if ($userInfo['user_type'] === 'student') {
                // Use direct database update to mark all unread notifications as read
                $db = \Config\Database::connect();
                $builder = $db->table('notifications');
                
                $affectedRows = $builder
                    ->where('user_id', $userInfo['user_id'])
                    ->where('is_read', 0)
                    ->update([
                        'is_read' => 1,
                        'read_at' => date('Y-m-d H:i:s')
                    ]);

                log_message('debug', 'Mark all as read - User: ' . $userInfo['user_id'] . ', Affected rows: ' . $affectedRows);

                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'All notifications marked as read',
                    'unread_count' => 0,
                    'affected_rows' => $affectedRows
                ]);
            } else {
                return $this->response->setStatusCode(403)->setJSON([
                    'success' => false,
                    'message' => 'Operation not supported for ' . $userInfo['user_type']
                ]);
            }

        } catch (\Exception $e) {
            log_message('error', 'API Mark all as read error: ' . $e->getMessage());
            log_message('error', 'API Mark all as read trace: ' . $e->getTraceAsString());
            log_message('error', 'API Mark all as read user info: ' . json_encode($userInfo));
            
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Internal server error',
                'debug' => [
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'user_info' => $userInfo
                ]
            ]);
        }
    }

    /**
     * Check for recent notifications (for sound alerts)
     */
    public function recent()
    {
        $since = $this->request->getGet('since');
        $userInfo = $this->getUserInfo();
        
        if (!$userInfo) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Not authenticated',
                'has_new' => false,
                'notifications' => []
            ]);
        }

        try {
            $notifications = [];
            $hasNew = false;

            // For now, only support student notifications
            if ($userInfo['user_type'] === 'student') {
                $query = $this->notificationModel->where($userInfo['field_name'], $userInfo['user_id']);
                
                if ($since) {
                    $query->where('created_at >', date('Y-m-d H:i:s', strtotime($since)));
                }
                
                $notifications = $query->orderBy('created_at', 'DESC')->findAll();
                $hasNew = count($notifications) > 0;

                // Get unread count
                $unreadCount = $this->notificationModel
                    ->where($userInfo['field_name'], $userInfo['user_id'])
                    ->where('is_read', 0)
                    ->countAllResults();

                return $this->response->setJSON([
                    'success' => true,
                    'has_new' => $hasNew,
                    'notifications' => $notifications,
                    'unread_count' => $unreadCount,
                    'timestamp' => date('c')
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => true,
                    'has_new' => false,
                    'notifications' => [],
                    'unread_count' => 0,
                    'message' => 'Recent notifications not yet implemented for ' . $userInfo['user_type'],
                    'timestamp' => date('c')
                ]);
            }

        } catch (\Exception $e) {
            log_message('error', 'API Recent notifications error: ' . $e->getMessage());
            
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'has_new' => false,
                'notifications' => [],
                'message' => 'Internal server error'
            ]);
        }
    }

    /**
     * Format time ago helper
     */
    private function formatTimeAgo($datetime)
    {
        $time = strtotime($datetime);
        $now = time();
        $diff = $now - $time;

        if ($diff < 60) {
            return 'Just now';
        } elseif ($diff < 3600) {
            $minutes = floor($diff / 60);
            return $minutes . 'm ago';
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return $hours . 'h ago';
        } elseif ($diff < 2592000) {
            $days = floor($diff / 86400);
            return $days . 'd ago';
        } else {
            return date('M j, Y', $time);
        }
    }

    /**
     * Get action text based on notification type
     */
    private function getActionText($type)
    {
        $actionTexts = [
            'vehicle_pass_submitted' => 'View Application',
            'vehicle_pass_under_review' => 'View Application',
            'vehicle_pass_approved' => 'View Details',
            'vehicle_pass_rejected' => 'View Details',
            'vehicle_pass_ready' => 'View Pickup Info',
            'vehicle_pass_sticker_assigned' => 'View Sticker',
            'order_confirmed' => 'View Order',
            'order_prepared' => 'View Order',
            'order_ready' => 'View Pickup Info',
            'order_completed' => 'View Receipt',
            'order_cancelled' => 'View Details',
            'product_restock' => 'View Product',
            'pre_order_available' => 'View Product'
        ];

        return $actionTexts[$type] ?? 'View Details';
    }
}