<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\PreOrderModel;
use CodeIgniter\HTTP\ResponseInterface;

class PreOrderController extends BaseController
{
    protected $preOrderModel;

    public function __construct()
    {
        $this->preOrderModel = new PreOrderModel();
    }

    /**
     * Add product to pre-orders (AJAX) - Only for out-of-stock items
     */
    public function add()
    {
        // Check if user is authenticated
        $session = session();
        if (!$session->get('student_logged_in')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Please log in to access pre-orders',
                'redirect' => '/student/login'
            ]);
        }
        
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request method'
            ]);
        }
        
        $userId = $session->get('student_id');
        $request = $this->request->getJSON(true) ?? $this->request->getPost();
        $productId = $request['product_id'] ?? null;
        $quantity = (int) ($request['quantity'] ?? 1);
        
        if (!$productId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Product ID is required'
            ]);
        }
        
        if ($quantity < 1) {
            $quantity = 1;
        }
        
        try {
            $result = $this->preOrderModel->addToPreOrders($userId, $productId, ['quantity' => $quantity]);
            
            if ($result['success']) {
                $preOrdersCount = $this->preOrderModel->getPreOrdersCount($userId);
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => $result['message'],
                    'pre_orders_count' => $preOrdersCount
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $result['message']
                ]);
            }
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Remove product from pre-orders (AJAX)
     */
    public function remove()
    {
        // Check if user is authenticated
        $session = session();
        if (!$session->get('student_logged_in')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Please log in to access pre-orders'
            ]);
        }
        
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request method'
            ]);
        }
        
        $userId = $session->get('student_id');
        $request = $this->request->getJSON(true) ?? $this->request->getPost();
        $productId = $request['product_id'] ?? null;
        
        if (!$productId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Product ID is required'
            ]);
        }
        
        try {
            $result = $this->preOrderModel->removeFromPreOrders($userId, $productId);
            
            if ($result['success']) {
                $preOrdersCount = $this->preOrderModel->getPreOrdersCount($userId);
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => $result['message'],
                    'pre_orders_count' => $preOrdersCount
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $result['message']
                ]);
            }
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Toggle product in pre-orders (AJAX)
     */
    public function toggle()
    {
        // Check if user is authenticated
        $session = session();
        if (!$session->get('student_logged_in')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Please log in to access pre-orders'
            ]);
        }
        
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request method'
            ]);
        }
        
        $userId = $session->get('student_id');
        $request = $this->request->getJSON(true) ?? $this->request->getPost();
        $productId = $request['product_id'] ?? null;
        
        if (!$productId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Product ID is required'
            ]);
        }
        
        try {
            $isInPreOrders = $this->preOrderModel->isInPreOrders($userId, $productId);
            
            if ($isInPreOrders) {
                $result = $this->preOrderModel->removeFromPreOrders($userId, $productId);
                $action = 'removed';
                $message = $result['message'];
            } else {
                $result = $this->preOrderModel->addToPreOrders($userId, $productId);
                $action = 'added';
                $message = $result['message'];
            }
            
            if ($result['success']) {
                $preOrdersCount = $this->preOrderModel->getPreOrdersCount($userId);
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => $message,
                    'action' => $action,
                    'in_pre_orders' => !$isInPreOrders,
                    'pre_orders_count' => $preOrdersCount
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $message
                ]);
            }
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update pre-order quantity (AJAX)
     */
    public function updateQuantity()
    {
        // Check if user is authenticated
        $session = session();
        if (!$session->get('student_logged_in')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Please log in to access pre-orders'
            ]);
        }
        
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request method'
            ]);
        }
        
        $userId = $session->get('student_id');
        $request = $this->request->getJSON(true) ?? $this->request->getPost();
        $productId = $request['product_id'] ?? null;
        $quantity = (int) ($request['quantity'] ?? 1);
        
        if (!$productId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Product ID is required'
            ]);
        }
        
        if ($quantity < 0) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Quantity cannot be negative'
            ]);
        }
        
        try {
            $result = $this->preOrderModel->updatePreOrderQuantity($userId, $productId, $quantity);
            
            if ($result['success']) {
                $preOrdersCount = $this->preOrderModel->getPreOrdersCount($userId);
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => $result['message'],
                    'quantity' => $result['quantity'] ?? 0,
                    'pre_orders_count' => $preOrdersCount
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $result['message']
                ]);
            }
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Toggle notification for specific pre-order
     */
    public function toggleNotification()
    {
        // Check if user is authenticated
        $session = session();
        if (!$session->get('student_logged_in')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Please log in to access pre-orders'
            ]);
        }
        
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request method'
            ]);
        }
        
        $userId = $session->get('student_id');
        $request = $this->request->getJSON(true) ?? $this->request->getPost();
        $productId = $request['product_id'] ?? null;
        
        if (!$productId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Product ID is required'
            ]);
        }
        
        try {
            $result = $this->preOrderModel->toggleNotification($userId, $productId);
            
            return $this->response->setJSON($result);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get pre-orders count for the current user
     */
    public function count()
    {
        try {
            // Check if user is authenticated
            $session = session();
            $studentId = null;
            
            // Detect user type and get appropriate ID
            if ($session->get('student_logged_in')) {
                $studentId = $session->get('student_id');
            } else {
                // Not a student or not logged in
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Authentication required',
                    'pre_orders_count' => 0,
                    'available_count' => 0
                ]);
            }

            if (!$studentId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Student ID not found in session',
                    'pre_orders_count' => 0,
                    'available_count' => 0
                ]);
            }

            // Get pre-orders count for the student
            $preOrdersCount = $this->preOrderModel->where('student_id', $studentId)->countAllResults();
            
            // Since pre_orders don't have status, available count equals total count
            $availableCount = $preOrdersCount;

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Pre-orders count retrieved successfully',
                'pre_orders_count' => $preOrdersCount,
                'available_count' => $availableCount,
                'student_id' => $studentId
            ]);

        } catch (\Exception $e) {
            log_message('error', '[API-PRE-ORDERS-COUNT] Exception: ' . $e->getMessage());
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error retrieving pre-orders count: ' . $e->getMessage(),
                'pre_orders_count' => 0,
                'available_count' => 0
            ]);
        }
    }

    /**
     * Get all pre-orders for the current user
     */
    public function index()
    {
        try {
            // Check if user is authenticated
            $session = session();
            $studentId = null;
            
            // Detect user type and get appropriate ID
            if ($session->get('student_logged_in')) {
                $studentId = $session->get('student_id');
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Authentication required',
                    'pre_orders' => []
                ]);
            }

            if (!$studentId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Student ID not found in session',
                    'pre_orders' => []
                ]);
            }

            // Get pre-orders for the student
            $preOrders = $this->preOrderModel
                ->where('student_id', $studentId)
                ->orderBy('created_at', 'DESC')
                ->findAll();

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Pre-orders retrieved successfully',
                'pre_orders' => $preOrders,
                'count' => count($preOrders)
            ]);

        } catch (\Exception $e) {
            log_message('error', '[API-PRE-ORDERS-INDEX] Exception: ' . $e->getMessage());
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error retrieving pre-orders: ' . $e->getMessage(),
                'pre_orders' => []
            ]);
        }
    }
}