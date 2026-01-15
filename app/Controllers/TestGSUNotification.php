<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Services\ComprehensiveNotificationService;
use App\Models\VehiclePassModel;
use App\Models\NotificationModel;

class TestGSUNotification extends BaseController
{
    public function index()
    {
        log_message('debug', '[TEST-GSU-NOTIFICATION-CONTROLLER] Starting comprehensive test...');
        
        try {
            $results = [];
            
            // 1. Test ComprehensiveNotificationService instantiation
            $results['service_creation'] = $this->testServiceCreation();
            
            // 2. Test vehicle pass data retrieval
            $results['vehicle_pass_data'] = $this->testVehiclePassData();
            
            // 3. Test notification creation directly
            $results['direct_notification_creation'] = $this->testDirectNotificationCreation();
            
            // 4. Test comprehensive service method
            $results['comprehensive_service'] = $this->testComprehensiveService();
            
            // 5. Check database state
            $results['database_state'] = $this->checkDatabaseState();
            
            log_message('debug', '[TEST-GSU-NOTIFICATION-CONTROLLER] All tests completed');
            
            return response()->setJSON([
                'success' => true,
                'message' => 'Comprehensive GSU notification test completed',
                'timestamp' => date('Y-m-d H:i:s'),
                'results' => $results
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[TEST-GSU-NOTIFICATION-CONTROLLER] Exception: ' . $e->getMessage());
            log_message('error', '[TEST-GSU-NOTIFICATION-CONTROLLER] Trace: ' . $e->getTraceAsString());
            
            return response()->setJSON([
                'success' => false,
                'error' => $e->getMessage(),
                'file' => $e->getFile() . ':' . $e->getLine(),
                'trace' => explode("\n", $e->getTraceAsString())
            ]);
        }
    }
    
    private function testServiceCreation()
    {
        try {
            $service = new ComprehensiveNotificationService();
            log_message('debug', '[TEST-GSU] ComprehensiveNotificationService created successfully');
            
            return [
                'success' => true,
                'message' => 'Service instantiated successfully'
            ];
        } catch (\Exception $e) {
            log_message('error', '[TEST-GSU] Service creation failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    private function testVehiclePassData()
    {
        try {
            $vehiclePassModel = new VehiclePassModel();
            $application = $vehiclePassModel->find(25); 
            
            log_message('debug', '[TEST-GSU] Vehicle pass data: ' . json_encode($application));
            
            return [
                'success' => true,
                'application' => $application
            ];
        } catch (\Exception $e) {
            log_message('error', '[TEST-GSU] Vehicle pass data retrieval failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    private function testDirectNotificationCreation()
    {
        try {
            $notificationModel = new NotificationModel();
            
            $testData = [
                'user_id' => 21,
                'type' => 'test_notification',
                'title' => 'Direct Test Notification',
                'message' => 'This is a direct test of notification creation for debugging GSU notifications.',
                'data' => json_encode(['test' => true, 'created_by' => 'TestGSUNotification']),
                'action_url' => '/student/dashboard',
                'action_text' => 'View Dashboard',
                'is_read' => false,
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            log_message('debug', '[TEST-GSU] Attempting direct notification creation...');
            $result = $notificationModel->insert($testData);
            
            if ($result) {
                log_message('debug', '[TEST-GSU] Direct notification created with ID: ' . $result);
                return [
                    'success' => true,
                    'notification_id' => $result,
                    'message' => 'Direct notification creation successful'
                ];
            } else {
                log_message('error', '[TEST-GSU] Direct notification creation returned false');
                
                // Check for database errors
                $db = \Config\Database::connect();
                $error = $db->error();
                
                return [
                    'success' => false,
                    'error' => 'Insert returned false',
                    'db_error' => $error
                ];
            }
            
        } catch (\Exception $e) {
            log_message('error', '[TEST-GSU] Direct notification creation failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    private function testComprehensiveService()
    {
        try {
            log_message('debug', '[TEST-GSU] Starting comprehensive service test...');
            
            $service = new ComprehensiveNotificationService();
            
            // Test parameters
            $applicationId = 25;
            $studentId = 21;
            $status = 'under_review';
            $additionalData = [
                'remarks' => 'Test notification from comprehensive service',
                'test_mode' => true
            ];
            
            log_message('debug', '[TEST-GSU] Calling notifyStudentVehiclePassUpdate...');
            
            $result = $service->notifyStudentVehiclePassUpdate(
                $applicationId,
                $studentId,
                $status,
                $additionalData
            );
            
            log_message('debug', '[TEST-GSU] Comprehensive service result: ' . ($result ? 'SUCCESS' : 'FAILED'));
            
            return [
                'success' => $result,
                'message' => $result ? 'Comprehensive service test successful' : 'Comprehensive service test failed',
                'parameters' => [
                    'application_id' => $applicationId,
                    'student_id' => $studentId,
                    'status' => $status,
                    'additional_data' => $additionalData
                ]
            ];
            
        } catch (\Exception $e) {
            log_message('error', '[TEST-GSU] Comprehensive service test failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ];
        }
    }
    
    private function checkDatabaseState()
    {
        try {
            $notificationModel = new NotificationModel();
            
           
            $totalNotifications = $notificationModel->where('user_id', 21)->countAllResults(false);
            
            // Get latest notifications
            $latestNotifications = $notificationModel
                ->where('user_id', 21)
                ->orderBy('created_at', 'DESC')
                ->limit(5)
                ->find();
            
            log_message('debug', '[TEST-GSU] Database state - Total: ' . $totalNotifications . ', Latest: ' . count($latestNotifications));
            
            return [
                'success' => true,
                'total_notifications' => $totalNotifications,
                'latest_notifications' => $latestNotifications,
                'database_connection' => 'Working'
            ];
            
        } catch (\Exception $e) {
            log_message('error', '[TEST-GSU] Database state check failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}