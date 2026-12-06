<?php

namespace App\Controllers\Admin;

use App\Controllers\Admin\AdminBaseController;
use App\Models\OrderModel;
use App\Models\ProductModel;
use App\Models\StudentModel;
use App\Models\CategoryModel;
use App\Models\VehiclePassModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class Dashboard extends AdminBaseController
{
    protected $orderModel;
    protected $productModel;
    protected $studentModel;
    protected $categoryModel;
    protected $vehiclePassModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        // Initialize parent controller
        parent::initController($request, $response, $logger);
        
        // Initialize models
        $this->orderModel = new OrderModel();
        $this->productModel = new ProductModel();
        $this->studentModel = new StudentModel();
        $this->categoryModel = new CategoryModel();
        $this->vehiclePassModel = new VehiclePassModel();
    }

    /**
     * Admin Dashboard
     */
    public function index()
    {
        // Initialize admin authentication
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $authResult; // This will be a redirect response
        }
        
        $data = [
            'title' => 'ProdAxSys Admin Dashboard',
            'page_title' => 'Dashboard',
            'stats' => $this->getDashboardStats(),
            'recent_orders' => $this->getRecentOrders(),
            'top_products' => $this->getTopProducts(),
            'notifications' => $this->getNotifications()
        ];

        return $this->renderAdmin('admin/dashboard/skydash_dashboard', $data);
    }

    /**
     * Get dashboard statistics - Updated with real data queries
     */
    private function getDashboardStats(): array
    {
        $db = \Config\Database::connect();

        // Get comprehensive order statistics
        $orderStats = $db->query("
            SELECT 
                COUNT(*) as total_orders,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
                SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_orders,
                SUM(CASE WHEN status = 'ready' THEN 1 ELSE 0 END) as ready_orders,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_orders,
                SUM(total_amount) as total_revenue,
                COUNT(DISTINCT student_id) as unique_customers
            FROM orders
        ")->getRow();

        // Get actual revenue (only from completed/ready orders)
        $actualRevenue = $db->query("
            SELECT SUM(total_amount) as actual_revenue 
            FROM orders 
            WHERE status IN ('completed', 'ready')
        ")->getRow()->actual_revenue ?? 0;
        
        // Use the same eligible order statuses as the revenue chart and profit totals.
        $totalRevenue = $actualRevenue;

        // Get profit analytics from completed orders using formula: Profit = Selling Price - Cost
        $profitStats = $db->query("
            SELECT 
                COALESCE(SUM(oi.quantity * COALESCE(p.cost_price, 0)), 0) as total_costs,
                COALESCE(SUM(oi.quantity * oi.price), 0) as total_sales_revenue,
                COALESCE(SUM(oi.quantity * (oi.price - COALESCE(p.cost_price, 0))), 0) as total_profit_earned
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            LEFT JOIN products p ON oi.product_id = p.id
            WHERE o.status IN ('completed', 'ready')
        ")->getRow();
        
        // Calculate overall profit margin: (profit / revenue) * 100
        $profitMargin = $profitStats->total_sales_revenue > 0 
            ? ($profitStats->total_profit_earned / $profitStats->total_sales_revenue) * 100 
            : 0;
        
        $profitStats->overall_profit_margin = $profitMargin;
        
        // Get actual sales revenue
        $salesRevenue = $db->query("
            SELECT COALESCE(SUM(oi.quantity * oi.price), 0) as total_sales_revenue
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            WHERE o.status IN ('completed', 'ready')
        ")->getRow();
        
        $profitStats->total_sales_revenue = $salesRevenue->total_sales_revenue ?? 0;

        // Get inventory statistics with proper profit calculations
        $inventoryStats = $db->query("
            SELECT 
                COALESCE(SUM(stock * (price - COALESCE(cost_price, 0))), 0) as inventory_profit_potential,
                COALESCE(SUM(stock * COALESCE(cost_price, 0)), 0) as inventory_cost_value,
                COALESCE(SUM(stock * price), 0) as inventory_sales_value,
                COUNT(CASE WHEN cost_price > 0 THEN 1 END) as products_with_cost_data
            FROM products
        ")->getRow();

        // Get product statistics - REMOVED status filter
        $productStats = $db->query("
            SELECT 
                COUNT(*) as total_products,
                COUNT(*) as active_products,
                COUNT(CASE WHEN stock <= 5 THEN 1 END) as low_stock_products
            FROM products
        ")->getRow();

        // Get student statistics - REMOVED status filter
        $studentStats = $db->query("
            SELECT 
                COUNT(*) as total_students,
                COUNT(*) as active_students
            FROM students_auth
        ")->getRow();

        // Get vehicle pass statistics
        $vehiclePassStats = $db->query("
            SELECT 
                COUNT(*) as total_vehicle_passes,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_vehicle_passes,
                COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_vehicle_passes,
                COUNT(CASE WHEN status = 'under_review' THEN 1 END) as under_review_vehicle_passes,
                COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END) as todays_applications
            FROM vehicle_passes
        ")->getRow();

        // Calculate growth rate (last 7 days vs previous 7 days)
        $currentWeek = $db->query("
            SELECT COUNT(*) as count 
            FROM orders 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        ")->getRow()->count ?? 0;

        $previousWeek = $db->query("
            SELECT COUNT(*) as count 
            FROM orders 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY) 
            AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)
        ")->getRow()->count ?? 0;

        $growthRate = $previousWeek > 0 ? (($currentWeek - $previousWeek) / $previousWeek) * 100 : 
                     ($currentWeek > 0 ? 100 : 0);

        // Get today's orders count
        $todaysOrders = $db->query("
            SELECT COUNT(*) as count 
            FROM orders 
            WHERE DATE(created_at) = CURDATE()
        ")->getRow()->count ?? 0;

        // Match the comparison periods printed on the dashboard cards.
        $comparison = $db->query("
            SELECT
                COALESCE(SUM(CASE WHEN created_at >= CURDATE() AND status IN ('completed', 'ready') THEN total_amount ELSE 0 END), 0) AS todays_revenue,
                COUNT(CASE WHEN created_at >= CURDATE() - INTERVAL 1 DAY AND created_at < CURDATE() THEN 1 END) AS yesterday_orders,
                COALESCE(SUM(CASE WHEN created_at >= CURDATE() - INTERVAL 29 DAY AND status IN ('completed', 'ready') THEN total_amount ELSE 0 END), 0) AS current_revenue,
                COALESCE(SUM(CASE WHEN created_at >= CURDATE() - INTERVAL 59 DAY AND created_at < CURDATE() - INTERVAL 29 DAY AND status IN ('completed', 'ready') THEN total_amount ELSE 0 END), 0) AS previous_revenue
            FROM orders
            WHERE created_at >= CURDATE() - INTERVAL 59 DAY
                AND created_at < CURDATE() + INTERVAL 1 DAY
        ")->getRow();
        $ordersGrowth = $this->percentageChange($todaysOrders, $comparison->yesterday_orders);
        $revenueGrowth = $this->percentageChange($comparison->current_revenue, $comparison->previous_revenue);

        // Calculate monthly new students
        $newStudentsMonth = $db->query("
            SELECT COUNT(*) as count 
            FROM students_auth 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ")->getRow()->count ?? 0;

        return [
            'total_orders' => (int)$orderStats->total_orders,
            'total_revenue' => floatval($totalRevenue),
            'total_revenue_formatted' => number_format($totalRevenue, 2),
            'total_products' => (int)$productStats->total_products,
            'total_students' => (int)$studentStats->total_students,
            'pending_orders' => (int)$orderStats->pending_orders,
            'confirmed_orders' => (int)$orderStats->confirmed_orders,
            'ready_orders' => (int)$orderStats->ready_orders,
            'completed_orders' => (int)$orderStats->completed_orders,
            'cancelled_orders' => (int)$orderStats->cancelled_orders,
            'growth_rate' => round($growthRate, 1),
            'low_stock_count' => (int)$productStats->low_stock_products,
            'low_stock_items' => (int)$productStats->low_stock_products, // Add this alias for the view
            'unique_customers' => (int)$orderStats->unique_customers,
            'active_products' => (int)$productStats->active_products,
            // Today's data
            'todays_orders' => (int)$todaysOrders,
            'todays_revenue' => (float)$comparison->todays_revenue,
            'orders_growth' => $ordersGrowth,
            'revenue_growth' => $revenueGrowth,
            // Vehicle Pass Statistics
            'total_vehicle_passes' => (int)$vehiclePassStats->total_vehicle_passes,
            'pending_vehicle_passes' => (int)$vehiclePassStats->pending_vehicle_passes,
            'approved_vehicle_passes' => (int)$vehiclePassStats->approved_vehicle_passes,
            'under_review_vehicle_passes' => (int)$vehiclePassStats->under_review_vehicle_passes,
            'todays_applications' => (int)$vehiclePassStats->todays_applications,
            // Student statistics with new additions
            'new_students_month' => (int)$newStudentsMonth,
            // Profit Analytics
            'total_profit_earned' => floatval($profitStats->total_profit_earned ?? 0),
            'total_costs' => floatval($profitStats->total_costs ?? 0),
            'total_sales_revenue' => floatval($profitStats->total_sales_revenue ?? 0),
            'overall_profit_margin' => round(floatval($profitStats->overall_profit_margin ?? 0), 2),
            'inventory_profit_potential' => floatval($inventoryStats->inventory_profit_potential ?? 0),
            'inventory_cost_value' => floatval($inventoryStats->inventory_cost_value ?? 0),
            'inventory_sales_value' => floatval($inventoryStats->inventory_sales_value ?? 0),
            'products_with_cost_data' => (int)($inventoryStats->products_with_cost_data ?? 0),
            // Formatted profit values
            'formatted_profit_earned' => number_format($profitStats->total_profit_earned ?? 0, 2),
            'formatted_costs' => number_format($profitStats->total_costs ?? 0, 2),
            'formatted_inventory_profit' => number_format($inventoryStats->inventory_profit_potential ?? 0, 2),
            'formatted_inventory_cost' => number_format($inventoryStats->inventory_cost_value ?? 0, 2),
            'formatted_inventory_value' => number_format($inventoryStats->inventory_sales_value ?? 0, 2)
        ];
    }

    /** A zero baseline has no meaningful percentage comparison. */
    private function percentageChange($current, $previous): ?float
    {
        if ((float) $previous === 0.0) {
            return (float) $current === 0.0 ? 0.0 : null;
        }
        return round(((float) $current - (float) $previous) / (float) $previous * 100, 1);
    }

    /**
     * Get recent orders with proper joins
     */
    private function getRecentOrders(): array
    {
        helper('photo'); // Load photo helper
        
        $db = \Config\Database::connect();
        
        $orders = $db->query("
            SELECT 
                o.id,
                o.order_number,
                o.total_amount,
                o.status,
                o.created_at,
                sa.id as student_id,
                sp.name as student_name,
                sp.student_id_number as student_number,
                sa.email as student_email,
                sp.profile_photo,
                sp.photo,
                sp.google_photo,
                sa.google_id
            FROM orders o
            LEFT JOIN students_auth sa ON o.student_id = sa.id
            LEFT JOIN student_profiles sp ON sa.id = sp.student_id
            ORDER BY o.created_at DESC
            LIMIT 10
        ")->getResultArray();

        // Format the data for better display
        foreach ($orders as &$order) {
            $order['status_color'] = $this->getStatusColor($order['status']);
            $order['formatted_date'] = date('M j, Y g:i A', strtotime($order['created_at']));
            $order['formatted_amount'] = number_format($order['total_amount'], 2);
            
            // Add student photo URL using photo helper
            if ($order['student_name']) {
                $studentData = [
                    'id' => $order['student_id'],
                    'name' => $order['student_name'],
                    'email' => $order['student_email'],
                    'profile_photo' => $order['profile_photo'],
                    'photo' => $order['photo'] ?? null,
                    'google_photo' => $order['google_photo'] ?? null,
                    'google_id' => $order['google_id']
                ];
                $order['student_photo_url'] = getStudentPhoto($studentData);
            } else {
                $order['student_photo_url'] = generateAvatar('Unknown', '', 80);
            }
        }

        return $orders;
    }

    /**
     * Get top selling products with real sales data
     */
    private function getTopProducts(): array
    {
        $db = \Config\Database::connect();
        
        $products = $db->query("
            SELECT 
                p.id,
                p.name,
                p.price,
                p.stock,
                COALESCE(sales.total_sold, 0) as total_sold,
                COALESCE(sales.total_revenue, 0) as product_revenue
            FROM products p
            LEFT JOIN (
                SELECT 
                    oi.product_id,
                    SUM(oi.quantity) as total_sold,
                    SUM(oi.quantity * oi.price) as total_revenue
                FROM order_items oi
                JOIN orders o ON oi.order_id = o.id
                WHERE o.status NOT IN ('cancelled')
                GROUP BY oi.product_id
            ) sales ON p.id = sales.product_id
            ORDER BY total_sold DESC, p.name ASC
            LIMIT 5
        ")->getResultArray();

        // Format the data for better display
        foreach ($products as &$product) {
            $product['category'] = 'General'; // Default category
            $product['sales_count'] = (int)$product['total_sold'];
            $product['revenue'] = floatval($product['product_revenue']);
        }

        return $products;
    }

    /**
     * Get notifications based on real business needs
     */
    private function getNotifications(): array
    {
        $db = \Config\Database::connect();
        
        $notifications = [];

        // Critical low stock (0 items) - REMOVED status filter
        $outOfStock = $db->query("
            SELECT name FROM products 
            WHERE stock = 0
            ORDER BY name
        ")->getResultArray();

        foreach ($outOfStock as $product) {
            $notifications[] = [
                'type' => 'error',
                'title' => 'Out of Stock',
                'message' => "{$product['name']} is completely out of stock",
                'description' => "{$product['name']} is completely out of stock",
                'time' => 'Critical',
                'time_ago' => 'Critical'
            ];
        }

        // Low stock warnings (1-5 items) - REMOVED status filter
        $lowStock = $db->query("
            SELECT name, stock FROM products 
            WHERE stock BETWEEN 1 AND 5
            ORDER BY stock ASC, name
            LIMIT 3
        ")->getResultArray();

        foreach ($lowStock as $product) {
            $notifications[] = [
                'type' => 'warning',
                'title' => 'Low Stock Alert',
                'message' => "{$product['name']} has only {$product['stock']} items left",
                'description' => "{$product['name']} has only {$product['stock']} items left",
                'time' => 'Today',
                'time_ago' => 'Today'
            ];
        }

        // Pending orders notifications
        $pendingCount = $db->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'")->getRow()->count ?? 0;
        if ($pendingCount > 0) {
            $notifications[] = [
                'type' => 'info',
                'title' => 'Pending Orders',
                'message' => "{$pendingCount} orders waiting for confirmation",
                'description' => "{$pendingCount} orders waiting for confirmation",
                'time' => 'Active',
                'time_ago' => 'Active'
            ];
        }

        // Ready for pickup orders
        $readyCount = $db->query("SELECT COUNT(*) as count FROM orders WHERE status = 'ready'")->getRow()->count ?? 0;
        if ($readyCount > 0) {
            $notifications[] = [
                'type' => 'info',
                'title' => 'Ready for Pickup',
                'message' => "{$readyCount} orders ready for customer pickup",
                'description' => "{$readyCount} orders ready for customer pickup",
                'time' => 'Active',
                'time_ago' => 'Active'
            ];
        }

        return array_slice($notifications, 0, 5);
    }

    /**
     * API endpoint for revenue data (for charts) - Updated with real data and period support
     */
    public function revenueData()
    {
        // Initialize admin authentication for API endpoints
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        try {
            $db = \Config\Database::connect();
            
            // Get period from query parameter, default to 7 days
            $period = $this->request->getGet('period');
            $period = in_array($period, ['7days', '30days', '90days'], true) ? $period : '7days';
            
            // Define period intervals
            $intervals = [
                '7days' => 7,
                '30days' => 30,
                '90days' => 90
            ];
            
            $days = $intervals[$period] ?? 7;
            
            // Get revenue data for the specified period (only completed/ready orders)
            $revenueData = $db->query("
                SELECT 
                    DATE(created_at) as date,
                    SUM(total_amount) as revenue
                FROM orders 
                WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
                AND created_at < CURDATE() + INTERVAL 1 DAY
                AND status IN ('completed', 'ready')
                GROUP BY DATE(created_at)
                ORDER BY date ASC
            ", [$days - 1])->getResultArray();

            // Create arrays for the specified period
            $dates = [];
            $revenues = [];
            $revenueMap = [];

            // Map existing data
            foreach ($revenueData as $data) {
                $revenueMap[$data['date']] = floatval($data['revenue']);
            }

            // Fill period with data or 0
            for ($i = $days - 1; $i >= 0; $i--) {
                $date = date('Y-m-d', strtotime("-{$i} days"));
                
                // Format date based on period
                if ($days <= 7) {
                    $dates[] = date('M j', strtotime($date)); // "Dec 25"
                } elseif ($days <= 30) {
                    $dates[] = date('M j', strtotime($date)); // "Dec 25"
                } else {
                    $dates[] = date('M j', strtotime($date)); // "Dec 25"
                }
                
                $revenues[] = $revenueMap[$date] ?? 0;
            }

            return $this->response->setJSON([
                'dates' => $dates,
                'revenues' => $revenues,
                'period' => $period,
                'success' => true
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Revenue data error: ' . $e->getMessage());
            return $this->response->setJSON([
                'error' => 'Failed to load revenue data',
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * API endpoint for order status data (for charts) - Real data
     */
    public function orderStatusData()
    {
        // Initialize admin authentication for API endpoints
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();
        
        $statusData = $db->query("
            SELECT status, COUNT(*) as count 
            FROM orders 
            WHERE status IS NOT NULL
            GROUP BY status
            HAVING count > 0
            ORDER BY 
                CASE status 
                    WHEN 'pending' THEN 1 
                    WHEN 'confirmed' THEN 2 
                    WHEN 'ready' THEN 3 
                    WHEN 'completed' THEN 4 
                    WHEN 'cancelled' THEN 5 
                END
        ")->getResultArray();

        $labels = [];
        $counts = [];
        $colors = [
            'pending' => '#ffc107',
            'confirmed' => '#17a2b8',
            'ready' => '#6f42c1',
            'completed' => '#28a745',
            'cancelled' => '#dc3545'
        ];

        $chartColors = [];
        foreach ($statusData as $data) {
            $labels[] = ucfirst($data['status']);
            $counts[] = intval($data['count']);
            $chartColors[] = $colors[$data['status']] ?? '#6c757d';
        }

        return $this->response->setJSON([
            'labels' => $labels,
            'data' => $counts,
            'backgroundColor' => $chartColors
        ]);
    }

    /**
     * API endpoint for real-time quick stats - Enhanced
     */
    public function getQuickStats()
    {
        // Initialize admin authentication for API endpoints
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $stats = $this->getDashboardStats();
        return $this->response->setJSON([
            'success' => true,
            'todays_orders' => $stats['todays_orders'],
            'today_orders' => $stats['todays_orders'], // Compatibility with existing consumers.
            'todays_revenue' => $stats['todays_revenue'],
            'total_revenue' => $stats['total_revenue'],
            'orders_growth' => $stats['orders_growth'],
            'revenue_growth' => $stats['revenue_growth'],
            'total_vehicle_passes' => $stats['total_vehicle_passes'],
            'pending_vehicle_passes' => $stats['pending_vehicle_passes'],
            'total_students' => $stats['total_students'],
            'new_students_month' => $stats['new_students_month'],
            'pending_orders' => $stats['pending_orders'],
            'low_stock' => $stats['low_stock_count'],
            'timestamp' => date('H:i:s')
        ]);
    }

    /**
     * API endpoint for notification counts (for badges) - Enhanced
     */
    public function notificationCounts()
    {
        // Initialize admin authentication for API endpoints
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();
        
        // Pending orders needing attention
        $pendingOrders = $db->query("
            SELECT COUNT(*) as count 
            FROM orders 
            WHERE status = 'pending'
        ")->getRow()->count ?? 0;
        
        // Critical stock issues (out of stock or very low)
        $criticalStock = $db->query("
            SELECT COUNT(*) as count 
            FROM products 
            WHERE stock <= 5 AND status = 'active'
        ")->getRow()->count ?? 0;
        
        // Orders ready for pickup
        $readyOrders = $db->query("
            SELECT COUNT(*) as count 
            FROM orders 
            WHERE status = 'ready'
        ")->getRow()->count ?? 0;
        
        // New orders in last 10 minutes
        $newOrders = $db->query("
            SELECT COUNT(*) as count 
            FROM orders 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
            AND status = 'pending'
        ")->getRow()->count ?? 0;
        
        $totalAlerts = $pendingOrders + $criticalStock + $readyOrders + $newOrders;
        
        return $this->response->setJSON([
            'success' => true,
            'pending_orders' => (int)$pendingOrders,
            'critical_stock' => (int)$criticalStock,
            'ready_orders' => (int)$readyOrders,
            'new_orders' => (int)$newOrders,
            'total_alerts' => (int)$totalAlerts,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * Get sales summary for specific period
     */
    public function salesSummary($period = '7days')
    {
        // Initialize admin authentication for API endpoints
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();
        
        // Define period intervals
        $intervals = [
            '7days' => 7,
            '30days' => 30,
            '90days' => 90
        ];
        
        $days = $intervals[$period] ?? 7;
        
        $salesData = $db->query("
            SELECT 
                DATE(created_at) as sale_date,
                COUNT(*) as orders_count,
                SUM(total_amount) as daily_revenue,
                COUNT(DISTINCT student_id) as unique_customers
            FROM orders 
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL {$days} DAY)
            AND status IN ('completed', 'ready')
            GROUP BY DATE(created_at)
            ORDER BY sale_date ASC
        ")->getResultArray();

        return $this->response->setJSON([
            'period' => $period,
            'sales_data' => $salesData
        ]);
    }

    /**
     * API endpoint for detailed order information (for modal) - Enhanced
     */
    public function orderDetails($orderId)
    {
        // Initialize admin authentication for API endpoints
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        try {
            $db = \Config\Database::connect();
            
            // Get comprehensive order information with student details
            $orderQuery = "
                SELECT 
                    o.*,
                    sp.name as student_name,
                    sa.email as student_email,
                    sp.student_id_number,
                    sp.program,
                    sp.college,
                    sp.phone as student_phone,
                    sp.address as student_address,
                    sp.profile_photo,
                    sp.google_photo,
                    sa.created_at as student_registered_at,
                    sa.last_login,
                    admin.username as verified_by_admin
                FROM orders o
                LEFT JOIN students_auth sa ON o.student_id = sa.id
                LEFT JOIN student_profiles sp ON sa.id = sp.student_id
                LEFT JOIN admins admin ON o.admin_verified_by = admin.id
                WHERE o.id = ?
            ";
            
            $order = $db->query($orderQuery, [$orderId])->getRow();
            
            if (!$order) {
                return $this->response->setJSON(['error' => 'Order not found']);
            }
            
            // Get order items with product details
            $itemsQuery = "
                SELECT 
                    oi.*,
                    p.name as product_name,
                    p.description as product_description,
                    p.category_id,
                    c.name as category_name,
                    p.stock as current_stock,
                    (oi.quantity * oi.price) as item_total,
                    admin_verified.username as item_verified_by
                FROM order_items oi
                LEFT JOIN products p ON oi.product_id = p.id
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN admins admin_verified ON oi.admin_verified_by = admin_verified.id
                WHERE oi.order_id = ?
                ORDER BY oi.id ASC
            ";
            
            $orderItems = $db->query($itemsQuery, [$orderId])->getResultArray();
            
            // Calculate order summary
            $summary = [
                'subtotal' => array_sum(array_column($orderItems, 'item_total')),
                'total_items' => count($orderItems),
                'total_quantity' => array_sum(array_column($orderItems, 'quantity')),
                'verified_items' => count(array_filter($orderItems, function($item) {
                    return !empty($item['admin_verified_at']);
                })),
                'pending_items' => count(array_filter($orderItems, function($item) {
                    return empty($item['admin_verified_at']);
                }))
            ];
            
            // Format dates and add helpful data
            $orderData = (array)$order;
            $orderData['formatted_created_at'] = date('F j, Y \\a\\t g:i A', strtotime($order->created_at));
            $orderData['formatted_updated_at'] = date('F j, Y \\a\\t g:i A', strtotime($order->updated_at));
            $orderData['time_ago'] = $this->timeAgo($order->created_at);
            
            if ($order->qr_expires_at) {
                $orderData['qr_expired'] = strtotime($order->qr_expires_at) < time();
                $orderData['formatted_qr_expires_at'] = date('F j, Y \\a\\t g:i A', strtotime($order->qr_expires_at));
            }
            
            if ($order->cancelled_at) {
                $orderData['formatted_cancelled_at'] = date('F j, Y \\a\\t g:i A', strtotime($order->cancelled_at));
            }
            
            if ($order->admin_verified_at) {
                $orderData['formatted_admin_verified_at'] = date('F j, Y \\a\\t g:i A', strtotime($order->admin_verified_at));
            }
            
            if ($order->student_registered_at) {
                $orderData['student_member_since'] = date('F j, Y', strtotime($order->student_registered_at));
            }
            
            if ($order->last_login) {
                $orderData['student_last_seen'] = $this->timeAgo($order->last_login);
            }
            
            // Format order items
            foreach ($orderItems as &$item) {
                $item['formatted_created_at'] = date('F j, Y \\a\\t g:i A', strtotime($item['created_at']));
                $item['formatted_price'] = number_format($item['price'], 2);
                $item['formatted_item_total'] = number_format($item['item_total'], 2);
                
                if ($item['admin_verified_at']) {
                    $item['formatted_admin_verified_at'] = date('F j, Y \\a\\t g:i A', strtotime($item['admin_verified_at']));
                }
                
                if ($item['qr_expires_at']) {
                    $item['qr_expired'] = strtotime($item['qr_expires_at']) < time();
                    $item['formatted_qr_expires_at'] = date('F j, Y \\a\\t g:i A', strtotime($item['qr_expires_at']));
                }
                
                $item['status_color'] = $this->getItemStatusColor($item['status']);
            }
            
            return $this->response->setJSON([
                'success' => true,
                'order' => $orderData,
                'items' => $orderItems,
                'summary' => $summary
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Order details error: ' . $e->getMessage());
            return $this->response->setJSON([
                'error' => 'Failed to load order details',
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Helper function to get status colors
     */
    private function getStatusColor($status): string
    {
        $colors = [
            'pending' => 'warning',
            'confirmed' => 'info',
            'ready' => 'primary',
            'completed' => 'success',
            'cancelled' => 'danger'
        ];
        
        return $colors[$status] ?? 'secondary';
    }
    
    /**
     * Helper function to get item status colors
     */
    private function getItemStatusColor($status): string
    {
        $colors = [
            'pending' => 'warning',
            'verified' => 'success',
            'collected' => 'primary'
        ];
        
        return $colors[$status] ?? 'secondary';
    }
    
    /**
     * API endpoint for real-time notifications
     */
    public function notifications()
    {
        // Initialize admin authentication for API endpoints
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();
        $notifications = [];
        
        // NEW ORDERS (last 10 minutes)
        $newOrders = $db->query("
            SELECT 
                o.id,
                o.order_number,
                o.total_amount,
                o.created_at,
                sp.name as student_name
            FROM orders o
            LEFT JOIN students_auth sa ON o.student_id = sa.id
            LEFT JOIN student_profiles sp ON sa.id = sp.student_id
            WHERE o.created_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
            AND o.status = 'pending'
            ORDER BY o.created_at DESC
            LIMIT 5
        ")->getResultArray();
        
        foreach ($newOrders as $order) {
            $timeAgo = $this->timeAgo($order['created_at']);
            $notifications[] = [
                'type' => 'info',
                'title' => 'New Order Received',
                'message' => "Order #{$order['order_number']} from {$order['student_name']} - ₱" . number_format($order['total_amount'], 2),
                'time' => $timeAgo,
                'url' => base_url('admin/orders'),
                'priority' => 'high',
                'order_id' => $order['id']
            ];
        }
        
        // CRITICAL LOW STOCK (0 items)
        $outOfStock = $db->query("
            SELECT name, id FROM products 
            WHERE stock = 0 AND status = 'active'
            ORDER BY name
            LIMIT 3
        ")->getResultArray();
        
        foreach ($outOfStock as $product) {
            $notifications[] = [
                'type' => 'error',
                'title' => 'Product Out of Stock',
                'message' => "{$product['name']} is completely out of stock",
                'time' => 'Critical',
                'url' => base_url('admin/products/edit/' . $product['id']),
                'priority' => 'critical'
            ];
        }
        
        // LOW STOCK WARNINGS (1-5 items)
        $lowStock = $db->query("
            SELECT name, stock, id FROM products 
            WHERE stock BETWEEN 1 AND 5 AND status = 'active'
            ORDER BY stock ASC, name
            LIMIT 3
        ")->getResultArray();
        
        foreach ($lowStock as $product) {
            $notifications[] = [
                'type' => 'warning',
                'title' => 'Low Stock Alert',
                'message' => "{$product['name']} has only {$product['stock']} items left",
                'time' => 'Today',
                'url' => base_url('admin/products/edit/' . $product['id']),
                'priority' => 'medium'
            ];
        }
        
        // READY FOR PICKUP orders
        $readyOrders = $db->query("
            SELECT 
                o.id,
                o.order_number,
                sp.name as student_name,
                o.updated_at
            FROM orders o
            LEFT JOIN students_auth sa ON o.student_id = sa.id
            LEFT JOIN student_profiles sp ON sa.id = sp.student_id
            WHERE o.status = 'ready'
            ORDER BY o.updated_at ASC
            LIMIT 3
        ")->getResultArray();
        
        foreach ($readyOrders as $order) {
            $timeAgo = $this->timeAgo($order['updated_at']);
            $notifications[] = [
                'type' => 'success',
                'title' => 'Order Ready for Pickup',
                'message' => "Order #{$order['order_number']} for {$order['student_name']} is ready",
                'time' => $timeAgo,
                'url' => base_url('admin/orders'),
                'priority' => 'medium',
                'order_id' => $order['id']
            ];
        }
        
        // Sort by priority (critical > high > medium > low)
        usort($notifications, function($a, $b) {
            $priorities = ['critical' => 4, 'high' => 3, 'medium' => 2, 'low' => 1];
            return ($priorities[$b['priority']] ?? 1) - ($priorities[$a['priority']] ?? 1);
        });
        
        return $this->response->setJSON([
            'success' => true,
            'notifications' => array_slice($notifications, 0, 10),
            'count' => count($notifications),
            'unread_count' => count(array_filter($notifications, function($n) {
                return in_array($n['priority'], ['critical', 'high']);
            })),
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * API endpoint for real-time recent orders (for dashboard table)
     */
    public function getRecentOrdersData()
    {
        // Initialize admin authentication for API endpoints
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        helper('photo');
        $db = \Config\Database::connect();
        
        $orders = $db->query("
            SELECT 
                o.id,
                o.order_number,
                o.total_amount,
                o.status,
                o.created_at,
                sa.id as student_id,
                sp.name as student_name,
                sp.student_id_number as student_number,
                sa.email as student_email,
                sp.profile_photo,
                sp.photo,
                sp.google_photo,
                sa.google_id
            FROM orders o
            LEFT JOIN students_auth sa ON o.student_id = sa.id
            LEFT JOIN student_profiles sp ON sa.id = sp.student_id
            ORDER BY o.created_at DESC
            LIMIT 10
        ")->getResultArray();

        // Format the data
        foreach ($orders as &$order) {
            $order['status_color'] = $this->getStatusColor($order['status']);
            $order['formatted_date'] = date('M j, Y g:i A', strtotime($order['created_at']));
            $order['formatted_amount'] = number_format($order['total_amount'], 2);
            $order['time_ago'] = $this->timeAgo($order['created_at']);
            
            // Add student photo URL using photo helper
            if ($order['student_name']) {
                $studentData = [
                    'id' => $order['student_id'],
                    'name' => $order['student_name'],
                    'email' => $order['student_email'],
                    'profile_photo' => $order['profile_photo'],
                    'photo' => $order['photo'] ?? null,
                    'google_photo' => $order['google_photo'] ?? null,
                    'google_id' => $order['google_id']
                ];
                $order['student_photo_url'] = getStudentPhoto($studentData);
            } else {
                $order['student_photo_url'] = generateAvatar('Unknown', '', 80);
            }
        }
        
        return $this->response->setJSON([
            'success' => true,
            'orders' => $orders,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * API endpoint for profit analytics data - DISABLED (cost_price column removed)
     */
    public function profitAnalytics()
    {
        // Initialize admin authentication for API endpoints
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        // Return empty data since cost_price column was removed
        return $this->response->setJSON([
            'success' => true,
            'profit_trends' => [],
            'top_profitable_products' => [],
            'profit_by_category' => [],
            'message' => 'Profit analytics disabled - cost tracking not available'
        ]);
    }

    /**
     * API endpoint for cost analysis data - DISABLED (cost_price column removed)
     */
    public function costAnalysis()
    {
        // Initialize admin authentication for API endpoints
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();
        
        // Get products (all products since no cost data available)
        $productsNoCost = $db->query("
            SELECT 
                p.id,
                p.name,
                p.price,
                p.stock,
                c.name as category_name,
                COALESCE(SUM(oi.quantity), 0) as units_sold
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN order_items oi ON p.id = oi.product_id
            LEFT JOIN orders o ON oi.order_id = o.id AND o.status IN ('completed', 'ready')
            WHERE p.status = 'active'
            GROUP BY p.id
            ORDER BY units_sold DESC, p.name ASC
        ")->getResultArray();

        // Get simplified cost distribution
        $costDistribution = [[
            'profit_category' => 'No Cost Data Available',
            'product_count' => count($productsNoCost),
            'total_stock_units' => array_sum(array_column($productsNoCost, 'stock')),
            'inventory_value' => array_sum(array_map(function($p) { return $p['stock'] * $p['price']; }, $productsNoCost))
        ]];

        // Get inventory summary without cost data
        $inventorySummary = $db->query("
            SELECT 
                COUNT(*) as total_products,
                0 as products_with_cost,
                SUM(stock * price) as total_inventory_value,
                0 as total_inventory_cost,
                0 as potential_inventory_profit
            FROM products 
            WHERE status = 'active'
        ")->getRow();

        return $this->response->setJSON([
            'success' => true,
            'products_no_cost' => $productsNoCost,
            'cost_distribution' => $costDistribution,
            'inventory_summary' => [
                'total_products' => (int)$inventorySummary->total_products,
                'products_with_cost' => 0,
                'products_without_cost' => (int)$inventorySummary->total_products,
                'cost_data_percentage' => 0,
                'total_inventory_value' => floatval($inventorySummary->total_inventory_value ?? 0),
                'total_inventory_cost' => 0,
                'potential_inventory_profit' => 0,
                'formatted_inventory_value' => number_format($inventorySummary->total_inventory_value ?? 0, 2),
                'formatted_inventory_cost' => '0.00',
                'formatted_potential_profit' => '0.00'
            ],
            'message' => 'Cost analysis disabled - cost tracking not available'
        ]);
    }

    /**
     * API endpoint for recent activity data
     */
    public function getRecentActivity()
    {
        // Initialize admin authentication for API endpoints
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();
        $activities = [];
        
        // Recent orders (last 2 hours)
        $recentOrders = $db->query("
            SELECT 
                o.id,
                o.order_number,
                o.status,
                o.total_amount,
                o.created_at,
                sp.name as student_name
            FROM orders o
            LEFT JOIN students_auth sa ON o.student_id = sa.id
            LEFT JOIN student_profiles sp ON sa.id = sp.student_id
            WHERE o.created_at >= DATE_SUB(NOW(), INTERVAL 2 HOUR)
            ORDER BY o.created_at DESC
            LIMIT 5
        ")->getResultArray();
        
        foreach ($recentOrders as $order) {
            $activities[] = [
                'type' => 'info',
                'icon' => 'icon-bag',
                'title' => 'New Order Received',
                'description' => "Order #{$order['order_number']} from {$order['student_name']} - ₱" . number_format($order['total_amount'], 2),
                'time' => $this->timeAgo($order['created_at']),
                'timestamp' => $order['created_at']
            ];
        }
        
        // Recent vehicle pass applications (last 24 hours)
        $recentVehiclePasses = $db->query("
            SELECT 
                vp.id,
                vp.application_number,
                vp.status,
                vp.created_at,
                sp.name as student_name,
                vp.vehicle_make,
                vp.vehicle_model
            FROM vehicle_passes vp
            LEFT JOIN students_auth sa ON vp.student_id = sa.id
            LEFT JOIN student_profiles sp ON sa.id = sp.student_id
            WHERE vp.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ORDER BY vp.created_at DESC
            LIMIT 3
        ")->getResultArray();
        
        foreach ($recentVehiclePasses as $pass) {
            $activities[] = [
                'type' => 'warning',
                'icon' => 'fa fa-car',
                'title' => 'Vehicle Pass Application',
                'description' => "{$pass['student_name']} applied for {$pass['vehicle_make']} {$pass['vehicle_model']} pass",
                'time' => $this->timeAgo($pass['created_at']),
                'timestamp' => $pass['created_at']
            ];
        }
        
        // Recent status changes (last 6 hours)
        $recentStatusChanges = $db->query("
            SELECT 
                o.id,
                o.order_number,
                o.status,
                o.updated_at,
                sp.name as student_name
            FROM orders o
            LEFT JOIN students_auth sa ON o.student_id = sa.id
            LEFT JOIN student_profiles sp ON sa.id = sp.student_id
            WHERE o.updated_at >= DATE_SUB(NOW(), INTERVAL 6 HOUR)
            AND o.status IN ('confirmed', 'ready', 'completed')
            ORDER BY o.updated_at DESC
            LIMIT 3
        ")->getResultArray();
        
        foreach ($recentStatusChanges as $change) {
            $statusInfo = [
                'confirmed' => ['type' => 'info', 'action' => 'confirmed'],
                'ready' => ['type' => 'primary', 'action' => 'marked ready'],
                'completed' => ['type' => 'success', 'action' => 'completed']
            ];
            
            $info = $statusInfo[$change['status']] ?? ['type' => 'secondary', 'action' => 'updated'];
            
            $activities[] = [
                'type' => $info['type'],
                'icon' => 'icon-check-circle',
                'title' => 'Order Status Updated',
                'description' => "Order #{$change['order_number']} {$info['action']} for {$change['student_name']}",
                'time' => $this->timeAgo($change['updated_at']),
                'timestamp' => $change['updated_at']
            ];
        }
        
        // Recent new students (last 7 days)
        $newStudents = $db->query("
            SELECT 
                sa.id,
                sa.email,
                sa.created_at,
                sp.name,
                sp.student_id_number
            FROM students_auth sa
            LEFT JOIN student_profiles sp ON sa.id = sp.student_id
            WHERE sa.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            ORDER BY sa.created_at DESC
            LIMIT 2
        ")->getResultArray();
        
        foreach ($newStudents as $student) {
            $activities[] = [
                'type' => 'success',
                'icon' => 'icon-user-plus',
                'title' => 'New Student Registration',
                'description' => ($student['name'] ?: 'New student')
                    . (!empty($student['student_id_number']) ? " ({$student['student_id_number']})" : '')
                    . ' registered',
                'time' => $this->timeAgo($student['created_at']),
                'timestamp' => $student['created_at']
            ];
        }
        
        // Sort activities by timestamp (newest first)
        usort($activities, function($a, $b) {
            return strtotime($b['timestamp']) - strtotime($a['timestamp']);
        });
        
        return $this->response->setJSON([
            'success' => true,
            'activities' => array_slice($activities, 0, 8),
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }

    private function timeAgo($datetime): string
    {
        $time = time() - strtotime($datetime);
        
        if ($time < 60) {
            return 'Just now';
        } elseif ($time < 3600) {
            $minutes = floor($time / 60);
            return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
        } elseif ($time < 86400) {
            $hours = floor($time / 3600);
            return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
        } elseif ($time < 2592000) {
            $days = floor($time / 86400);
            return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
        } elseif ($time < 31536000) {
            $months = floor($time / 2592000);
            return $months . ' month' . ($months > 1 ? 's' : '') . ' ago';
        } else {
            $years = floor($time / 31536000);
            return $years . ' year' . ($years > 1 ? 's' : '') . ' ago';
        }
    }
}