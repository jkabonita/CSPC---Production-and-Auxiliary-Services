<?php

namespace App\Controllers\Api;

use CodeIgniter\RESTful\ResourceController;
use App\Models\NotificationModel;
use App\Models\StudentModel;
use App\Models\AdminModel;

/**
 * Universal Notification Controller
 * Handles notifications for all user types: Student, Admin, GSU Admin, Cashier
 */
class UniversalNotificationController extends ResourceController
{
    protected $notificationModel;
    protected $studentModel;
    protected $adminModel;
    protected $session;
    protected $currentUser;
    protected $format = 'json';

    public function __construct()
    {
        $this->notificationModel = new NotificationModel();
        $this->studentModel = new StudentModel();
        $this->adminModel = new AdminModel();
        $this->session = session();
        
        // Detect current user and user type
        $this->detectCurrentUser();
        
        log_message('info', '[UNIVERSAL-NOTIFICATIONS] Controller initialized for user type: ' . ($this->currentUser['type'] ?? 'unknown'));
    }

    /**
     * Detect current user and type from session using email domain logic
     */
    private function detectCurrentUser()
    {
        $this->currentUser = [
            'type' => 'guest',
            'id' => null,
            'authenticated' => false,
            'table_prefix' => null,
            'user_data' => null,
            'email' => null,
            'classification' => 'non_cspcean'
        ];

        // Log raw session data for debugging
        log_message('info', '[UNIVERSAL-NOTIFICATIONS] Raw session data: ' . json_encode([
            'student_logged_in' => $this->session->get('student_logged_in'),
            'student_id' => $this->session->get('student_id'),
            'student_email' => $this->session->get('student_email'),
            'admin_logged_in' => $this->session->get('admin_logged_in'),
            'admin_id' => $this->session->get('admin_id'),
            'session_id' => session_id()
        ]));

        // Check Student session
        if ($this->session->get('student_logged_in')) {
            $email = $this->session->get('student_email');
            $classification = $this->getEmailClassification($email);
            
            $this->currentUser = [
                'type' => 'student',
                'id' => $this->session->get('student_id'),
                'authenticated' => true,
                'table_prefix' => 'student',
                'user_data' => [
                    'name' => $this->session->get('student_name'),
                    'email' => $email
                ],
                'email' => $email,
                'classification' => $classification
            ];
        }
        // Check Admin session
        elseif ($this->session->get('admin_logged_in')) {
            $email = $this->session->get('admin_email');
            $classification = $this->getEmailClassification($email);
            
            $this->currentUser = [
                'type' => 'admin',
                'id' => $this->session->get('admin_id'),
                'authenticated' => true,
                'table_prefix' => 'admin',
                'user_data' => [
                    'name' => $this->session->get('admin_name'),
                    'email' => $email
                ],
                'email' => $email,
                'classification' => $classification
            ];
        }
        // Check Cashier session
        elseif ($this->session->get('cashier_logged_in')) {
            $email = $this->session->get('cashier_email');
            $classification = $this->getEmailClassification($email);
            
            $this->currentUser = [
                'type' => 'cashier',
                'id' => $this->session->get('cashier_id'),
                'authenticated' => true,
                'table_prefix' => 'admin',
                'user_data' => [
                    'name' => $this->session->get('cashier_name'),
                    'email' => $email
                ],
                'email' => $email,
                'classification' => $classification
            ];
        }
        // Check GSU Admin session
        elseif ($this->session->get('gsu_admin_logged_in')) {
            $email = $this->session->get('gsu_admin_email');
            $classification = $this->getEmailClassification($email);
            
            $this->currentUser = [
                'type' => 'gsu_admin',
                'id' => $this->session->get('gsu_admin_id'),
                'authenticated' => true,
                'table_prefix' => 'admin',
                'user_data' => [
                    'name' => $this->session->get('gsu_admin_name'),
                    'email' => $email
                ],
                'email' => $email,
                'classification' => $classification
            ];
        }

        log_message('info', '[UNIVERSAL-NOTIFICATIONS] Detected user: ' . json_encode($this->currentUser));
    }

    /**
     * Classify user based on email domain
     */
    private function getEmailClassification(?string $email): string
    {
        if (!$email) {
            return 'non_cspcean';
        }

        $domain = strtolower(substr(strrchr($email, "@"), 1));
        
        switch ($domain) {
            case 'my.cspc.edu.ph':
                return 'student';
            case 'cspc.edu.ph':
                return 'employee';
            default:
                return 'non_cspcean';
        }
    }

