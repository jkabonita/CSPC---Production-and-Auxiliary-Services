<?php

namespace App\Services;

use App\Models\NotificationModel;
use App\Models\StudentModel;
use App\Models\AdminModel;
use App\Models\OrderModel;
use App\Models\VehiclePassModel;
use App\Models\ProductModel;

/**
 * Comprehensive Notification Service
 * Handles ALL notifications across the entire platform for all user types
 * 
 * Notification Flow Coverage:
 * 1. Student → Admin: Product order created
 * 2. Admin → Student: Order confirmed, ready for pickup, completed, cancelled
 * 3. GSU → Student: Vehicle pass updates (approved, rejected, under review)
 * 4. Student → GSU: Vehicle pass applications (already working)
 * 5. GSU → Admin: Coordination notifications
 * 6. Admin → GSU: System notifications
 */
class ComprehensiveNotificationService
{
    protected $notificationModel;
    protected $studentModel;
    protected $adminModel;
    protected $orderModel;
    protected $vehiclePassModel;
    protected $productModel;

    public function __construct()
    {
        $this->notificationModel = new NotificationModel();
        $this->studentModel = new StudentModel();
        $this->adminModel = new AdminModel();
        $this->orderModel = new OrderModel();
        $this->vehiclePassModel = new VehiclePassModel();
        $this->productModel = new ProductModel();
    }

    // ====================================================================
    // 1. STUDENT → ADMIN NOTIFICATIONS (Product Orders)
    // ====================================================================

    /**
     * Notify all admins when a student creates a new order
     * Called from OrderController after successful order creation
     */
    public function notifyAdminsNewOrder(int $orderId, int $studentId): bool
    {
        try {
            // Get order details
            $order = $this->orderModel->find($orderId);
            if (!$order) {
                log_message('error', "[COMPREHENSIVE-NOTIFICATION] Order {$orderId} not found for admin notification");
                return false;
            }

            // Get student details
            $student = $this->studentModel->find($studentId);
            if (!$student) {
                log_message('error', "[COMPREHENSIVE-NOTIFICATION] Student {$studentId} not found for admin notification");
                return false;
            }

            // Get all active admins (admins table doesn't have status column)
            try {
                $admins = $this->adminModel->findAll();
            } catch (\Exception $e) {
                log_message('error', "[COMPREHENSIVE-NOTIFICATION] Failed to get admins: " . $e->getMessage());
                $admins = [];
            }
            
            if (empty($admins)) {
                log_message('warning', "[COMPREHENSIVE-NOTIFICATION] No admins found for new order notification");
                return false;
            }

            $orderNumber = $order['order_number'] ?? '#' . $order['id'];
            $totalAmount = $order['total_amount'] ?? 0;
            $studentName = $student['name'] ?? 'Student #' . $studentId;

            // Create notification for each admin
            $notificationsSent = 0;
            foreach ($admins as $admin) {
                $title = "New Order Received";
                $message = "New order {$orderNumber} from {$studentName} worth ₱" . number_format($totalAmount, 2) . " requires processing.";
                
                $data = [
                    'order_id' => $orderId,
                    'order_number' => $orderNumber,
                    'student_id' => $studentId,
                    'student_name' => $studentName,
                    'total_amount' => $totalAmount,
                    'priority' => 'high',
                    'notification_source' => 'student_to_admin',
                    'action_required' => 'order_processing'
                ];

                $result = $this->createNotification(
                    $admin['id'],
                    'order_update',
                    $title,
                    $message,
                    $data,
                    base_url('admin/orders/view/' . $orderId),
                    'Process Order'
                );

                if ($result) {
                    $notificationsSent++;
                }
            }

            log_message('info', "[COMPREHENSIVE-NOTIFICATION] New order notification sent to {$notificationsSent} admins for order {$orderId}");
            return $notificationsSent > 0;

        } catch (\Exception $e) {
            log_message('error', "[COMPREHENSIVE-NOTIFICATION] Error notifying admins of new order: " . $e->getMessage());
            return false;
        }
    }

    // ====================================================================
    // 2. ADMIN → STUDENT NOTIFICATIONS (Order Updates)
    // ====================================================================

