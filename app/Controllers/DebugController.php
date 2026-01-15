<?php

namespace App\Controllers;

use App\Controllers\BaseController;

class DebugController extends BaseController
{
    public function testPreOrdersAPI()
    {
        try {
            // Test if we can access session
            $studentId = session()->get('student_id');
            if (!$studentId) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'No student logged in',
                    'session_data' => session()->get()
                ]);
            }

            // Test database connection
            $db = \Config\Database::connect();
            if (!$db->connID) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Database connection failed'
                ]);
            }

            // Test if pre_orders table exists
            $tableExists = $db->tableExists('pre_orders');
            if (!$tableExists) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'pre_orders table does not exist in database',
                    'existing_tables' => $db->listTables()
                ]);
            }

            // Test if PreOrderModel can be instantiated
            $preOrderModel = new \App\Models\PreOrderModel();
            
            // Test if we can call the count method
            $count = $preOrderModel->getPreOrdersCount($studentId);
            
            return $this->response->setJSON([
                'success' => true,
                'student_id' => $studentId,
                'pre_orders_count' => $count,
                'message' => 'Pre-orders API test successful'
            ]);
            
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    public function testNotificationsAPI()
    {
        try {
            // Test notifications API
            $userType = $this->getUserType();
            $userId = $this->getUserId();
            
            if (!$userId) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'User not authenticated',
                    'session_data' => session()->get()
                ]);
            }

            // Test if we can instantiate NotificationModalController
            $notificationController = new \App\Controllers\Api\NotificationModalController();
            
            return $this->response->setJSON([
                'success' => true,
                'user_type' => $userType,
                'user_id' => $userId,
                'message' => 'Notifications API test successful'
            ]);
            
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    public function testDatabaseTables()
    {
        try {
            $db = \Config\Database::connect();
            $tables = $db->listTables();
            
            $requiredTables = ['pre_orders', 'products', 'students', 'orders', 'notifications'];
            $existingTables = [];
            $missingTables = [];
            
            foreach ($requiredTables as $table) {
                if (in_array($table, $tables)) {
                    $existingTables[] = $table;
                } else {
                    $missingTables[] = $table;
                }
            }
            
            return $this->response->setJSON([
                'success' => true,
                'all_tables' => $tables,
                'existing_required_tables' => $existingTables,
                'missing_tables' => $missingTables,
                'database_name' => $db->getDatabase()
            ]);
            
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
        }
    }

    public function testPreOrdersController()
    {
        try {
            // Test the actual PreOrderController count method
            $controller = new \App\Controllers\Student\PreOrderController();
            
            // Use reflection to call the count method
            $method = new \ReflectionMethod($controller, 'count');
            $method->setAccessible(true);
            
            // Simulate the request
            $result = $controller->count();
            
            return $this->response->setJSON([
                'success' => true,
                'controller_result' => 'PreOrderController instantiated successfully',
                'message' => 'Pre-orders controller test completed'
            ]);
            
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    private function getUserType()
    {
        if (session()->get('student_logged_in')) return 'student';
        if (session()->get('admin_logged_in')) return 'admin';
        if (session()->get('cashier_logged_in')) return 'cashier';
        if (session()->get('gsu_logged_in')) return 'gsu';
        return null;
    }

    private function getUserId()
    {
        if (session()->get('student_logged_in')) return session()->get('student_id');
        if (session()->get('admin_logged_in')) return session()->get('admin_id');
        if (session()->get('cashier_logged_in')) return session()->get('cashier_id');
        if (session()->get('gsu_logged_in')) return session()->get('gsu_id');
        return null;
    }
}