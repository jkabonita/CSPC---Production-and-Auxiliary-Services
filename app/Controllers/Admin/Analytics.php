<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\OrderModel;
use App\Models\OrderItemModel;
use App\Models\ProductModel;
use App\Models\StudentModel;
use App\Models\AdminModel;

class Analytics extends BaseController
{
    protected $session;
    protected $orderModel;
    protected $orderItemModel;
    protected $productModel;
    protected $studentModel;
    protected $adminModel;

    public function __construct()
    {
        $this->session = session();
        $this->orderModel = new OrderModel();
        $this->orderItemModel = new OrderItemModel();
        $this->productModel = new ProductModel();
        $this->studentModel = new StudentModel();
        $this->adminModel = new AdminModel();
    }

    /**
     * Analytics dashboard
     */
    public function index()
    {
        if (!$this->isAdminLoggedIn()) {
            return redirect()->to('/admin/login');
        }

        $adminId = $this->session->get('admin_id');
        $admin = $this->adminModel->find($adminId);

        $data = [
            'title' => 'Analytics Dashboard - PRODAXSYS',
            'page' => 'analytics',
            'admin' => $admin
        ];

        return view('admin/analytics/index', $data);
    }

    /**
     * Real-time analytics data API
     */
    public function realtimeData()
    {
        if (!$this->isAdminLoggedIn()) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();

        // Today's metrics
        $today = date('Y-m-d');
        $todayMetrics = $db->query("
            SELECT 
                COUNT(CASE WHEN status != 'cancelled' THEN 1 END) as orders_today,
                SUM(CASE WHEN status != 'cancelled' THEN total_amount ELSE 0 END) as revenue_today,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_orders,
                COUNT(CASE WHEN qr_scanned = 1 THEN 1 END) as qr_scanned_today
            FROM orders 
            WHERE DATE(created_at) = ?
        ", [$today])->getRowArray();

        // This hour's activity
        $currentHour = date('Y-m-d H:00:00');
        $hourlyActivity = $db->query("
            SELECT 
                COUNT(*) as orders_this_hour,
                SUM(total_amount) as revenue_this_hour
            FROM orders 
            WHERE created_at >= ? AND status != 'cancelled'
        ", [$currentHour])->getRowArray();

        // Recent activities (last 24 hours)
        $recentActivities = $db->query("
            SELECT 
                'order' as type,
                o.order_number as reference,
                CONCAT(s.name, ' placed order #', o.order_number) as description,
                o.total_amount as amount,
                o.created_at as timestamp
            FROM orders o
            LEFT JOIN students s ON s.id = o.student_id
            WHERE o.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ORDER BY o.created_at DESC
            LIMIT 10
        ")->getResultArray();

        // Active users (students who made orders in last 7 days)
        $activeUsers = $db->query("
            SELECT COUNT(DISTINCT student_id) as count
            FROM orders 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        ")->getRowArray()['count'];

        return $this->response->setJSON([
            'today_metrics' => $todayMetrics,
            'hourly_activity' => $hourlyActivity,
            'recent_activities' => $recentActivities,
            'active_users' => $activeUsers,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * Sales trends data
     */
    public function salesTrends()
    {
        if (!$this->isAdminLoggedIn()) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        $period = $this->request->getGet('period') ?: 'week';
        $db = \Config\Database::connect();

        $data = [];

        switch ($period) {
            case 'today':
                // Hourly data for today
                $data = $db->query("
                    SELECT 
                        HOUR(created_at) as hour,
                        COUNT(*) as orders,
                        SUM(CASE WHEN status != 'cancelled' THEN total_amount ELSE 0 END) as revenue
                    FROM orders 
                    WHERE DATE(created_at) = CURDATE()
                    GROUP BY HOUR(created_at)
                    ORDER BY hour ASC
                ")->getResultArray();
                break;

            case 'week':
                // Daily data for last 7 days
                $data = $db->query("
                    SELECT 
                        DATE(created_at) as date,
                        DAYNAME(created_at) as day_name,
                        COUNT(*) as orders,
                        SUM(CASE WHEN status != 'cancelled' THEN total_amount ELSE 0 END) as revenue
                    FROM orders 
                    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                    GROUP BY DATE(created_at)
                    ORDER BY date ASC
                ")->getResultArray();
                break;

            case 'month':
                // Daily data for last 30 days
                $data = $db->query("
                    SELECT 
                        DATE(created_at) as date,
                        COUNT(*) as orders,
                        SUM(CASE WHEN status != 'cancelled' THEN total_amount ELSE 0 END) as revenue
                    FROM orders 
                    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                    GROUP BY DATE(created_at)
                    ORDER BY date ASC
                ")->getResultArray();
                break;

            case 'year':
                // Monthly data for last 12 months
                $data = $db->query("
                    SELECT 
                        DATE_FORMAT(created_at, '%Y-%m') as month,
                        MONTHNAME(created_at) as month_name,
                        COUNT(*) as orders,
                        SUM(CASE WHEN status != 'cancelled' THEN total_amount ELSE 0 END) as revenue
                    FROM orders 
                    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                    ORDER BY month ASC
                ")->getResultArray();
                break;
        }

        return $this->response->setJSON([
            'period' => $period,
            'data' => $data
        ]);
    }

    /**
     * Product analytics data
     */
    public function productAnalytics()
    {
        if (!$this->isAdminLoggedIn()) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();

        // Top selling products
        $topSelling = $db->query("
            SELECT 
                p.name,
                p.price,
                p.cost_price,
                SUM(oi.quantity) as quantity_sold,
                SUM(oi.quantity * oi.price) as revenue,
                SUM(oi.quantity * (oi.price - COALESCE(p.cost_price, 0))) as profit
            FROM order_items oi
            JOIN products p ON p.id = oi.product_id
            JOIN orders o ON o.id = oi.order_id
            WHERE o.status != 'cancelled'
            AND o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY oi.product_id
            ORDER BY quantity_sold DESC
            LIMIT 10
        ")->getResultArray();

        // Category performance
        $categoryPerformance = $db->query("
            SELECT 
                c.name as category,
                COUNT(DISTINCT p.id) as product_count,
                SUM(oi.quantity) as quantity_sold,
                SUM(oi.quantity * oi.price) as revenue
            FROM categories c
            LEFT JOIN products p ON p.category_id = c.id
            LEFT JOIN order_items oi ON oi.product_id = p.id
            LEFT JOIN orders o ON o.id = oi.order_id AND o.status != 'cancelled'
            WHERE o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY c.id
            ORDER BY revenue DESC
        ")->getResultArray();

        // Stock alerts
        $stockAlerts = $db->query("
            SELECT 
                p.name,
                p.stock,
                c.name as category,
                COALESCE(AVG(daily_sales.daily_quantity), 0) as avg_daily_sales,
                CASE 
                    WHEN COALESCE(AVG(daily_sales.daily_quantity), 0) > 0 
                    THEN ROUND(p.stock / AVG(daily_sales.daily_quantity), 1)
                    ELSE 999 
                END as days_of_stock
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            LEFT JOIN (
                SELECT 
                    oi.product_id,
                    DATE(o.created_at) as sale_date,
                    SUM(oi.quantity) as daily_quantity
                FROM order_items oi
                JOIN orders o ON o.id = oi.order_id
                WHERE o.status != 'cancelled' 
                AND o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                GROUP BY oi.product_id, DATE(o.created_at)
            ) daily_sales ON daily_sales.product_id = p.id
            WHERE p.status = 'active' AND p.stock <= 20
            GROUP BY p.id
            ORDER BY days_of_stock ASC
        ")->getResultArray();

        return $this->response->setJSON([
            'top_selling' => $topSelling,
            'category_performance' => $categoryPerformance,
            'stock_alerts' => $stockAlerts
        ]);
    }

    /**
     * Customer analytics data
     */
    public function customerAnalytics()
    {
        if (!$this->isAdminLoggedIn()) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();

        // Customer segments
        $customerSegments = $db->query("
            SELECT 
                CASE 
                    WHEN customer_stats.total_spent >= 5000 THEN 'VIP'
                    WHEN customer_stats.total_spent >= 2000 THEN 'Premium'
                    WHEN customer_stats.total_spent >= 500 THEN 'Regular'
                    ELSE 'New'
                END as segment,
                COUNT(*) as customer_count,
                AVG(customer_stats.total_spent) as avg_spent,
                SUM(customer_stats.total_spent) as total_revenue
            FROM (
                SELECT 
                    s.id,
                    SUM(CASE WHEN o.status != 'cancelled' THEN o.total_amount ELSE 0 END) as total_spent
                FROM students s
                LEFT JOIN orders o ON o.student_id = s.id
                GROUP BY s.id
            ) customer_stats
            GROUP BY segment
            ORDER BY avg_spent DESC
        ")->getResultArray();

        // New vs returning customers
        $customerTypes = $db->query("
            SELECT 
                DATE(o.created_at) as date,
                COUNT(DISTINCT CASE WHEN customer_orders.order_count = 1 THEN o.student_id END) as new_customers,
                COUNT(DISTINCT CASE WHEN customer_orders.order_count > 1 THEN o.student_id END) as returning_customers
            FROM orders o
            JOIN (
                SELECT student_id, COUNT(*) as order_count
                FROM orders
                WHERE status != 'cancelled'
                GROUP BY student_id
            ) customer_orders ON customer_orders.student_id = o.student_id
            WHERE o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            AND o.status != 'cancelled'
            GROUP BY DATE(o.created_at)
            ORDER BY date ASC
        ")->getResultArray();

        // Customer lifetime value
        $customerLTV = $db->query("
            SELECT 
                s.name,
                s.email,
                COUNT(o.id) as order_count,
                SUM(CASE WHEN o.status != 'cancelled' THEN o.total_amount ELSE 0 END) as lifetime_value,
                AVG(CASE WHEN o.status != 'cancelled' THEN o.total_amount ELSE NULL END) as avg_order_value,
                MAX(o.created_at) as last_order_date,
                DATEDIFF(NOW(), MAX(o.created_at)) as days_since_last_order
            FROM students s
            LEFT JOIN orders o ON o.student_id = s.id
            GROUP BY s.id
            HAVING lifetime_value > 0
            ORDER BY lifetime_value DESC
            LIMIT 20
        ")->getResultArray();

        return $this->response->setJSON([
            'customer_segments' => $customerSegments,
            'customer_types' => $customerTypes,
            'customer_ltv' => $customerLTV
        ]);
    }

    /**
     * Financial analytics data
     */
    public function financialAnalytics()
    {
        if (!$this->isAdminLoggedIn()) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();

        // Revenue vs costs
        $financialOverview = $db->query("
            SELECT 
                DATE_FORMAT(o.created_at, '%Y-%m') as month,
                SUM(CASE WHEN o.status != 'cancelled' THEN o.total_amount ELSE 0 END) as revenue,
                SUM(CASE WHEN o.status != 'cancelled' THEN oi.quantity * COALESCE(p.cost_price, 0) ELSE 0 END) as costs,
                SUM(CASE WHEN o.status != 'cancelled' THEN oi.quantity * (oi.price - COALESCE(p.cost_price, 0)) ELSE 0 END) as profit
            FROM orders o
            LEFT JOIN order_items oi ON oi.order_id = o.id
            LEFT JOIN products p ON p.id = oi.product_id
            WHERE o.created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
            GROUP BY DATE_FORMAT(o.created_at, '%Y-%m')
            ORDER BY month ASC
        ")->getResultArray();

        // Profit margins by product
        $profitMargins = $db->query("
            SELECT 
                p.name,
                p.price,
                p.cost_price,
                SUM(oi.quantity) as quantity_sold,
                SUM(oi.quantity * oi.price) as revenue,
                SUM(oi.quantity * COALESCE(p.cost_price, 0)) as total_cost,
                CASE 
                    WHEN SUM(oi.quantity * oi.price) > 0 
                    THEN ROUND((SUM(oi.quantity * (oi.price - COALESCE(p.cost_price, 0))) / SUM(oi.quantity * oi.price)) * 100, 2)
                    ELSE 0 
                END as profit_margin_percent
            FROM order_items oi
            JOIN products p ON p.id = oi.product_id
            JOIN orders o ON o.id = oi.order_id
            WHERE o.status != 'cancelled'
            AND o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY oi.product_id
            HAVING quantity_sold > 0
            ORDER BY profit_margin_percent DESC
            LIMIT 15
        ")->getResultArray();

        // Payment method trends
        $paymentTrends = $db->query("
            SELECT 
                payment_method,
                COUNT(*) as transaction_count,
                SUM(total_amount) as total_amount,
                AVG(total_amount) as avg_transaction_value
            FROM orders
            WHERE status != 'cancelled'
            AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY payment_method
            ORDER BY total_amount DESC
        ")->getResultArray();

        return $this->response->setJSON([
            'financial_overview' => $financialOverview,
            'profit_margins' => $profitMargins,
            'payment_trends' => $paymentTrends
        ]);
    }

    /**
     * Performance metrics data
     */
    public function performanceMetrics()
    {
        if (!$this->isAdminLoggedIn()) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();

        // Order fulfillment metrics
        $fulfillmentMetrics = $db->query("
            SELECT 
                AVG(CASE WHEN status = 'completed' THEN TIMESTAMPDIFF(HOUR, created_at, admin_verified_at) END) as avg_fulfillment_hours,
                COUNT(CASE WHEN status = 'completed' AND TIMESTAMPDIFF(HOUR, created_at, admin_verified_at) <= 24 THEN 1 END) as orders_fulfilled_24h,
                COUNT(CASE WHEN status = 'completed' THEN 1 END) as total_completed_orders,
                COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as total_cancelled_orders,
                ROUND((COUNT(CASE WHEN status = 'completed' THEN 1 END) / COUNT(*)) * 100, 2) as completion_rate
            FROM orders
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ")->getRowArray();

        // QR code usage metrics
        $qrMetrics = $db->query("
            SELECT 
                COUNT(CASE WHEN qr_code IS NOT NULL THEN 1 END) as orders_with_qr,
                COUNT(CASE WHEN qr_scanned = 1 THEN 1 END) as qr_codes_scanned,
                COUNT(CASE WHEN qr_expires_at < NOW() AND qr_scanned = 0 THEN 1 END) as expired_qr_codes,
                AVG(CASE WHEN qr_scanned = 1 THEN TIMESTAMPDIFF(MINUTE, created_at, qr_scanned_at) END) as avg_scan_time_minutes
            FROM orders
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ")->getRowArray();

        // System performance indicators
        $systemMetrics = [
            'database_size' => $this->getDatabaseSize(),
            'total_products' => $this->productModel->countAll(),
            'active_students' => $this->studentModel->where('status', 'active')->countAllResults(),
            'storage_usage' => $this->getStorageUsage()
        ];

        return $this->response->setJSON([
            'fulfillment_metrics' => $fulfillmentMetrics,
            'qr_metrics' => $qrMetrics,
            'system_metrics' => $systemMetrics
        ]);
    }

    /**
     * Predictive analytics data
     */
    public function predictiveAnalytics()
    {
        if (!$this->isAdminLoggedIn()) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();

        // Sales forecast based on historical trends
        $salesForecast = $this->generateSalesForecast();

        // Inventory predictions
        $inventoryPredictions = $db->query("
            SELECT 
                p.name,
                p.stock,
                COALESCE(AVG(daily_sales.daily_quantity), 0) as avg_daily_sales,
                CASE 
                    WHEN COALESCE(AVG(daily_sales.daily_quantity), 0) > 0 
                    THEN ROUND(p.stock / AVG(daily_sales.daily_quantity), 1)
                    ELSE 999 
                END as estimated_days_remaining,
                CASE 
                    WHEN COALESCE(AVG(daily_sales.daily_quantity), 0) > 0 AND p.stock / AVG(daily_sales.daily_quantity) <= 7
                    THEN 'Critical'
                    WHEN COALESCE(AVG(daily_sales.daily_quantity), 0) > 0 AND p.stock / AVG(daily_sales.daily_quantity) <= 14
                    THEN 'Low'
                    ELSE 'Good'
                END as stock_status
            FROM products p
            LEFT JOIN (
                SELECT 
                    oi.product_id,
                    DATE(o.created_at) as sale_date,
                    SUM(oi.quantity) as daily_quantity
                FROM order_items oi
                JOIN orders o ON o.id = oi.order_id
                WHERE o.status != 'cancelled' 
                AND o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                GROUP BY oi.product_id, DATE(o.created_at)
            ) daily_sales ON daily_sales.product_id = p.id
            WHERE p.status = 'active'
            GROUP BY p.id
            ORDER BY estimated_days_remaining ASC
            LIMIT 20
        ")->getResultArray();

        // Customer behavior predictions
        $customerPredictions = $db->query("
            SELECT 
                s.name,
                s.email,
                customer_stats.last_order_date,
                customer_stats.avg_days_between_orders,
                customer_stats.total_orders,
                CASE 
                    WHEN DATEDIFF(NOW(), customer_stats.last_order_date) > (customer_stats.avg_days_between_orders * 1.5)
                    THEN 'At Risk'
                    WHEN DATEDIFF(NOW(), customer_stats.last_order_date) > customer_stats.avg_days_between_orders
                    THEN 'Due'
                    ELSE 'Active'
                END as status
            FROM students s
            JOIN (
                SELECT 
                    student_id,
                    MAX(created_at) as last_order_date,
                    COUNT(*) as total_orders,
                    AVG(DATEDIFF(created_at, LAG(created_at) OVER (PARTITION BY student_id ORDER BY created_at))) as avg_days_between_orders
                FROM orders
                WHERE status != 'cancelled'
                GROUP BY student_id
                HAVING total_orders >= 2
            ) customer_stats ON customer_stats.student_id = s.id
            ORDER BY customer_stats.last_order_date DESC
            LIMIT 50
        ")->getResultArray();

        return $this->response->setJSON([
            'sales_forecast' => $salesForecast,
            'inventory_predictions' => $inventoryPredictions,
            'customer_predictions' => $customerPredictions
        ]);
    }

    /**
     * Generate sales forecast using simple trend analysis
     */
    private function generateSalesForecast()
    {
        $db = \Config\Database::connect();

        // Get last 30 days of sales data
        $historicalData = $db->query("
            SELECT 
                DATE(created_at) as date,
                SUM(CASE WHEN status != 'cancelled' THEN total_amount ELSE 0 END) as daily_revenue
            FROM orders
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY DATE(created_at)
            ORDER BY date ASC
        ")->getResultArray();

        if (count($historicalData) < 7) {
            return ['message' => 'Insufficient data for forecasting'];
        }

        // Calculate simple moving average for next 7 days
        $recentData = array_slice($historicalData, -7);
        $avgRevenue = array_sum(array_column($recentData, 'daily_revenue')) / count($recentData);

        $forecast = [];
        for ($i = 1; $i <= 7; $i++) {
            $forecastDate = date('Y-m-d', strtotime("+{$i} days"));
            $forecast[] = [
                'date' => $forecastDate,
                'predicted_revenue' => round($avgRevenue, 2),
                'confidence' => 'Medium'
            ];
        }

        return $forecast;
    }

    /**
     * Get database size
     */
    private function getDatabaseSize()
    {
        $db = \Config\Database::connect();
        
        try {
            $result = $db->query("
                SELECT 
                    ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb
                FROM information_schema.tables 
                WHERE table_schema = DATABASE()
            ")->getRowArray();
            
            return $result['size_mb'] . ' MB';
        } catch (\Exception $e) {
            return 'Unknown';
        }
    }

    /**
     * Get storage usage (simplified)
     */
    private function getStorageUsage()
    {
        // This would typically check actual file storage
        // For now, return mock data
        return [
            'images' => '150 MB',
            'total_used' => '200 MB',
            'total_available' => '5 GB'
        ];
    }

    private function isAdminLoggedIn(): bool
    {
        return $this->session->get('admin_logged_in') && $this->session->get('admin_id');
    }
}