    /**
     * Notify student when admin updates order status
     * Called from Admin/Orders controller when status is changed
     */
    public function notifyStudentOrderUpdate(int $orderId, int $studentId, string $status, array $additionalData = []): bool
    {
        try {
            log_message('info', "[COMPREHENSIVE-NOTIFICATION] Starting order update notification - Order: {$orderId}, Student: {$studentId}, Status: {$status}");
            
            // Get order details
            $order = $this->orderModel->find($orderId);
            if (!$order) {
                log_message('error', "[COMPREHENSIVE-NOTIFICATION] Order {$orderId} not found for student notification");
                return false;
            }
            
            log_message('info', "[COMPREHENSIVE-NOTIFICATION] Order found: " . json_encode($order));

            $orderNumber = $order['order_number'] ?? '#' . $order['id'];
            $totalAmount = $order['total_amount'] ?? 0;

            // Get status-specific notification data
            $notificationData = $this->getOrderStatusNotificationData($status, $orderNumber, $totalAmount, $additionalData);
            
            if (!$notificationData) {
                log_message('warning', "[COMPREHENSIVE-NOTIFICATION] No notification data for order status: {$status}");
                return false;
            }
            
            log_message('info', "[COMPREHENSIVE-NOTIFICATION] Notification data prepared: " . json_encode($notificationData));

            // Create comprehensive notification data
            $data = array_merge([
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'status' => $status,
                'total_amount' => $totalAmount,
                'notification_source' => 'admin_to_student',
                'status_changed_at' => date('Y-m-d H:i:s')
            ], $notificationData['data'], $additionalData);

            $result = $this->createNotification(
                $studentId,
                'order_update',
                $notificationData['title'],
                $notificationData['message'],
                $data,
                base_url('student/orders/view/' . $orderId),
                $notificationData['action_text']
            );

            if ($result) {
                log_message('info', "[COMPREHENSIVE-NOTIFICATION] Order status notification sent to student {$studentId} for order {$orderId} status: {$status}");
                
                // Send email AFTER response is sent to client (non-blocking UI)
                // We'll use register_shutdown_function to send email after response
                register_shutdown_function(function() use ($status, $orderId, $studentId) {
                    log_message('info', "[COMPREHENSIVE-NOTIFICATION] Sending email in shutdown function - status: {$status}");
                    
                    try {
                        helper('order_email');
                        
                        // Send email based on order status
                        switch ($status) {
                            case 'confirmed':
                                $emailResult = sendOrderConfirmedEmailHelper($orderId, $studentId);
                                log_message('info', "[COMPREHENSIVE-NOTIFICATION] Confirmed email result: " . ($emailResult ? 'SUCCESS' : 'FAILED'));
                                break;
                            
                            case 'ready':
                            case 'ready_for_pickup':
                                $emailResult = sendOrderReadyEmailWithQR($orderId, $studentId);
                                log_message('info', "[COMPREHENSIVE-NOTIFICATION] Ready email result: " . ($emailResult ? 'SUCCESS' : 'FAILED'));
                                break;
                            
                            case 'completed':
                                $emailResult = sendOrderCompletedEmailHelper($orderId, $studentId);
                                log_message('info', "[COMPREHENSIVE-NOTIFICATION] Completed email result: " . ($emailResult ? 'SUCCESS' : 'FAILED'));
                                break;
                            
                            case 'cancelled':
                                $emailResult = sendOrderCancelledEmailHelper($orderId, $studentId);
                                log_message('info', "[COMPREHENSIVE-NOTIFICATION] Cancelled email result: " . ($emailResult ? 'SUCCESS' : 'FAILED'));
                                break;
                        }
                    } catch (\Exception $e) {
                        log_message('error', "[COMPREHENSIVE-NOTIFICATION] Exception in shutdown email: " . $e->getMessage());
                    }
                });
                
                log_message('info', "[COMPREHENSIVE-NOTIFICATION] Email scheduled for sending after response");
                
                return true;
            }
            
            log_message('error', "[COMPREHENSIVE-NOTIFICATION] Failed to create notification in database for order {$orderId}");
            return false;

        } catch (\Exception $e) {
            log_message('error', "[COMPREHENSIVE-NOTIFICATION] Error notifying student of order update: " . $e->getMessage());
            log_message('error', "[COMPREHENSIVE-NOTIFICATION] Exception trace: " . $e->getTraceAsString());
            return false;
        }
    }

