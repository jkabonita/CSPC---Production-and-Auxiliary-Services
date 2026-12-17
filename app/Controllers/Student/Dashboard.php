<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;
use App\Models\OrderModel;
use App\Models\ProductModel;
use App\Models\OrderItemModel;
use Config\PaxsProductExamples;

class Dashboard extends BaseController
{
    protected $session;
    protected $orderModel;
    protected $productModel;
    protected $orderItemModel;

    public function __construct()
    {
        // Load the product image helper for consistent image handling
        helper('ProductImage');
        
        $this->session = session();
        $this->orderModel = new OrderModel();
        $this->productModel = new ProductModel();
        $this->orderItemModel = new OrderItemModel();
    }

    public function index()
    {
        // Check if user is signed in
        $isSignedIn = $this->session->get('student_logged_in') ?? false;
        
        // Simple console log for debugging
        log_message('debug', '[Student Dashboard] Access - Signed in: ' . ($isSignedIn ? 'YES' : 'NO') . ', Session ID: ' . session_id());
        
        // Always fetch featured products so guests can browse. When the live
        // catalog is empty, show the ORSEM reference examples instead.
        try {
            $featuredActive   = $this->productModel->getProductsByAvailability('in_stock', 6);
            $featuredInactive = $this->productModel->getProductsByAvailability('out_of_stock', 6);
        } catch (\Throwable $e) {
            log_message('error', '[Student Dashboard] Featured products error: ' . $e->getMessage());
            $featuredActive = [];
            $featuredInactive = [];
        }
        $featuredExamples = (!$featuredActive && !$featuredInactive)
            ? array_slice(PaxsProductExamples::all(), 0, 6)
            : [];

        // Get student data if signed in
        $student = null;
        $dashboardData = [
            'featuredActive'   => $featuredActive,
            'featuredInactive' => $featuredInactive,
            'featuredExamples' => $featuredExamples,
        ];

        if ($isSignedIn) {
            $studentId = $this->session->get('student_id');

            log_message('debug', '[Student Dashboard] Loading data for student ID: ' . $studentId);

            // Fetch full student data from database
            $studentModel = new \App\Models\StudentModel();
            $studentData  = $studentModel->find($studentId);

            $student = [
                'id'            => $studentId,
                'name'          => $studentData['name']  ?? $this->session->get('student_name'),
                'email'         => $studentData['email'] ?? $this->session->get('student_email'),
                'profile_photo' => $studentData['photo'] ?? null
            ];

            // Update session with latest photo if available
            if (!empty($studentData['photo']) && $studentData['photo'] !== $this->session->get('student_photo')) {
                $this->session->set('student_photo', $studentData['photo']);
            }

            // Fetch student-specific dashboard statistics
            $dashboardData = array_merge($dashboardData, $this->getDashboardData($studentId));
        } else {
            log_message('info', '[Student Dashboard] Guest access - showing products without student data');
        }

        return view('student/dashboard/index', array_merge([
            'title'      => 'Student Dashboard - PAXS',
            'isSignedIn' => $isSignedIn,
            'student'    => $student
        ], $dashboardData));
    }
    
    /**
     * Get dashboard data from database
     */
    private function getDashboardData($studentId)
    {
        try {
            // Get order statistics
            $orderStats = $this->getOrderStatistics($studentId);
            
            // Get recent orders with product details
            $recentOrders = $this->getRecentOrdersWithDetails($studentId, 5);
            
            // Get member since date from database
            $db = \Config\Database::connect();
            $studentAuth = $db->table('students_auth')
                ->select('created_at')
                ->where('id', $studentId)
                ->get()
                ->getRowArray();
            $memberSince = $studentAuth['created_at'] ?? date('Y-m-d H:i:s');
            
            // Get actual cart count from database
            $cartCount = $db->table('shopping_cart')
                ->where('student_id', $studentId)
                ->countAllResults();
            
            // Update session with correct cart count
            session()->set('cart_count', $cartCount);

            return [
                'totalOrders' => $orderStats['total'],
                'pendingOrders' => $orderStats['pending'],
                'readyOrders' => $orderStats['ready'],
                'completedOrders' => $orderStats['completed'],
                'totalSpent' => $orderStats['total_spent'],
                'recentOrders' => $recentOrders,
                'memberSince' => $memberSince,
                'cartCount' => $cartCount
            ];
            
        } catch (\Exception $e) {
            log_message('error', '[Student Dashboard] Data error: ' . $e->getMessage());
            // Return default values on error
            return [
                'totalOrders' => 0,
                'pendingOrders' => 0,
                'readyOrders' => 0,
                'completedOrders' => 0,
                'totalSpent' => 0,
                'recentOrders' => [],
                'memberSince' => date('Y-m-d H:i:s'),
                'cartCount' => 0
            ];
        }
    }
    
