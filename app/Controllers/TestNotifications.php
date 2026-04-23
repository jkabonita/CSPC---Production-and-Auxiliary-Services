<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Services\ComprehensiveNotificationService;

/**
 * Test Controller for Comprehensive Notification System
 * Use this to test all notification flows
 */
class TestNotifications extends BaseController
{
    protected $notificationService;

    public function __construct()
    {
        $this->notificationService = new ComprehensiveNotificationService();
    }

    /**
     * Test all notification flows
     */
    public function testAllFlows()
    {
        $results = [];
        
        // Test 1: Student → Admin (New Order)
        try {
            $result = $this->notificationService->notifyAdminsNewOrder(1, 1);
            $results['student_to_admin'] = [
                'status' => $result ? 'SUCCESS' : 'FAILED',
                'description' => 'Student creates order → Notify all admins'
            ];
        } catch (\Exception $e) {
            $results['student_to_admin'] = [
                'status' => 'ERROR',
                'description' => 'Error: ' . $e->getMessage()
            ];
        }

        // Test 2: Admin → Student (Order Status Update)
        try {
            $result = $this->notificationService->notifyStudentOrderUpdate(1, 1, 'confirmed');
            $results['admin_to_student_order'] = [
                'status' => $result ? 'SUCCESS' : 'FAILED',
                'description' => 'Admin confirms order → Notify student'
            ];
        } catch (\Exception $e) {
            $results['admin_to_student_order'] = [
                'status' => 'ERROR',
                'description' => 'Error: ' . $e->getMessage()
            ];
        }

        // Test 3: GSU → Student (Vehicle Pass Update)
        try {
            $result = $this->notificationService->notifyStudentVehiclePassUpdate(1, 1, 'approved');
            $results['gsu_to_student'] = [
                'status' => $result ? 'SUCCESS' : 'FAILED',
                'description' => 'GSU approves vehicle pass → Notify student'
            ];
        } catch (\Exception $e) {
            $results['gsu_to_student'] = [
                'status' => 'ERROR',
                'description' => 'Error: ' . $e->getMessage()
            ];
        }

        // Test 4: GSU → Admin (Coordination)
        try {
            $result = $this->notificationService->notifyAdminsGSUActivity('high_vehicle_pass_volume', [
                'pending_count' => 25
            ]);
            $results['gsu_to_admin'] = [
                'status' => $result ? 'SUCCESS' : 'FAILED',
                'description' => 'GSU high volume alert → Notify admins'
            ];
        } catch (\Exception $e) {
            $results['gsu_to_admin'] = [
                'status' => 'ERROR',
                'description' => 'Error: ' . $e->getMessage()
            ];
        }

        // Test 5: Admin → GSU (System Coordination)
        try {
            $result = $this->notificationService->notifyGSUAdminActivity('high_order_volume', [
                'order_count' => 50
            ]);
            $results['admin_to_gsu'] = [
                'status' => $result ? 'SUCCESS' : 'FAILED',
                'description' => 'Admin high order volume → Notify GSU'
            ];
        } catch (\Exception $e) {
            $results['admin_to_gsu'] = [
                'status' => 'ERROR',
                'description' => 'Error: ' . $e->getMessage()
            ];
        }

        // Get notification statistics
        $stats = $this->notificationService->getNotificationStats();

        // Display results
        $data = [
            'title' => 'Comprehensive Notification System Test',
            'results' => $results,
            'stats' => $stats
        ];

        return view('test/notification_test', $data);
    }

    /**
     * Test specific notification type
     */
    public function testSpecific($type = null)
    {
        if (!$type) {
            return redirect()->to('/test/notifications/all');
        }

        $result = [];
        
        switch ($type) {
            case 'order-created':
                // Test Student → Admin: New order notification
                $result = $this->notificationService->notifyAdminsNewOrder(1, 1);
                break;
                
            case 'order-confirmed':
                // Test Admin → Student: Order confirmed
                $result = $this->notificationService->notifyStudentOrderUpdate(1, 1, 'confirmed');
                break;
                
            case 'order-ready':
                // Test Admin → Student: Order ready for pickup
                $result = $this->notificationService->notifyStudentOrderUpdate(1, 1, 'ready');
                break;
                
            case 'vehicle-approved':
                // Test GSU → Student: Vehicle pass approved
                $result = $this->notificationService->notifyStudentVehiclePassUpdate(1, 1, 'approved');
                break;
                
            case 'vehicle-rejected':
                // Test GSU → Student: Vehicle pass rejected
                $result = $this->notificationService->notifyStudentVehiclePassUpdate(1, 1, 'rejected', [
                    'reason' => 'Incomplete documents'
                ]);
                break;
                
            default:
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Invalid test type'
                ]);
        }

        return $this->response->setJSON([
            'success' => $result,
            'message' => $result ? 'Notification sent successfully' : 'Failed to send notification',
            'test_type' => $type
        ]);
    }

    /**
     * Get notification statistics
     */
    public function getStats()
    {
        $stats = $this->notificationService->getNotificationStats();
        
        return $this->response->setJSON([
            'success' => true,
            'stats' => $stats
        ]);
    }

    /**
     * Cleanup old notifications (test cleanup functionality)
     */
    public function cleanup()
    {
        $deletedCount = $this->notificationService->cleanupOldNotifications();
        
        return $this->response->setJSON([
            'success' => true,
            'message' => "Cleaned up {$deletedCount} old notifications",
            'deleted_count' => $deletedCount
        ]);
    }

    /**
     * Send system-wide notification (test bulk notifications)
     */
    public function systemWide()
    {
        $results = $this->notificationService->notifyAllUsers(
            ['students', 'admins'],
            '🎉 System Maintenance Complete',
            'The PRODAXSYS platform has been updated with new comprehensive notification features!',
            [
                'maintenance_type' => 'notification_system_upgrade',
                'completion_date' => date('Y-m-d H:i:s'),
                'priority' => 'normal'
            ]
        );

        return $this->response->setJSON([
            'success' => true,
            'message' => 'System-wide notification sent',
            'results' => $results
        ]);
    }
}