    /**
     * Get order status notification data
     */
    protected function getOrderStatusNotificationData(string $status, string $orderNumber, float $totalAmount, array $additionalData = []): ?array
    {
        $formattedTotal = '₱' . number_format($totalAmount, 2);
        
        switch ($status) {
            case 'confirmed':
                return [
                    'title' => 'Order Confirmed',
                    'message' => "Great! Your order {$orderNumber} has been confirmed by our team and is being prepared. Total: {$formattedTotal}",
                    'action_text' => 'Track Order',
                    'data' => ['priority' => 'high', 'estimated_time' => '15-30 minutes']
                ];

            case 'ready':
            case 'ready_for_pickup':
                return [
                    'title' => 'Order Ready for Pickup',
                    'message' => "Your order {$orderNumber} is ready for pickup! Please proceed to the counter with your QR code. Total: {$formattedTotal}",
                    'action_text' => 'View Order',
                    'data' => ['priority' => 'urgent', 'pickup_location' => 'Main Counter']
                ];

            case 'completed':
                return [
                    'title' => 'Order Completed',
                    'message' => "Thank you! Your order {$orderNumber} has been completed successfully. We hope you enjoyed your purchase!",
                    'action_text' => 'View Order',
                    'data' => ['priority' => 'normal', 'feedback_requested' => true]
                ];

            case 'cancelled':
                $reason = $additionalData['reason'] ?? 'Order processing issue';
                return [
                    'title' => 'Order Cancelled',
                    'message' => "Your order {$orderNumber} has been cancelled. Reason: {$reason}. If you have questions, please contact support.",
                    'action_text' => 'View Details',
                    'data' => ['priority' => 'high', 'refund_status' => 'processing', 'reason' => $reason]
                ];

            case 'processing':
                return [
                    'title' => 'Order Processing',
                    'message' => "Your order {$orderNumber} is being processed by our team. We'll notify you once it's ready for pickup.",
                    'action_text' => 'View Order',
                    'data' => ['priority' => 'normal', 'estimated_time' => '20-45 minutes']
                ];

            default:
                return [
                    'title' => 'Order Update',
                    'message' => "Your order {$orderNumber} status has been updated to: " . ucfirst(str_replace('_', ' ', $status)),
                    'action_text' => 'View Details',
                    'data' => ['priority' => 'normal']
                ];
        }
    }

    // ====================================================================
    // 3. GSU → STUDENT NOTIFICATIONS (Vehicle Pass Updates)
    // ====================================================================