    /**
     * Get order statistics from database
     */
    private function getOrderStatistics($studentId)
    {
        $db = \Config\Database::connect();
        
        // Total orders count
        $totalOrders = $db->table('orders')
            ->where('student_id', $studentId)
            ->countAllResults();
        
        // Pending orders count
        $pendingOrders = $db->table('orders')
            ->where('student_id', $studentId)
            ->where('status', 'pending')
            ->countAllResults();
        
        // Ready orders count (ready for pickup)
        $readyOrders = $db->table('orders')
            ->where('student_id', $studentId)
            ->where('status', 'ready')
            ->countAllResults();
        
        // Completed orders count
        $completedOrders = $db->table('orders')
            ->where('student_id', $studentId)
            ->where('status', 'completed')
            ->countAllResults();
        
        // Total amount spent (only completed orders)
        $totalSpentQuery = $db->table('orders')
            ->selectSum('total_amount', 'total_spent')
            ->where('student_id', $studentId)
            ->where('status', 'completed')
            ->get()
            ->getRowArray();
            
        $totalSpent = $totalSpentQuery['total_spent'] ?? 0;
        
        return [
            'total' => $totalOrders,
            'pending' => $pendingOrders,
            'ready' => $readyOrders,
            'completed' => $completedOrders,
            'total_spent' => (float) $totalSpent
        ];
    }
    
    /**
     * Get recent orders with order items details (optimized single query)
     */
    private function getRecentOrdersWithDetails($studentId, $limit = 5)
    {
        $db = \Config\Database::connect();
        
        // Optimized query - get orders with item count in a single query using LEFT JOIN and GROUP BY
        $orders = $db->query("
            SELECT 
                o.id,
                o.order_number,
                o.total_amount,
                o.status,
                o.created_at,
                COALESCE(COUNT(oi.id), 0) as item_count
            FROM orders o
            LEFT JOIN order_items oi ON oi.order_id = o.id
            WHERE o.student_id = ?
            GROUP BY o.id, o.order_number, o.total_amount, o.status, o.created_at
            ORDER BY o.created_at DESC
            LIMIT ?
        ", [$studentId, $limit])->getResultArray();
        
        return $orders;
    }

    public function getStats()
    {
        // Check if user is signed in
        if (!$this->session->get('student_logged_in')) {
            log_message('warning', '[Student API] getStats - Unauthorized: No session');
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Not authenticated'
            ])->setStatusCode(401);
        }

        try {
            $studentId = $this->session->get('student_id');
            
            log_message('debug', '[Student API] getStats for student ID: ' . $studentId);
            
            // Get fresh statistics from database
            $orderStats = $this->getOrderStatistics($studentId);
            
            // Get recent orders
            $recentOrders = $this->getRecentOrdersWithDetails($studentId, 5);

            $cartCount = \Config\Database::connect()->table('shopping_cart')
                ->where('student_id', $studentId)
                ->countAllResults();

            return $this->response->setJSON([
                'success' => true,
                'data' => [
                    'totalOrders' => $orderStats['total'],
                    'pendingOrders' => $orderStats['pending'],
                    'readyOrders' => $orderStats['ready'],
                    'completedOrders' => $orderStats['completed'],
                    'totalSpent' => $orderStats['total_spent'],
                    'cartCount' => $cartCount,
                    'recentOrders' => $recentOrders
                ]
            ]);

        } catch (\Exception $e) {
            log_message('error', '[Student API] getStats error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error loading dashboard statistics'
            ])->setStatusCode(500);
        }
    }
}