    /**
     * Get notifications for current user
     */
    public function index()
    {
        // Check authentication
        if (!$this->currentUser['authenticated']) {
            return $this->fail('Authentication required', 401);
        }

        try {
            $limit = max(1, min(100, (int) ($this->request->getGet('limit') ?? 20)));
            $offset = max(0, (int) ($this->request->getGet('offset') ?? 0));
            $unreadOnly = $this->request->getGet('unread_only') === 'true';

            log_message('info', '[UNIVERSAL-NOTIFICATIONS] Getting notifications for user: ' . json_encode([
                'user_type' => $this->currentUser['type'],
                'user_id' => $this->currentUser['id'],
                'limit' => $limit,
                'offset' => $offset,
                'unread_only' => $unreadOnly
            ]));

            // Get notifications for current user
            $notifications = $this->getNotificationsForUser(
                $this->currentUser['type'],
                $this->currentUser['id'],
                $limit,
                $offset,
                $unreadOnly
            );

            log_message('info', '[UNIVERSAL-NOTIFICATIONS] Found ' . count($notifications) . ' notifications');
            log_message('info', '[UNIVERSAL-NOTIFICATIONS] Notification IDs: ' . json_encode(array_column($notifications, 'id')));

            // Get unread count
            $unreadCount = $this->getUnreadCountForUser(
                $this->currentUser['type'],
                $this->currentUser['id']
            );

            log_message('info', '[UNIVERSAL-NOTIFICATIONS] Unread count: ' . $unreadCount);

            // Process notifications for response
            $processedNotifications = array_map(function($notification) {
                return $this->processNotificationForResponse($notification);
            }, $notifications);

            log_message('info', '[UNIVERSAL-NOTIFICATIONS] Retrieved ' . count($notifications) . ' notifications for user type: ' . $this->currentUser['type']);

            return $this->respond([
                'success' => true,
                'notifications' => $processedNotifications,
                'total_unread' => $unreadCount,
                'user_type' => $this->currentUser['type'],
                'timestamp' => date('c'),
                'message' => 'Notifications retrieved successfully'
            ]);

        } catch (\Exception $e) {
            log_message('error', '[UNIVERSAL-NOTIFICATIONS] Error retrieving notifications: ' . $e->getMessage());
            return $this->fail('Failed to retrieve notifications: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get unread notifications count
     */
    public function unreadCount()
    {
        // Check authentication
        if (!$this->currentUser['authenticated']) {
            return $this->fail('Authentication required', 401);
        }

        try {
            $count = $this->getUnreadCountForUser(
                $this->currentUser['type'],
                $this->currentUser['id']
            );

            return $this->respond([
                'success' => true,
                'count' => $count,
                'unread_count' => $count, // Both formats for compatibility
                'user_type' => $this->currentUser['type'],
                'timestamp' => date('c')
            ]);

        } catch (\Exception $e) {
            log_message('error', '[UNIVERSAL-NOTIFICATIONS] Error getting unread count: ' . $e->getMessage());
            return $this->fail('Failed to get unread count: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Check for new notifications since timestamp
     */
    public function checkRecent()
    {
        // Add detailed logging to debug the issue
        log_message('info', '[UNIVERSAL-NOTIFICATIONS] checkRecent() called');
        log_message('info', '[UNIVERSAL-NOTIFICATIONS] Current user authenticated: ' . ($this->currentUser['authenticated'] ? 'true' : 'false'));
        
        // Check authentication
        if (!$this->currentUser['authenticated']) {
            log_message('error', '[UNIVERSAL-NOTIFICATIONS] Authentication failed in checkRecent');
            return $this->fail('Authentication required', 401);
        }

        try {
            $sinceTimestamp = $this->request->getGet('since');
            log_message('info', '[UNIVERSAL-NOTIFICATIONS] Since timestamp: ' . ($sinceTimestamp ?? 'null'));
            
            // Test database connection first
            $testQuery = $this->notificationModel->db->query('SELECT 1 as test');
            $testResult = $testQuery->getRow();
            log_message('info', '[UNIVERSAL-NOTIFICATIONS] Database test: ' . ($testResult ? 'PASSED' : 'FAILED'));
            
            // Get recent notifications
            $notifications = $this->getRecentNotificationsForUser(
                $this->currentUser['type'],
                $this->currentUser['id'],
                $sinceTimestamp
            );

            // Get current unread count
            $unreadCount = $this->getUnreadCountForUser(
                $this->currentUser['type'],
                $this->currentUser['id']
            );

            $hasNew = count($notifications) > 0;
            
            log_message('info', '[UNIVERSAL-NOTIFICATIONS] Found ' . count($notifications) . ' notifications, unread count: ' . $unreadCount);

            return $this->respond([
                'success' => true,
                'has_new' => $hasNew,
                'has_new_notifications' => $hasNew, // Both formats for compatibility
                'notifications' => array_map([$this, 'processNotificationForResponse'], $notifications),
                'new_notifications' => array_map([$this, 'processNotificationForResponse'], $notifications),
                'unread_count' => $unreadCount,
                'user_type' => $this->currentUser['type'],
                'timestamp' => date('c')
            ]);

        } catch (\Exception $e) {
            log_message('error', '[UNIVERSAL-NOTIFICATIONS] Error in checkRecent: ' . $e->getMessage());
            log_message('error', '[UNIVERSAL-NOTIFICATIONS] Stack trace: ' . $e->getTraceAsString());
            return $this->fail('Failed to check recent notifications: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Mark notification as read
     */
    public function markAsRead($notificationId = null)
    {
        // Check authentication
        if (!$this->currentUser['authenticated']) {
            return $this->fail('Authentication required', 401);
        }

        if (!$notificationId) {
            $input = str_contains($this->request->getHeaderLine('Content-Type'), 'application/json')
                ? ($this->request->getJSON(true) ?? []) : $this->request->getPost();
            $notificationId = $input['notification_id'] ?? null;
        }
        if (!$notificationId) {
            return $this->fail('Notification ID is required', 400);
        }

        try {
            // Verify notification belongs to current user
            $notification = $this->notificationModel->find($notificationId);
            
            if (!$notification) {
                return $this->fail('Notification not found', 404);
            }

            // Check if notification belongs to current user
            if (!$this->verifyNotificationOwnership($notification)) {
                return $this->fail('Access denied', 403);
            }

            // Mark as read
            $updated = $this->notificationModel->update($notificationId, [
                'is_read' => 1,
                'read_at' => date('Y-m-d H:i:s')
            ]);

            if ($updated) {
                // Get updated unread count
                $unreadCount = $this->getUnreadCountForUser(
                    $this->currentUser['type'],
                    $this->currentUser['id']
                );

                log_message('info', '[UNIVERSAL-NOTIFICATIONS] Marked notification ' . $notificationId . ' as read for user type: ' . $this->currentUser['type']);

                return $this->respond([
                    'success' => true,
                    'message' => 'Notification marked as read',
                    'unread_count' => $unreadCount,
                    'notification_id' => $notificationId
                ]);
            } else {
                return $this->fail('Failed to mark notification as read', 500);
            }

        } catch (\Exception $e) {
            log_message('error', '[UNIVERSAL-NOTIFICATIONS] Error marking notification as read: ' . $e->getMessage());
            return $this->fail('Failed to mark notification as read: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Mark all notifications as read
     */
    public function markAllAsRead()
    {
        // Check authentication
        if (!$this->currentUser['authenticated']) {
            return $this->fail('Authentication required', 401);
        }

        try {
            // Build where clause based on user type
            $whereClause = $this->buildUserWhereClause($this->currentUser['type'], $this->currentUser['id']);
            
            // Mark all unread notifications as read
            $updated = $this->notificationModel
                ->where($whereClause)
                ->where('is_read', 0)
                ->set([
                    'is_read' => 1,
                    'read_at' => date('Y-m-d H:i:s')
                ])
                ->update();

            log_message('info', '[UNIVERSAL-NOTIFICATIONS] Marked all notifications as read for user type: ' . $this->currentUser['type']);

            return $this->respond([
                'success' => true,
                'message' => 'All notifications marked as read',
                'unread_count' => 0,
                'user_type' => $this->currentUser['type']
            ]);

        } catch (\Exception $e) {
            log_message('error', '[UNIVERSAL-NOTIFICATIONS] Error marking all notifications as read: ' . $e->getMessage());
            return $this->fail('Failed to mark all notifications as read: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get notifications for specific user type and ID
     */
    private function getNotificationsForUser(string $userType, int $userId, int $limit, int $offset, bool $unreadOnly = false)
    {
        $builder = $this->notificationModel
            ->orderBy('created_at', 'DESC')
            ->limit($limit, $offset);

        // Build where clause based on user type
        $whereClause = $this->buildUserWhereClause($userType, $userId);
        $builder->where($whereClause);

        if ($unreadOnly) {
            $builder->where('is_read', 0);
        }

        return $builder->findAll();
    }

    /**
     * Get unread count for specific user type and ID
     */
    private function getUnreadCountForUser(string $userType, int $userId): int
    {
        $whereClause = $this->buildUserWhereClause($userType, $userId);
        
        return $this->notificationModel
            ->where($whereClause)
            ->where('is_read', 0)
            ->countAllResults();
    }

    /**
     * Get recent notifications for user since timestamp
     */
    private function getRecentNotificationsForUser(string $userType, int $userId, ?string $sinceTimestamp)
    {
        $builder = $this->notificationModel->orderBy('created_at', 'DESC');

        // Build where clause based on user type
        $whereClause = $this->buildUserWhereClause($userType, $userId);
        $builder->where($whereClause);

        if ($sinceTimestamp) {
            $builder->where('created_at >', date('Y-m-d H:i:s', strtotime($sinceTimestamp)));
        }

        return $builder->findAll();
    }

    /**
     * Build where clause based on user type
     * The notifications table has separate student_id and admin_id columns
     */
    private function buildUserWhereClause(string $userType, int $userId): array
    {
        switch ($userType) {
            case 'student':
                return ['student_id' => $userId];
            
            case 'admin':
            case 'cashier':
            case 'gsu_admin':
                return ['admin_id' => $userId];
            
            default:
                return ['student_id' => $userId]; // Fallback to student_id
        }
    }

    /**
     * Verify notification ownership
     */
    private function verifyNotificationOwnership(array $notification): bool
    {
        $expectedWhere = $this->buildUserWhereClause($this->currentUser['type'], $this->currentUser['id']);
        
        // Check if the notification matches the expected user type and ID
        foreach ($expectedWhere as $column => $value) {
            if (isset($notification[$column]) && $notification[$column] == $value) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Process notification for API response
     */
    private function processNotificationForResponse(array $notification): array
    {
        // Calculate time ago
        $timeAgo = $this->calculateTimeAgo($notification['created_at']);
        
        // Parse data field (check both 'data' and 'additional_data' for compatibility)
        $additionalData = null;
        if (!empty($notification['data'])) {
            $additionalData = json_decode($notification['data'], true);
        } elseif (!empty($notification['additional_data'])) {
            $additionalData = json_decode($notification['additional_data'], true);
        }

        return [
            'id' => $notification['id'],
            'type' => $notification['type'],
            'title' => $notification['title'],
            'message' => $notification['message'],
            'is_read' => (bool)$notification['is_read'],
            'created_at' => $notification['created_at'],
            'read_at' => $notification['read_at'],
            'time_ago' => $timeAgo,
            'action_url' => $notification['action_url'] ?? $additionalData['action_url'] ?? null,
            'action_text' => $notification['action_text'] ?? $additionalData['action_text'] ?? 'View Details',
            'data' => $additionalData,
            'priority' => $additionalData['priority'] ?? 'normal'
        ];
    }

    /**
     * Calculate human-readable time ago
     */
    private function calculateTimeAgo(string $datetime): string
    {
        $time = time() - strtotime($datetime);

        if ($time < 60) return 'Just now';
        if ($time < 3600) return floor($time / 60) . 'm ago';
        if ($time < 86400) return floor($time / 3600) . 'h ago';
        if ($time < 2592000) return floor($time / 86400) . 'd ago';
        if ($time < 31536000) return floor($time / 2592000) . 'mo ago';
        
        return floor($time / 31536000) . 'y ago';
    }

    /**
     * Get user type from headers (for debugging)
     */
    public function getUserType()
    {
        return $this->respond([
            'success' => true,
            'current_user' => $this->currentUser,
            'session_data' => [
                'student_logged_in' => $this->session->get('student_logged_in'),
                'admin_logged_in' => $this->session->get('admin_logged_in'),
                'cashier_logged_in' => $this->session->get('cashier_logged_in'),
                'gsu_admin_logged_in' => $this->session->get('gsu_admin_logged_in')
            ]
        ]);
    }
    
    /**
     * Test toast notification (for development/testing)
     */
    public function testToast()
    {
        try {
            // Create a test notification in database
            $testNotification = [
                'user_id' => session()->get('student_id') ?? session()->get('user_id') ?? session()->get('cashier_id') ?? session()->get('gsu_admin_id'),
                'type' => 'test_toast',
                'title' => '🧪 Test Toast Notification',
                'message' => 'This is a test of the unified toast notification system! It should appear in the top-right corner.',
                'is_read' => false,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            // Insert into database
            $this->notificationModel->insert($testNotification);
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Test toast notification created! Check the top-right corner.',
                'notification' => $testNotification
            ]);
            
        } catch (Exception $e) {
            log_message('error', 'Test toast error: ' . $e->getMessage());
            
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Failed to create test notification: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Backward compatibility method for checkForUpdates
     * Alias for checkRecent()
     */
    public function checkForUpdates()
    {
        return $this->checkRecent();
    }
}