    /**
     * Notify student when GSU updates vehicle pass status
     * Called from GSU/VehiclePassController when status is changed
     */
    public function notifyStudentVehiclePassUpdate(int $applicationId, int $studentId, string $status, array $additionalData = []): bool
    {
        try {
            // Get application details
            $application = $this->vehiclePassModel->find($applicationId);
            if (!$application) {
                log_message('error', "[COMPREHENSIVE-NOTIFICATION] Vehicle pass application {$applicationId} not found for student notification");
                return false;
            }

            $applicationNumber = $application['application_number'] ?? '#' . $application['id'];
            $vehicleInfo = trim(($application['vehicle_make'] ?? '') . ' ' . ($application['vehicle_model'] ?? ''));
            $plateNumber = $application['plate_number'] ?? 'N/A';

            // Get status-specific notification data
            $notificationData = $this->getVehiclePassNotificationData($status, $applicationNumber, $vehicleInfo, $plateNumber, $additionalData);
            
            if (!$notificationData) {
                log_message('warning', "[COMPREHENSIVE-NOTIFICATION] No notification data for vehicle pass status: {$status}");
                return false;
            }

            // Create comprehensive notification data
            $data = array_merge([
                'application_id' => $applicationId,
                'application_number' => $applicationNumber,
                'status' => $status,
                'vehicle_info' => $vehicleInfo,
                'plate_number' => $plateNumber,
                'notification_source' => 'gsu_to_student',
                'status_changed_at' => date('Y-m-d H:i:s')
            ], $notificationData['data'], $additionalData);

            $result = $this->createNotification(
                $studentId,
                'vehicle_pass_update',
                $notificationData['title'],
                $notificationData['message'],
                $data,
                base_url('student/vehicle-pass/view/' . $applicationId),
                $notificationData['action_text']
            );

            if ($result) {
                log_message('info', "[COMPREHENSIVE-NOTIFICATION] Vehicle pass notification sent to student {$studentId} for application {$applicationId} status: {$status}");
                return true;
            }

            return false;

        } catch (\Exception $e) {
            log_message('error', "[COMPREHENSIVE-NOTIFICATION] Error notifying student of vehicle pass update: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get vehicle pass notification data - OPTIMIZED with resubmission support
     */
    protected function getVehiclePassNotificationData(string $status, string $applicationNumber, string $vehicleInfo, string $plateNumber, array $additionalData = []): ?array
    {
        $requiresResubmission = $additionalData['requires_resubmission'] ?? false;
        $remarks = $additionalData['remarks'] ?? '';
        
        switch ($status) {
            case 'approved':
                $message = "Congratulations! Your vehicle pass application {$applicationNumber} has been approved!";
                
                if ($vehicleInfo && $plateNumber !== 'N/A') {
                    $message .= " You can now bring your {$vehicleInfo} ({$plateNumber}) to campus.";
                }
                
                // Add valid dates if available
                if (isset($additionalData['valid_from']) && isset($additionalData['valid_until'])) {
                    $validFrom = date('M d, Y', strtotime($additionalData['valid_from']));
                    $validUntil = date('M d, Y', strtotime($additionalData['valid_until']));
                    $message .= " Valid from {$validFrom} to {$validUntil}.";
                }
                
                // Add remarks if provided
                if (!empty($remarks)) {
                    $message .= " Note: {$remarks}";
                }
                
                return [
                    'title' => 'Vehicle Pass Approved',
                    'message' => $message,
                    'action_text' => 'View Vehicle Pass',
                    'data' => [
                        'priority' => 'high',
                        'valid_from' => $additionalData['valid_from'] ?? null,
                        'valid_until' => $additionalData['valid_until'] ?? null,
                        'remarks' => $remarks
                    ]
                ];

            case 'rejected':
                // Handle rejected WITH resubmission vs WITHOUT resubmission
                if ($requiresResubmission) {
                    $title = 'Vehicle Pass - Documents Required';
                    $message = "Your vehicle pass application {$applicationNumber} requires additional documents or corrections. ";
                    
                    if (!empty($remarks)) {
                        $message .= "Requirements: {$remarks}. ";
                    }
                    
                    $message .= "Please resubmit the required documents to proceed with your application.";
                    $actionText = 'Resubmit Documents';
                    $priority = 'high';
                } else {
                    $title = 'Vehicle Pass Rejected';
                    $message = "Unfortunately, your vehicle pass application {$applicationNumber} has been rejected. ";
                    
                    if (!empty($remarks)) {
                        $message .= "Reason: {$remarks}. ";
                    } else {
                        $message .= "Reason: Requirements not met. ";
                    }
                    
                    $message .= "You may submit a new application if needed.";
                    $actionText = 'View Details';
                    $priority = 'high';
                }
                
                return [
                    'title' => $title,
                    'message' => $message,
                    'action_text' => $actionText,
                    'data' => [
                        'priority' => $priority,
                        'rejection_reason' => $remarks ?: 'Requirements not met',
                        'requires_resubmission' => $requiresResubmission,
                        'resubmit_allowed' => $requiresResubmission
                    ]
                ];

            case 'under_review':
                $message = "Your vehicle pass application {$applicationNumber} is now under review by the GSU office.";
                
                if (!empty($remarks)) {
                    $message .= " Note: {$remarks}.";
                }
                
                $message .= " We'll notify you once it's processed.";
                
                return [
                    'title' => 'Vehicle Pass Under Review',
                    'message' => $message,
                    'action_text' => 'Check Status',
                    'data' => [
                        'priority' => 'normal',
                        'estimated_processing_time' => '3-5 business days',
                        'remarks' => $remarks
                    ]
                ];

            case 'pending':
                $message = "Your vehicle pass application {$applicationNumber} has been received and is pending review.";
                
                if (!empty($remarks)) {
                    $message .= " {$remarks}";
                }
                
                $message .= " We'll process it soon.";
                
                return [
                    'title' => 'Vehicle Pass Received',
                    'message' => $message,
                    'action_text' => 'View Application',
                    'data' => [
                        'priority' => 'normal',
                        'queue_position' => $additionalData['queue_position'] ?? 'Processing',
                        'remarks' => $remarks
                    ]
                ];

            case 'ready_for_pickup':
                $message = "Your vehicle pass {$applicationNumber} is ready for pickup at the GSU office. Please bring a valid ID.";
                
                if (!empty($remarks)) {
                    $message .= " Special instructions: {$remarks}";
                }
                
                return [
                    'title' => 'Vehicle Pass Ready',
                    'message' => $message,
                    'action_text' => 'Get Directions',
                    'data' => [
                        'priority' => 'high',
                        'pickup_location' => 'GSU Office - Main Campus',
                        'office_hours' => 'Mon-Fri 8:00 AM - 5:00 PM',
                        'remarks' => $remarks
                    ]
                ];

            case 'expired':
                $message = "Your vehicle pass {$applicationNumber} has expired.";
                
                if (!empty($remarks)) {
                    $message .= " {$remarks}.";
                }
                
                $message .= " Please submit a new application if you still need a vehicle pass.";
                
                return [
                    'title' => 'Vehicle Pass Expired',
                    'message' => $message,
                    'action_text' => 'Apply Again',
                    'data' => [
                        'priority' => 'normal',
                        'renewal_available' => true,
                        'remarks' => $remarks
                    ]
                ];

            case 'cancelled':
                $message = "Your vehicle pass application {$applicationNumber} has been cancelled.";
                
                if (!empty($remarks)) {
                    $message .= " Reason: {$remarks}";
                }
                
                return [
                    'title' => 'Vehicle Pass Cancelled',
                    'message' => $message,
                    'action_text' => 'View Details',
                    'data' => [
                        'priority' => 'normal',
                        'cancellation_reason' => $remarks,
                        'remarks' => $remarks
                    ]
                ];

            case 'sticker_updated':
                $oldSticker = $additionalData['old_sticker'] ?? 'N/A';
                $newSticker = $additionalData['new_sticker'] ?? 'N/A';
                $message = "Your vehicle pass sticker number has been updated from #{$oldSticker} to #{$newSticker} by the GSU Office.";
                
                if (!empty($remarks)) {
                    $message .= " Note: {$remarks}";
                }
                
                return [
                    'title' => 'Sticker Number Updated',
                    'message' => $message,
                    'action_text' => 'View Details',
                    'data' => [
                        'priority' => 'high',
                        'old_sticker' => $oldSticker,
                        'new_sticker' => $newSticker,
                        'update_type' => 'sticker_number_change',
                        'remarks' => $remarks
                    ]
                ];

            default:
                $message = "Your vehicle pass application {$applicationNumber} status has been updated to: " . ucfirst(str_replace('_', ' ', $status));
                
                if (!empty($remarks)) {
                    $message .= ". {$remarks}";
                }
                
                return [
                    'title' => 'Vehicle Pass Update',
                    'message' => $message,
                    'action_text' => 'View Details',
                    'data' => [
                        'priority' => 'normal',
                        'remarks' => $remarks
                    ]
                ];
        }
    }

    // ====================================================================
    // 4. GSU → ADMIN NOTIFICATIONS (Coordination)
    // ====================================================================

    /**
     * Notify admins about GSU activities that may affect operations
     */
    public function notifyAdminsGSUActivity(string $activityType, array $data = []): bool
    {
        try {
            // Get all admins (admins table doesn't have status column)
            try {
                $admins = $this->adminModel->findAll();
            } catch (\Exception $e) {
                log_message('error', "[COMPREHENSIVE-NOTIFICATION] Failed to get admins: " . $e->getMessage());
                $admins = [];
            }
            
            if (empty($admins)) {
                log_message('warning', "[COMPREHENSIVE-NOTIFICATION] No admins found for GSU activity notification");
                return false;
            }

            $notificationData = $this->getGSUActivityNotificationData($activityType, $data);
            if (!$notificationData) {
                log_message('warning', "[COMPREHENSIVE-NOTIFICATION] Invalid GSU activity type: {$activityType}");
                return false;
            }

            // Send notification to all admins
            $notificationsSent = 0;
            foreach ($admins as $admin) {
                $result = $this->createNotification(
                    $admin['id'],
                    'gsu_coordination',
                    $notificationData['title'],
                    $notificationData['message'],
                    array_merge([
                        'activity_type' => $activityType,
                        'notification_source' => 'gsu_to_admin',
                        'priority' => $notificationData['priority']
                    ], $data),
                    $notificationData['action_url'] ?? null,
                    $notificationData['action_text'] ?? 'View Details'
                );

                if ($result) {
                    $notificationsSent++;
                }
            }

            log_message('info', "[COMPREHENSIVE-NOTIFICATION] GSU activity notification sent to {$notificationsSent} admins");
            return $notificationsSent > 0;

        } catch (\Exception $e) {
            log_message('error', "[COMPREHENSIVE-NOTIFICATION] Error notifying admins of GSU activity: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get GSU activity notification data
     */
    protected function getGSUActivityNotificationData(string $activityType, array $data = []): ?array
    {
        switch ($activityType) {
            case 'high_vehicle_pass_volume':
                $count = $data['pending_count'] ?? 0;
                return [
                    'title' => 'High Vehicle Pass Volume',
                    'message' => "GSU is experiencing high vehicle pass application volume ({$count} pending). Consider coordinating student services.",
                    'priority' => 'normal'
                ];

            case 'system_maintenance':
                return [
                    'title' => 'GSU System Maintenance',
                    'message' => 'GSU systems will undergo maintenance. Vehicle pass processing may be delayed.',
                    'priority' => 'high'
                ];

            case 'policy_update':
                return [
                    'title' => 'Vehicle Pass Policy Update',
                    'message' => 'Vehicle pass policies have been updated. Please review new requirements that may affect student orders.',
                    'priority' => 'high'
                ];

            default:
                return null;
        }
    }

    // ====================================================================
    // 5. ADMIN → GSU NOTIFICATIONS (System Coordination)
    // ====================================================================

    /**
     * Notify GSU about admin activities that may affect vehicle pass operations
     */
    public function notifyGSUAdminActivity(string $activityType, array $data = []): bool
    {
        try {
            // Get all GSU admins - admins table doesn't have 'role' or 'status' columns
            // So we just get all admins as fallback
            try {
                $gsuAdmins = $this->adminModel->findAll();
            } catch (\Exception $e) {
                log_message('error', "[COMPREHENSIVE-NOTIFICATION] Failed to get GSU admins: " . $e->getMessage());
                $gsuAdmins = [];
            }

            if (empty($gsuAdmins)) {
                log_message('warning', "[COMPREHENSIVE-NOTIFICATION] No GSU admins found for admin activity notification");
                return false;
            }

            $notificationData = $this->getAdminActivityNotificationData($activityType, $data);
            if (!$notificationData) {
                log_message('warning', "[COMPREHENSIVE-NOTIFICATION] Invalid admin activity type: {$activityType}");
                return false;
            }

            // Send notification to GSU admins
            $notificationsSent = 0;
            foreach ($gsuAdmins as $gsuAdmin) {
                $result = $this->createNotification(
                    $gsuAdmin['id'],
                    'admin_coordination',
                    $notificationData['title'],
                    $notificationData['message'],
                    array_merge([
                        'activity_type' => $activityType,
                        'notification_source' => 'admin_to_gsu',
                        'priority' => $notificationData['priority']
                    ], $data),
                    $notificationData['action_url'] ?? null,
                    $notificationData['action_text'] ?? 'View Details'
                );

                if ($result) {
                    $notificationsSent++;
                }
            }

            log_message('info', "[COMPREHENSIVE-NOTIFICATION] Admin activity notification sent to {$notificationsSent} GSU admins");
            return $notificationsSent > 0;

        } catch (\Exception $e) {
            log_message('error', "[COMPREHENSIVE-NOTIFICATION] Error notifying GSU of admin activity: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get admin activity notification data
     */
    protected function getAdminActivityNotificationData(string $activityType, array $data = []): ?array
    {
        switch ($activityType) {
            case 'high_order_volume':
                $count = $data['order_count'] ?? 0;
                return [
                    'title' => 'High Order Volume Alert',
                    'message' => "System is processing high order volume ({$count} orders). Campus traffic may increase for vehicle pass pickups.",
                    'priority' => 'normal'
                ];

            case 'system_update':
                return [
                    'title' => 'System Update Scheduled',
                    'message' => 'Student ordering system will undergo updates. Coordinate any vehicle pass processing schedules accordingly.',
                    'priority' => 'high'
                ];

            case 'inventory_shortage':
                $product = $data['product_name'] ?? 'products';
                return [
                    'title' => 'Inventory Shortage',
                    'message' => "Low inventory on {$product}. Students may request alternative pickup locations for vehicle passes.",
                    'priority' => 'normal'
                ];

            default:
                return null;
        }
    }

    // ====================================================================
    // 6. UNIVERSAL NOTIFICATION CREATOR
    // ====================================================================

    /**
     * Universal notification creator - handles all notification types
     */
    protected function createNotification(int $userId, string $type, string $title, string $message, array $data = [], string $actionUrl = null, string $actionText = null): bool
    {
        try {
            log_message('info', "[COMPREHENSIVE-NOTIFICATION] ========== CREATE NOTIFICATION START ==========");
            log_message('info', "[COMPREHENSIVE-NOTIFICATION] User ID: {$userId}, Type: {$type}");
            log_message('info', "[COMPREHENSIVE-NOTIFICATION] Title: {$title}");
            log_message('info', "[COMPREHENSIVE-NOTIFICATION] Message: {$message}");
            log_message('info', "[COMPREHENSIVE-NOTIFICATION] Data array: " . json_encode($data));
            
            // Extract related_id from data if present
            $relatedId = null;
            if (isset($data['order_id'])) {
                $relatedId = $data['order_id'];
                log_message('info', "[COMPREHENSIVE-NOTIFICATION] Extracted related_id from order_id: {$relatedId}");
            } elseif (isset($data['application_id'])) {
                $relatedId = $data['application_id'];
                log_message('info', "[COMPREHENSIVE-NOTIFICATION] Extracted related_id from application_id: {$relatedId}");
            } else {
                log_message('info', "[COMPREHENSIVE-NOTIFICATION] No related_id found in data");
            }
            
            $notificationData = [
                'student_id' => $userId, // Default to student notification
                'admin_id' => null,
                'related_id' => $relatedId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'data' => json_encode($data),
                'action_url' => $actionUrl,
                'action_text' => $actionText,
                'is_read' => 0  // Use integer 0 instead of boolean false
                // created_at is automatically handled by useTimestamps
            ];
            
            // Check if this is for an admin based on notification source
            if (isset($data['notification_source'])) {
                if (str_contains($data['notification_source'], 'to_admin') || 
                    str_contains($data['notification_source'], 'gsu_to_admin')) {
                    // This is an admin notification
                    $notificationData['student_id'] = null;
                    $notificationData['admin_id'] = $userId;
                    log_message('info', "[COMPREHENSIVE-NOTIFICATION] This is an ADMIN notification");
                } else {
                    log_message('info', "[COMPREHENSIVE-NOTIFICATION] This is a STUDENT notification");
                }
            }
            
            log_message('info', "[COMPREHENSIVE-NOTIFICATION] Final notification data to insert: " . json_encode($notificationData));
            
            // Enable query logging
            $db = \Config\Database::connect();
            
            // Attempt insert
            log_message('info', "[COMPREHENSIVE-NOTIFICATION] Calling notificationModel->insert()...");
            $result = $this->notificationModel->insert($notificationData);
            
            // Log the last query
            $lastQuery = $db->getLastQuery();
            log_message('info', "[COMPREHENSIVE-NOTIFICATION] Last SQL query: " . (string)$lastQuery);
            
            // If model insert failed, try direct database insert as fallback
            if (!$result) {
                log_message('info', "[COMPREHENSIVE-NOTIFICATION] Model insert returned null/false, trying direct database insert as fallback");
                
                // Try direct insert bypassing model validation
                try {
                    $insertResult = $db->table('notifications')->insert($notificationData);
                    if ($insertResult) {
                        $result = $db->insertID();
                        log_message('info', "[COMPREHENSIVE-NOTIFICATION] Direct database insert successful, ID: {$result}");
                    }
                } catch (\Exception $directException) {
                    log_message('error', "[COMPREHENSIVE-NOTIFICATION] Direct insert also failed: " . $directException->getMessage());
                }
            }
            
            if ($result) {
                log_message('info', "[COMPREHENSIVE-NOTIFICATION] ✅✅✅ SUCCESS! Created notification ID: {$result}");
                log_message('info', "[COMPREHENSIVE-NOTIFICATION] ========== CREATE NOTIFICATION END (SUCCESS) ==========");
                return true;
            }
            
            // If we get here, insert failed
            log_message('error', "[COMPREHENSIVE-NOTIFICATION] ❌❌❌ INSERT RETURNED FALSE/NULL");
            
            // Check for validation errors
            $validationErrors = $this->notificationModel->errors();
            if (!empty($validationErrors)) {
                log_message('error', "[COMPREHENSIVE-NOTIFICATION] Validation errors: " . json_encode($validationErrors));
            }
            
            // Check for database errors
            $db = \Config\Database::connect();
            $error = $db->error();
            if ($error['code'] !== 0) {
                log_message('error', "[COMPREHENSIVE-NOTIFICATION] Database error code: {$error['code']}");
                log_message('error', "[COMPREHENSIVE-NOTIFICATION] Database error message: {$error['message']}");
            } else {
                log_message('error', "[COMPREHENSIVE-NOTIFICATION] No database error reported, but insert still failed");
            }
            
            log_message('error', "[COMPREHENSIVE-NOTIFICATION] ========== CREATE NOTIFICATION END (FAILED) ==========");
            return false;
            
        } catch (\Exception $e) {
            log_message('error', "[COMPREHENSIVE-NOTIFICATION] ❌❌❌ EXCEPTION CAUGHT");
            log_message('error', "[COMPREHENSIVE-NOTIFICATION] Exception message: " . $e->getMessage());
            log_message('error', "[COMPREHENSIVE-NOTIFICATION] Exception trace: " . $e->getTraceAsString());
            log_message('error', "[COMPREHENSIVE-NOTIFICATION] ========== CREATE NOTIFICATION END (EXCEPTION) ==========");
            return false;
        }
    }

    // ====================================================================
    // 7. BULK NOTIFICATION METHODS
    // ====================================================================

    /**
     * Send system-wide notifications to all users of specific types
     */
    public function notifyAllUsers(array $userTypes, string $title, string $message, array $data = []): array
    {
        $results = [];
        
        foreach ($userTypes as $userType) {
            switch ($userType) {
                case 'students':
                    $results['students'] = $this->notifyAllStudents($title, $message, $data);
                    break;
                case 'admins':
                    $results['admins'] = $this->notifyAllAdmins($title, $message, $data);
                    break;
            }
        }
        
        return $results;
    }

    /**
     * Notify all students
     */
    protected function notifyAllStudents(string $title, string $message, array $data = []): int
    {
        try {
            $students = $this->studentModel->findAll();
            $notificationsSent = 0;
            
            foreach ($students as $student) {
                if ($this->createNotification($student['id'], 'system', $title, $message, $data)) {
                    $notificationsSent++;
                }
            }
            
            log_message('info', "[COMPREHENSIVE-NOTIFICATION] System notification sent to {$notificationsSent} students");
            return $notificationsSent;
            
        } catch (\Exception $e) {
            log_message('error', "[COMPREHENSIVE-NOTIFICATION] Error notifying all students: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Notify all admins
     */
    protected function notifyAllAdmins(string $title, string $message, array $data = []): int
    {
        try {
            // admins table doesn't have status column
            try {
                $admins = $this->adminModel->findAll();
            } catch (\Exception $e) {
                log_message('error', "[COMPREHENSIVE-NOTIFICATION] Failed to get admins: " . $e->getMessage());
                return 0;
            }
            
            $notificationsSent = 0;
            
            foreach ($admins as $admin) {
                if ($this->createNotification($admin['id'], 'system', $title, $message, $data)) {
                    $notificationsSent++;
                }
            }
            
            log_message('info', "[COMPREHENSIVE-NOTIFICATION] System notification sent to {$notificationsSent} admins");
            return $notificationsSent;
            
        } catch (\Exception $e) {
            log_message('error', "[COMPREHENSIVE-NOTIFICATION] Error notifying all admins: " . $e->getMessage());
            return 0;
        }
    }

    // ====================================================================
    // 8. UTILITY METHODS
    // ====================================================================

    /**
     * Get notification statistics for monitoring
     */
    public function getNotificationStats(): array
    {
        try {
            $stats = [
                'total_notifications' => $this->notificationModel->countAll(),
                'unread_notifications' => $this->notificationModel->where('is_read', false)->countAllResults(),
                'notifications_today' => $this->notificationModel->where('DATE(created_at)', date('Y-m-d'))->countAllResults(),
                'by_type' => []
            ];
            
            // Get counts by notification type
            $types = ['order_update', 'vehicle_pass_update', 'gsu_coordination', 'admin_coordination', 'system'];
            foreach ($types as $type) {
                $stats['by_type'][$type] = $this->notificationModel->where('type', $type)->countAllResults();
            }
            
            return $stats;
            
        } catch (\Exception $e) {
            log_message('error', "[COMPREHENSIVE-NOTIFICATION] Error getting notification stats: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Cleanup old read notifications (keep for 30 days)
     */
    public function cleanupOldNotifications(): int
    {
        try {
            $cutoffDate = date('Y-m-d H:i:s', strtotime('-30 days'));
            
            $deletedCount = $this->notificationModel
                ->where('is_read', true)
                ->where('created_at <', $cutoffDate)
                ->delete();
            
            log_message('info', "[COMPREHENSIVE-NOTIFICATION] Cleaned up {$deletedCount} old notifications");
            return $deletedCount;
            
        } catch (\Exception $e) {
            log_message('error', "[COMPREHENSIVE-NOTIFICATION] Error cleaning up notifications: " . $e->getMessage());
            return 0;
        }
    }
}