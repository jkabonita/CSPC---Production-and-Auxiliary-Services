<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;
use App\Models\PreOrderModel;
use App\Models\NotificationModel;
use App\Models\NotificationPreferencesModel;
use CodeIgniter\HTTP\ResponseInterface;

class PreOrderController extends BaseController
{
    protected $preOrderModel;
    protected $notificationModel;
    protected $preferencesModel;
    protected $session;

    public function __construct()
    {
        $this->preOrderModel = new PreOrderModel();
        $this->notificationModel = new NotificationModel();
        $this->preferencesModel = new NotificationPreferencesModel();
        $this->session = session();
    }
    
    /**
     * Check if user is authenticated and handle AJAX requests appropriately
     */
    private function checkAuth()
    {
        if (!$this->session->get('student_logged_in')) {
            // For AJAX requests, return JSON error instead of redirecting
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Please log in to access pre-orders',
                    'redirect' => '/student/login'
                ])->setStatusCode(401);
            }
            
            // For regular requests, redirect
            redirect()->to('/student/login')->send();
            exit;
        }
        
        return null;
    }

    /**
     * Display user's pre-orders
     */
    public function index()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;
        
        $userId = $this->session->get('student_id');
        
        // Get pre-order items with product details
        $preOrderItems = $this->preOrderModel->getUserPreOrders($userId);
        $availableItems = $this->preOrderModel->getAvailablePreOrders($userId);
        $stats = $this->preOrderModel->getPreOrdersStats($userId);
        
        $data = [
            'title' => 'My Pre-Orders',
            'pre_order_items' => $preOrderItems,
            'available_items' => $availableItems,
            'stats' => $stats
        ];
        
        return view('student/pre_orders/index', $data);
    }

    /**
     * Add product to pre-orders (AJAX) - Only for out-of-stock items
     */
    public function add()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;
        
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request method'
            ]);
        }
        
        $userId = $this->session->get('student_id');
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
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;
        
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request method'
            ]);
        }
        
        $userId = $this->session->get('student_id');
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
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;
        
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request method'
            ]);
        }
        
        $userId = $this->session->get('student_id');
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
     * Get pre-order items (AJAX)
     */
    public function getPreOrderItems()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;
        
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request method'
            ]);
        }
        
        $userId = $this->session->get('student_id');
        $limit = $this->request->getGet('limit') ?? 20;
        
        try {
            $preOrderItems = $this->preOrderModel->getUserPreOrders($userId, $limit);
            $preOrdersCount = $this->preOrderModel->getPreOrdersCount($userId);
            $availableItems = $this->preOrderModel->getAvailablePreOrders($userId);
            
            return $this->response->setJSON([
                'success' => true,
                'pre_order_items' => $preOrderItems,
                'available_items' => $availableItems,
                'pre_orders_count' => $preOrdersCount
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get pre-orders modal content
     */
    public function getPreOrdersModal()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        try {
            // Load the product image helper
            helper('ProductImage');
            
            $studentId = session()->get('student_id');
            $preOrderItems = $this->preOrderModel->getUserPreOrders($studentId, 10); // Limit to 10 for modal
            $preOrdersCount = $this->preOrderModel->getPreOrdersCount($studentId);
            $availableItems = $this->preOrderModel->getAvailablePreOrders($studentId);

            // Generate HTML for modal
            $html = view('universal/pre_orders_modal', [
                'pre_order_items' => $preOrderItems,
                'available_items' => $availableItems,
                'pre_orders_count' => $preOrdersCount
            ]);

            return $this->response->setJSON([
                'success' => true,
                'html' => $html,
                'pre_orders_count' => $preOrdersCount,
                'available_count' => count($availableItems)
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to load pre-orders modal: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Check if products are in pre-orders (for updating button states)
     */
    public function checkProducts()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;
        
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request method'
            ]);
        }
        
        $userId = $this->session->get('student_id');
        $request = $this->request->getJSON(true) ?? $this->request->getPost();
        $productIds = $request['product_ids'] ?? [];
        
        if (empty($productIds) || !is_array($productIds)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Product IDs array is required'
            ]);
        }
        
        try {
            $results = [];
            foreach ($productIds as $productId) {
                $results[$productId] = $this->preOrderModel->isInPreOrders($userId, $productId);
            }
            
            return $this->response->setJSON([
                'success' => true,
                'results' => $results
            ]);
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
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;
        
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request method'
            ]);
        }
        
        $userId = $this->session->get('student_id');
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
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;
        
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request method'
            ]);
        }
        
        $userId = $this->session->get('student_id');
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
     * Get pre-orders count for badge updates
     */
    public function count()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;
        
        try {
            $userId = $this->session->get('student_id');
            $preOrdersCount = $this->preOrderModel->getPreOrdersCount($userId);
            $availableCount = $this->preOrderModel->getAvailablePreOrdersCount($userId);
            
            log_message('debug', '[PRE-ORDER-COUNT] User ID: ' . $userId . ', Count: ' . $preOrdersCount . ', Available: ' . $availableCount);
            
            return $this->response->setJSON([
                'success' => true,
                'pre_orders_count' => (int) $preOrdersCount,
                'available_count' => (int) $availableCount,
                'timestamp' => date('Y-m-d H:i:s')
            ]);
        } catch (\Exception $e) {
            log_message('error', '[PRE-ORDER-COUNT] Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error retrieving pre-orders count: ' . $e->getMessage(),
                'pre_orders_count' => 0,
                'available_count' => 0
            ]);
        }
    }
}
