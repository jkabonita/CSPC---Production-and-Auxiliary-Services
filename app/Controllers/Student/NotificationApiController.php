<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;
use App\Models\NotificationModel;
use App\Models\StudentModel;

/**
 * Student Notification API Controller
 * Handles real-time notification polling for students
 */
class NotificationApiController extends BaseController
{
    private $notificationModel;
    private $studentModel;

    public function __construct()
    {
        $this->notificationModel = new NotificationModel();
        $this->studentModel = new StudentModel();
    }

    /**
     * Check for new notifications since last check
     * Used by the JavaScript polling system
     */
    public function check()
    {
        // Ensure this is an AJAX request
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'error' => 'Invalid request method'
            ]);
        }

        // Get student ID from session
        $studentId = session()->get('student_id');
        if (!$studentId) {
            return $this->response->setStatusCode(401)->setJSON([
                'success' => false,
                'error' => 'Not authenticated'
            ]);
        }

        try {
            // Get last check time from query parameter
            $lastCheckTime = $this->request->getGet('lastCheck');
            
            // Convert to timestamp if provided
            $lastCheckTimestamp = null;
            if ($lastCheckTime) {
                $lastCheckTimestamp = strtotime($lastCheckTime);
                if ($lastCheckTimestamp === false) {
                    $lastCheckTimestamp = null;
                }
            }

            // Get all unread notifications for this student
            $unreadNotifications = $this->notificationModel
                ->where('student_id', $studentId)
                ->where('is_read', 0) // Use is_read field
                ->orderBy('created_at', 'DESC')
                ->findAll();

            $unreadCount = count($unreadNotifications);

            // Get new notifications since last check
            $newNotifications = [];
            if ($lastCheckTimestamp) {
                $newNotifications = $this->notificationModel
                    ->where('student_id', $studentId)
                    ->where('created_at >', date('Y-m-d H:i:s', $lastCheckTimestamp))
                    ->orderBy('created_at', 'DESC')
                    ->findAll();
            } else {
                // If no last check time, consider recent notifications as "new"
                // Get notifications from last 5 minutes to avoid overwhelming user on first load
                $fiveMinutesAgo = date('Y-m-d H:i:s', strtotime('-5 minutes'));
                $newNotifications = $this->notificationModel
                    ->where('student_id', $studentId)
                    ->where('created_at >', $fiveMinutesAgo)
                    ->orderBy('created_at', 'DESC')
                    ->findAll();
            }

            // Format notifications for frontend
            $formattedNewNotifications = $this->formatNotifications($newNotifications);

            // Log the check for debugging
            log_message('debug', "Notification check - Student: {$studentId}, New: " . count($formattedNewNotifications) . ", Unread: {$unreadCount}");

            return $this->response->setJSON([
                'success' => true,
                'newNotifications' => $formattedNewNotifications,
                'unreadCount' => $unreadCount,
                'timestamp' => date('c') // ISO 8601 timestamp
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Notification check error: ' . $e->getMessage());
            
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'error' => 'Internal server error'
            ]);
        }
    }

    /**
     * Mark a specific notification as read
     */
    public function markAsRead($notificationId = null)
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'error' => 'Invalid request method'
            ]);
        }

        $studentId = session()->get('student_id');
        if (!$studentId) {
            return $this->response->setStatusCode(401)->setJSON([
                'success' => false,
                'error' => 'Not authenticated'
            ]);
        }

        if (!$notificationId) {
            $input = str_contains($this->request->getHeaderLine('Content-Type'), 'application/json') ? ($this->request->getJSON(true) ?? []) : $this->request->getPost();
            $notificationId = $input['notification_id'] ?? null;
        }
        if (!$notificationId) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'error' => 'Notification ID is required'
            ]);
        }

        try {
            // Find the notification and ensure it belongs to this student
            $notification = $this->notificationModel
                ->where('id', $notificationId)
                ->where('student_id', $studentId)
                ->first();

            if (!$notification) {
                return $this->response->setStatusCode(404)->setJSON([
                    'success' => false,
                    'error' => 'Notification not found'
                ]);
            }

            // Mark as read
            $this->notificationModel->update($notificationId, [
                'is_read' => 1,
                'read_at' => date('Y-m-d H:i:s')
            ]);

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Notification marked as read'
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Mark as read error: ' . $e->getMessage());
            
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'error' => 'Internal server error'
            ]);
        }
    }

    /**
     * Mark all notifications as read for the current student
     */
    public function markAllAsRead()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'error' => 'Invalid request method'
            ]);
        }

        $studentId = session()->get('student_id');
        if (!$studentId) {
            return $this->response->setStatusCode(401)->setJSON([
                'success' => false,
                'error' => 'Not authenticated'
            ]);
        }

        try {
            // Mark all unread notifications as read
            $this->notificationModel
                ->where('student_id', $studentId)
                ->where('is_read', 0) // Use is_read field
                ->set([
                    'is_read' => 1,
                    'read_at' => date('Y-m-d H:i:s')
                ])
                ->update();

            return $this->response->setJSON([
                'success' => true,
                'message' => 'All notifications marked as read'
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Mark all as read error: ' . $e->getMessage());
            
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'error' => 'Internal server error'
            ]);
        }
    }

    /**
     * Get notification preferences for the current student
     */
    public function getPreferences()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'error' => 'Invalid request method'
            ]);
        }

        $studentId = session()->get('student_id');
        if (!$studentId) {
            return $this->response->setStatusCode(401)->setJSON([
                'success' => false,
                'error' => 'Not authenticated'
            ]);
        }

        try {
            // Get student preferences (you might want to store these in a preferences table)
            $student = $this->studentModel->find($studentId);
            
            // Default preferences if none stored
            $preferences = [
                'soundEnabled' => true,
                'vehiclePassNotifications' => true,
                'orderNotifications' => true,
                'productNotifications' => true,
                'systemNotifications' => true
            ];

            // If you have a preferences column or table, load those here
            // For now, return defaults
            
            return $this->response->setJSON([
                'success' => true,
                'preferences' => $preferences
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Get preferences error: ' . $e->getMessage());
            
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'error' => 'Internal server error'
            ]);
        }
    }

    /**
     * Format notifications for frontend consumption
     */
    private function formatNotifications(array $notifications): array
    {
        $formatted = [];

        foreach ($notifications as $notification) {
            $data = null;
            if (!empty($notification['data'])) {
                $data = is_string($notification['data']) 
                    ? json_decode($notification['data'], true) 
                    : $notification['data'];
            }

            $formatted[] = [
                'id' => $notification['id'],
                'type' => $notification['type'],
                'title' => $notification['title'],
                'message' => $notification['message'],
                'priority' => $notification['priority'] ?? 'normal',
                'read_at' => $notification['read_at'],
                'created_at' => $notification['created_at'],
                'data' => $data
            ];
        }

        return $formatted;
    }

    /**
     * Test endpoint to create sample notifications for debugging
     * Remove this in production!
     */
    public function createTestNotifications()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'error' => 'Invalid request method'
            ]);
        }

        $studentId = session()->get('student_id');
        if (!$studentId) {
            return $this->response->setStatusCode(401)->setJSON([
                'success' => false,
                'error' => 'Not authenticated'
            ]);
        }

        try {
            // Comprehensive test notifications for vehicle pass and orders
            $testNotifications = [
                // Vehicle Pass Status Changes
                [
                    'type' => 'vehicle_pass_submitted',
                    'title' => 'Vehicle Pass Application Submitted',
                    'message' => 'Your vehicle pass application has been successfully submitted and is now under review.',
                    'priority' => 'normal',
                    'data' => json_encode(['action_url' => base_url('student/vehicle-pass'), 'application_id' => 123])
                ],
                [
                    'type' => 'vehicle_pass_under_review',
                    'title' => 'Vehicle Pass Under Review',
                    'message' => 'Your vehicle pass application is currently being reviewed by the admin team.',
                    'priority' => 'normal',
                    'data' => json_encode(['action_url' => base_url('student/vehicle-pass'), 'application_id' => 123])
                ],
                [
                    'type' => 'vehicle_pass_approved',
                    'title' => '🎉 Vehicle Pass Approved!',
                    'message' => 'Great news! Your vehicle pass application has been approved. Please proceed to pickup your sticker.',
                    'priority' => 'high',
                    'data' => json_encode(['action_url' => base_url('student/vehicle-pass'), 'application_id' => 123])
                ],
                [
                    'type' => 'vehicle_pass_rejected',
                    'title' => 'Vehicle Pass Application Rejected',
                    'message' => 'Unfortunately, your vehicle pass application has been rejected. Please review the requirements and resubmit.',
                    'priority' => 'high',
                    'data' => json_encode(['action_url' => base_url('student/vehicle-pass'), 'application_id' => 123, 'reason' => 'Incomplete documents'])
                ],
                [
                    'type' => 'vehicle_pass_ready',
                    'title' => 'Vehicle Pass Ready for Pickup',
                    'message' => 'Your vehicle pass sticker is ready! Please visit the office during business hours to collect it.',
                    'priority' => 'high',
                    'data' => json_encode(['action_url' => base_url('student/vehicle-pass'), 'application_id' => 123])
                ],
                [
                    'type' => 'vehicle_pass_sticker_assigned',
                    'title' => 'Vehicle Pass Sticker Assigned',
                    'message' => 'Your vehicle pass sticker #VP2025-001 has been assigned to your vehicle (ABC-1234).',
                    'priority' => 'normal',
                    'data' => json_encode(['action_url' => base_url('student/vehicle-pass'), 'sticker_number' => 'VP2025-001', 'plate_number' => 'ABC-1234'])
                ],
                
                // Order Status Changes
                [
                    'type' => 'order_confirmed',
                    'title' => 'Order Confirmed',
                    'message' => 'Your order #ORD-2025-001 has been confirmed and is being prepared.',
                    'priority' => 'normal',
                    'data' => json_encode(['action_url' => base_url('student/orders'), 'order_id' => 'ORD-2025-001'])
                ],
                [
                    'type' => 'order_prepared',
                    'title' => 'Order Prepared',
                    'message' => 'Your order #ORD-2025-001 has been prepared and is being packaged.',
                    'priority' => 'normal',
                    'data' => json_encode(['action_url' => base_url('student/orders'), 'order_id' => 'ORD-2025-001'])
                ],
                [
                    'type' => 'order_ready',
                    'title' => '📦 Order Ready for Pickup!',
                    'message' => 'Your order #ORD-2025-001 is ready for pickup! Please visit the pickup counter.',
                    'priority' => 'high',
                    'data' => json_encode(['action_url' => base_url('student/orders'), 'order_id' => 'ORD-2025-001'])
                ],
                [
                    'type' => 'order_completed',
                    'title' => 'Order Completed',
                    'message' => 'Thank you! Your order #ORD-2025-001 has been successfully completed.',
                    'priority' => 'normal',
                    'data' => json_encode(['action_url' => base_url('student/orders'), 'order_id' => 'ORD-2025-001'])
                ],
                [
                    'type' => 'order_cancelled',
                    'title' => 'Order Cancelled',
                    'message' => 'Your order #ORD-2025-002 has been cancelled. If this was unexpected, please contact support.',
                    'priority' => 'high',
                    'data' => json_encode(['action_url' => base_url('student/orders'), 'order_id' => 'ORD-2025-002'])
                ],
                
                // Product and System Notifications
                [
                    'type' => 'product_restock',
                    'title' => '🔄 Product Back in Stock',
                    'message' => 'CSPC T-Shirt (Medium) from your pre-order list is now available for purchase!',
                    'priority' => 'normal',
                    'data' => json_encode(['action_url' => base_url('student/products'), 'product_id' => 15])
                ],
                [
                    'type' => 'pre_order_available',
                    'title' => 'Pre-Order Now Available',
                    'message' => 'CSPC Hoodie (Large) from your pre-orders is now in stock and ready to order.',
                    'priority' => 'normal',
                    'data' => json_encode(['action_url' => base_url('student/products'), 'product_id' => 23])
                ]
            ];

            $successCount = 0;
            $insertedIds = [];
            
            foreach ($testNotifications as $index => $notification) {
                $notificationData = array_merge($notification, [
                    'student_id' => $studentId, // Use user_id instead of student_id
                    'created_at' => date('Y-m-d H:i:s', strtotime("+{$index} seconds")) // Stagger notifications
                ]);
                
                $insertId = $this->notificationModel->insert($notificationData);
                if ($insertId) {
                    $successCount++;
                    $insertedIds[] = $insertId;
                }
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Test notifications created successfully',
                'count' => $successCount,
                'total_test_types' => count($testNotifications),
                'inserted_ids' => $insertedIds,
                'types_created' => [
                    'vehicle_pass' => ['submitted', 'under_review', 'approved', 'rejected', 'ready', 'sticker_assigned'],
                    'orders' => ['confirmed', 'prepared', 'ready', 'completed', 'cancelled'],
                    'products' => ['restock', 'pre_order_available']
                ]
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Create test notifications error: ' . $e->getMessage());
            
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'error' => 'Internal server error',
                'debug' => $e->getMessage()
            ]);
        }
    }
}