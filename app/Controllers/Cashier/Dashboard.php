<?php

namespace App\Controllers\Cashier;

use App\Controllers\BaseController;
use App\Models\OrderModel;
use App\Models\ProductModel;
use App\Models\StudentModel;
use App\Models\VehiclePassModel;

/**
 * Cashier Dashboard Controller
 * 
 * Based on requirements:
 * - CASHIER MONITORING: View payment statuses, purchase history, student names
 * - CANNOT scan QR codes (admin-only function)
 * - CANNOT edit inventory (admin-only function) 
 * - CANNOT update order status (admin-only function)
 * 
 * Primary Functions:
 * 1. Information of buyer for official receipt
 * 2. Summarized list of purchased products, amount, qty
 */
class Dashboard extends BaseController
{
    protected $orderModel;
    protected $productModel;
    protected $studentModel;
    protected $vehiclePassModel;

    public function __construct()
    {
        $this->orderModel = new OrderModel();
        $this->productModel = new ProductModel();
        $this->studentModel = new StudentModel();
        $this->vehiclePassModel = new VehiclePassModel();
    }

    public function index()
    {
        // Check if cashier is logged in
        if (!$this->isCashierLoggedIn()) {
            return redirect()->to('/cashier/login');
        }

        // Auto-expire any orders/passes with expired QR codes (on-the-fly validation)
        $this->orderModel->checkAndExpireOrders();
        $this->vehiclePassModel->runAllExpirationChecks();

        $type = $this->request->getGet('type') ?? 'all'; // all, orders, vehicle_passes
        $status = $this->request->getGet('status') ?? 'all';
        $date = $this->request->getGet('date') ?? '';
        $search = $this->request->getGet('search') ?? '';

        $data = [
            'title' => 'Cashier Dashboard - All Transactions',
            'cashier' => $this->getCashierInfo(),
            'stats' => $this->getAllTransactionStats(),
            'transactions' => $this->getAllProductTransactions($status, $date, $search),
            'vehiclePasses' => $this->getAllVehiclePasses($status === 'awaiting_or' ? 'pending' : $status, $date, $search, 50),
            'currentType' => $type,
            'currentStatus' => $status,
            'currentDate' => $date,
            'currentSearch' => $search
        ];

        return view('cashier/dashboard/index', $data);
    }

    public function purchaseHistory()
    {
        if (!$this->isCashierLoggedIn()) {
            return redirect()->to('/cashier/login');
        }

        $search = $this->request->getGet('search') ?? '';
        $dateFilter = $this->request->getGet('date') ?? '';
        
        $data = [
            'title' => 'Purchase History - View Only',
            'cashier' => $this->getCashierInfo(),
            'orders' => $this->getPurchaseHistory($search, $dateFilter),
            'currentSearch' => $search,
            'currentDate' => $dateFilter
        ];

        return view('cashier/purchase_history/index', $data);
    }

    public function printReceipt($orderId)
    {
        if (!$this->isCashierLoggedIn()) {
            return redirect()->to('/cashier/login');
        }

        $order = $this->getOrderForReceipt($orderId);
        
        if (!$order) {
            return redirect()->to('/cashier/dashboard')->with('error', 'Order not found');
        }

        $data = [
            'order' => $order,
            'orderItems' => $this->getOrderItems($orderId),
            'studentInfo' => $this->getStudentInfo($order['student_id']),
            'cashier' => $this->getCashierInfo()
        ];

        return view('cashier/receipt/print_receipt', $data);
    }

    public function downloadReceiptPDF($orderId)
    {
        if (!$this->isCashierLoggedIn()) {
            return redirect()->to('/cashier/login');
        }

        $order = $this->getOrderForReceipt($orderId);
        
        if (!$order) {
            return redirect()->to('/cashier/dashboard')->with('error', 'Order not found');
        }

        $data = [
            'order' => $order,
            'orderItems' => $this->getOrderItems($orderId),
            'studentInfo' => $this->getStudentInfo($order['student_id']),
            'cashier' => $this->getCashierInfo()
        ];

        // Generate HTML from view
        $html = view('cashier/receipt/receipt_pdf_template', $data);

        // Load DOMPDF
        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        
        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('Letter', 'portrait'); // 8.5x11 inches
        $dompdf->render();

        // Output PDF for download
        $filename = 'Receipt_' . $order['order_number'] . '_' . date('Y-m-d') . '.pdf';
        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($dompdf->output());
    }

    public function printReceiptPDF($orderId)
    {
        if (!$this->isCashierLoggedIn()) {
            return redirect()->to('/cashier/login');
        }

        $order = $this->getOrderForReceipt($orderId);
        
        if (!$order) {
            return redirect()->to('/cashier/dashboard')->with('error', 'Order not found');
        }

        $data = [
            'order' => $order,
            'orderItems' => $this->getOrderItems($orderId),
            'studentInfo' => $this->getStudentInfo($order['student_id']),
            'cashier' => $this->getCashierInfo()
        ];

        // Generate HTML from view
        $html = view('cashier/receipt/receipt_pdf_template', $data);

        // Load DOMPDF
        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        
        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('Letter', 'portrait'); // 8.5x11 inches
        $dompdf->render();

        // Output PDF for inline display (print)
        $filename = 'Receipt_' . $order['order_number'] . '_' . date('Y-m-d') . '.pdf';
        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody($dompdf->output());
    }

    public function paymentStatus()
    {
        if (!$this->isCashierLoggedIn()) {
            return redirect()->to('/cashier/login');
        }

        $status = $this->request->getGet('status') ?? 'all';
        $search = $this->request->getGet('search') ?? '';
        
        $data = [
            'title' => 'Payment Status Monitoring',
            'cashier' => $this->getCashierInfo(),
            'orders' => $this->getOrdersByPaymentStatus($status, $search),
            'currentStatus' => $status,
            'currentSearch' => $search
        ];

        return view('cashier/payment_status/index', $data);
    }

    // API endpoints for real-time updates
    public function apiStats()
    {
        if (!$this->isCashierLoggedIn()) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        return $this->response->setJSON($this->getAllTransactionStats());
    }

    public function apiTransactions()
    {
        if (!$this->isCashierLoggedIn()) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        $status = $this->request->getGet('status') ?? 'all';
        $date = $this->request->getGet('date') ?? '';
        $search = $this->request->getGet('search') ?? '';

        return $this->response->setJSON($this->getAllProductTransactions($status, $date, $search));
    }

    // Private helper methods
    private function isCashierLoggedIn()
    {
        return session()->get('cashier_logged_in') && session()->get('cashier_id');
    }

    private function getCashierInfo()
    {
        $cashierId = session()->get('cashier_id');
        if (!$cashierId) return null;

        // For now, return mock data. In production, fetch from cashier table
        return [
            'id' => $cashierId,
            'name' => session()->get('cashier_name') ?? 'Cashier',
            'email' => session()->get('cashier_email') ?? 'cashier@prodaxsys.com',
            'shift_start' => session()->get('shift_start') ?? date('H:i')
        ];
    }

    private function getAllTransactionStats()
    {
        $db = \Config\Database::connect();
        
        // Total transactions (include all relevant statuses)
        $totalStats = $db->query("
            SELECT 
                COUNT(*) as count,
                COALESCE(SUM(total_amount), 0) as revenue
            FROM orders 
            WHERE status IN ('ready', 'awaiting_or', 'completed', 'pending', 'confirmed')
        ")->getRow();
        
        // Completed transactions
        $completedStats = $db->query("
            SELECT 
                COUNT(*) as count,
                COALESCE(SUM(total_amount), 0) as revenue
            FROM orders 
            WHERE status = 'completed'
        ")->getRow();
        
        // Pending transactions (includes ready and awaiting_or)
        $pendingStats = $db->query("
            SELECT 
                COUNT(*) as count,
                COALESCE(SUM(total_amount), 0) as revenue
            FROM orders 
            WHERE status IN ('ready', 'awaiting_or', 'pending', 'confirmed')
        ")->getRow();
        
        // Today's transactions (include all relevant statuses)
        $today = date('Y-m-d');
        $todayStats = $db->query("
            SELECT 
                COUNT(*) as count,
                COALESCE(SUM(total_amount), 0) as revenue
            FROM orders 
            WHERE status IN ('ready', 'awaiting_or', 'completed', 'pending', 'confirmed') 
            AND DATE(created_at) = ?
        ", [$today])->getRow();
        
        return [
            'total_transactions' => (int)($totalStats->count ?? 0),
            'total_revenue' => (float)($totalStats->revenue ?? 0),
            'completed_transactions' => (int)($completedStats->count ?? 0),
            'completed_revenue' => (float)($completedStats->revenue ?? 0),
            'pending_transactions' => (int)($pendingStats->count ?? 0),
            'pending_revenue' => (float)($pendingStats->revenue ?? 0),
            'today_transactions' => (int)($todayStats->count ?? 0),
            'today_revenue' => (float)($todayStats->revenue ?? 0)
        ];
    }

    private function getAllProductTransactions($status = 'all', $date = '', $search = '', $limit = 50)
    {
        $db = \Config\Database::connect();
        
        // Build WHERE clause
        $whereClause = "WHERE 1=1";
        $params = [];
        
        // Status filter
        if ($status !== 'all') {
            if ($status === 'pending') {
                $whereClause .= " AND o.status IN ('pending', 'paid', 'confirmed')";
            } else if ($status === 'awaiting_or') {
                // Awaiting OR# = READY orders without OR number (workflow: ready → cashier enters OR → completed)
                $whereClause .= " AND o.status IN ('ready', 'awaiting_or') AND (o.or_number IS NULL OR o.or_number = '')";
            } else {
                $whereClause .= " AND o.status = ?";
                $params[] = $status;
            }
        } else {
            // Show all statuses including ready and awaiting_or (most important for cashier)
            $whereClause .= " AND o.status IN ('ready', 'awaiting_or', 'completed', 'pending', 'confirmed')";
        }
        
        // Date filter
        if (!empty($date)) {
            $whereClause .= " AND DATE(o.created_at) = ?";
            $params[] = $date;
        }
        
        // Search filter
        if (!empty($search)) {
            $whereClause .= " AND (o.order_number LIKE ? OR o.or_number LIKE ? OR sp.name LIKE ? OR sp.student_id_number LIKE ?)";
            $searchParam = '%' . $search . '%';
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
        }
        
        // Get basic transaction data
        $transactions = $db->query("
            SELECT 
                o.id,
                o.order_number,
                o.total_amount,
                o.status,
                o.or_number,
                o.payment_completed_at,
                o.qr_scanned,
                o.created_at,
                o.updated_at,
                o.payment_method,
                o.student_id
            FROM orders o
            LEFT JOIN students_auth sa ON o.student_id = sa.id
            LEFT JOIN student_profiles sp ON sa.id = sp.student_id
            {$whereClause}
            ORDER BY o.created_at DESC
            LIMIT ?
        ", array_merge($params, [$limit]))->getResultArray();
        
        // Enhance each transaction with student and product details
        foreach ($transactions as &$transaction) {
            // Get student info with photo
            $student = $db->query("
                SELECT 
                    sp.name as student_name,
                    sp.student_id_number as cspc_id,
                    sp.phone as student_phone,
                    sp.profile_photo,
                    sp.photo,
                    sp.google_photo,
                    sp.program as course,
                    sp.college,
                    sa.email as student_email,
                    sa.id as student_id
                FROM students_auth sa
                LEFT JOIN student_profiles sp ON sa.id = sp.student_id
                WHERE sa.id = ?
            ", [$transaction['student_id']])->getRowArray();
            
            if ($student) {
                $transaction['student_name'] = $student['student_name'] ?? 'Unknown';
                $transaction['cspc_id'] = $student['cspc_id'] ?? 'N/A';
                $transaction['student_email'] = $student['student_email'] ?? 'N/A';
                $transaction['student_phone'] = $student['student_phone'] ?? 'N/A';
                
                // Handle multiple photo sources with priority: google_photo > profile_photo > photo
                $transaction['student_photo'] = $student['google_photo'] ?? $student['profile_photo'] ?? $student['photo'] ?? null;
                
                $transaction['student_course'] = $student['course'] ?? $student['program'] ?? 'N/A';
                $transaction['student_year'] = $student['college'] ?? 'N/A';
                $transaction['student_department'] = 'N/A'; // Department field doesn't exist in student_profiles
            } else {
                $transaction['student_name'] = 'Unknown';
                $transaction['cspc_id'] = 'N/A';
                $transaction['student_email'] = 'N/A';
                $transaction['student_phone'] = 'N/A';
                $transaction['student_photo'] = null;
                $transaction['student_course'] = 'N/A';
                $transaction['student_year'] = 'N/A';
                $transaction['student_department'] = 'N/A';
            }
            
            // Get product details with photos
            $products = $db->query("
                SELECT 
                    oi.quantity,
                    oi.price,
                    (oi.quantity * oi.price) as subtotal,
                    p.name as product_name,
                    p.description as product_description,
                    p.image as product_image,
                    p.category_id,
                    p.stock
                FROM order_items oi
                LEFT JOIN products p ON oi.product_id = p.id
                WHERE oi.order_id = ?
                ORDER BY oi.id
            ", [$transaction['id']])->getResultArray();
            
            $transaction['products'] = $products;
            $transaction['total_items'] = count($products);
            
            // Create formatted product summary
            $productSummary = [];
            foreach ($products as $product) {
                $productName = $product['product_name'] ?? 'Unknown Product';
                $productSummary[] = $productName . ' (x' . $product['quantity'] . ') - ₱' . number_format($product['price'], 2);
            }
            $transaction['product_summary'] = implode(', ', $productSummary);
        }
        
        return $transactions;
    }

    private function getPaymentStatuses()
    {
        $db = \Config\Database::connect();
        
        $orders = $db->query("
            SELECT 
                o.id,
                o.order_number,
                o.total_amount,
                o.status,
                o.created_at,
                o.payment_method,
                sa.id as student_id,
                sp.name as student_name,
                sp.student_id_number as cspc_id
            FROM orders o
            LEFT JOIN students_auth sa ON o.student_id = sa.id
            LEFT JOIN student_profiles sp ON sa.id = sp.student_id
            WHERE o.status IN ('pending', 'paid', 'confirmed')
            ORDER BY o.created_at ASC
        ")->getResultArray();
        
        return $orders;
    }

    private function getPurchaseHistory($search = '', $dateFilter = '')
    {
        $db = \Config\Database::connect();
        
        $whereClause = ' WHERE 1=1';
        $params = [];
        
        if (!empty($search)) {
            $whereClause .= ' AND (o.order_number LIKE ? OR sp.name LIKE ? OR sp.student_id_number LIKE ?)';
            $searchParam = '%' . $search . '%';
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
        }
        
        if (!empty($dateFilter)) {
            $whereClause .= ' AND DATE(o.created_at) = ?';
            $params[] = $dateFilter;
        }
        
        $orders = $db->query("
            SELECT 
                o.id,
                o.order_number,
                o.total_amount,
                o.status,
                o.or_number,
                o.created_at,
                o.payment_method,
                sa.id as student_id,
                sp.name as student_name,
                sp.student_id_number as cspc_id,
                sa.email as student_email
            FROM orders o
            LEFT JOIN students_auth sa ON o.student_id = sa.id
            LEFT JOIN student_profiles sp ON sa.id = sp.student_id
            {$whereClause}
            ORDER BY o.created_at DESC
        ", $params)->getResultArray();
        
        return $orders;
    }

    private function getOrdersByPaymentStatus($status = 'all', $search = '')
    {
        $db = \Config\Database::connect();
        
        $whereClause = '';
        $params = [];
        
        if ($status !== 'all') {
            $whereClause .= ' AND o.status = ?';
            $params[] = $status;
        }
        
        if (!empty($search)) {
            $whereClause .= ' AND (o.order_number LIKE ? OR sp.name LIKE ? OR sp.student_id_number LIKE ?)';
            $searchParam = '%' . $search . '%';
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
        }
        
        $orders = $db->query("
            SELECT 
                o.id,
                o.order_number,
                o.total_amount,
                o.status,
                o.or_number,
                o.created_at,
                o.payment_method,
                sa.id as student_id,
                sp.name as student_name,
                sp.student_id_number as cspc_id
            FROM orders o
            LEFT JOIN students_auth sa ON o.student_id = sa.id
            LEFT JOIN student_profiles sp ON sa.id = sp.student_id
            WHERE 1=1 {$whereClause}
            ORDER BY o.created_at DESC
        ", $params)->getResultArray();
        
        return $orders;
    }

    private function getOrderForReceipt($orderId)
    {
        $db = \Config\Database::connect();
        
        $order = $db->query("
            SELECT 
                o.*,
                sa.id as student_id,
                sp.name as student_name,
                sp.student_id_number as cspc_id,
                sa.email as student_email,
                sp.phone as student_phone
            FROM orders o
            LEFT JOIN students_auth sa ON o.student_id = sa.id
            LEFT JOIN student_profiles sp ON sa.id = sp.student_id
            WHERE o.id = ?
        ", [$orderId])->getRowArray();
        
        return $order;
    }

    private function getOrderItems($orderId)
    {
        $db = \Config\Database::connect();
        
        $items = $db->query("
            SELECT 
                oi.*,
                p.name as product_name,
                p.description as product_description
            FROM order_items oi
            LEFT JOIN products p ON oi.product_id = p.id
            WHERE oi.order_id = ?
            ORDER BY oi.id
        ", [$orderId])->getResultArray();
        
        return $items;
    }

    public function exportTransactions()
    {
        if (!$this->isCashierLoggedIn()) {
            return redirect()->to('/cashier/login');
        }

        // Set memory and time limits for export
        ini_set('memory_limit', '1024M');
        ini_set('max_execution_time', 300);
        set_time_limit(300);

        try {
            log_message('info', '[CASHIER-EXPORT] Starting cashier transactions export');
            
            $status = $this->request->getGet('status') ?? 'all';
            $date = $this->request->getGet('date') ?? '';
            $search = $this->request->getGet('search') ?? '';
            
            // Get all transactions (no limit for export)
            $transactions = $this->getAllProductTransactions($status, $date, $search, 500);
            
            log_message('info', '[CASHIER-EXPORT] Found ' . count($transactions) . ' transactions to export');
            
            if (empty($transactions)) {
                return $this->generateTransactionsCSV([], 'No transactions found to export');
            }
            
            // Get cashier statistics
            $statistics = $this->getAllTransactionStats();
            
            // Try PDF generation
            try {
                log_message('info', '[CASHIER-EXPORT] Attempting PDF generation...');
                
                // Load DOMPDF
                $vendorAutoload = ROOTPATH . 'vendor/autoload.php';
                if (!file_exists($vendorAutoload)) {
                    throw new \Exception('Composer autoloader not found');
                }
                require_once $vendorAutoload;
                
                if (!class_exists('\\Dompdf\\Dompdf')) {
                    throw new \Exception('DOMPDF not installed');
                }
                
                // Create PDF
                $options = new \Dompdf\Options();
                $options->set('defaultFont', 'DejaVu Sans');
                $options->set('isRemoteEnabled', true); // Enable remote images for logo
                $options->set('isPhpEnabled', false);
                
                $dompdf = new \Dompdf\Dompdf($options);
                
                // Generate HTML
                $html = $this->generateTransactionsHTML($transactions, $statistics, $status, $date, $search);
                
                // Generate PDF
                $dompdf->loadHtml($html);
                $dompdf->setPaper([0, 0, 612, 936], 'portrait'); // 8.5x13 inches (Legal)
                $dompdf->render();
                
                $pdfOutput = $dompdf->output();
                $pdfSize = strlen($pdfOutput);
                
                if ($pdfSize < 1000) {
                    throw new \Exception('PDF output too small');
                }
                
                log_message('info', '[CASHIER-EXPORT] PDF generated successfully (size: ' . $pdfSize . ' bytes)');
                
                // Return PDF
                $filename = 'Cashier_Transactions_Report_' . date('Y-m-d_H-i-s') . '.pdf';
                
                $this->response->setHeader('Content-Type', 'application/pdf');
                $this->response->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"');
                $this->response->setHeader('Content-Length', (string)$pdfSize);
                $this->response->setHeader('Cache-Control', 'no-cache, must-revalidate');
                
                return $this->response->setBody($pdfOutput);
                
            } catch (\Exception $e) {
                log_message('error', '[CASHIER-EXPORT] PDF generation failed: ' . $e->getMessage());
                
                // Fallback to CSV
                return $this->generateTransactionsCSV($transactions, $statistics, 'PDF generation failed: ' . $e->getMessage());
            }
            
        } catch (\Exception $e) {
            log_message('error', '[CASHIER-EXPORT] Export failed: ' . $e->getMessage());
            
            // Final fallback
            return $this->generateTransactionsCSV([], null, 'Export failed: ' . $e->getMessage());
        }
    }

    private function getStudentInfo($studentId)
    {
        $db = \Config\Database::connect();
        
        $student = $db->query("
            SELECT 
                sp.*,
                sa.email as auth_email
            FROM student_profiles sp
            LEFT JOIN students_auth sa ON sp.student_id = sa.id
            WHERE sp.student_id = ?
        ", [$studentId])->getRowArray();
        
        return $student;
    }
    
    /**
     * Generate HTML for cashier transactions PDF export
     */
    private function generateTransactionsHTML($transactions, $statistics, $status, $date, $search)
    {
        $generatedDate = date('F j, Y \\a\\t g:i A');
        $totalTransactions = count($transactions);
        $cashierInfo = $this->getCashierInfo();
        
        // Format filter information
        $filterInfo = [];
        if ($status !== 'all') {
            $filterInfo[] = 'Status: ' . ucfirst($status);
        }
        if (!empty($date)) {
            $filterInfo[] = 'Date: ' . date('F j, Y', strtotime($date));
        }
        if (!empty($search)) {
            $filterInfo[] = 'Search: "' . htmlspecialchars($search) . '"';
        }
        $filterText = empty($filterInfo) ? 'All transactions' : implode(' | ', $filterInfo);
        
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Cashier Transactions Report</title>
    <style>
        body { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 10px; margin: 15px; color: #333; }
        .header { background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); color: white; padding: 20px; text-align: center; margin-bottom: 20px; border-radius: 8px; }
        .header h1 { margin: 0 0 5px 0; font-size: 22px; font-weight: bold; }
        .header p { margin: 0; font-size: 12px; opacity: 0.9; }
        .cashier-info { background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .stats-grid { display: table; width: 100%; margin-bottom: 20px; }
        .stat-row { display: table-row; }
        .stat-cell { display: table-cell; background: #f8f9fa; border: 1px solid #dee2e6; padding: 12px; text-align: center; vertical-align: middle; width: 25%; }
        .stat-number { font-size: 16px; font-weight: bold; color: #1e40af; }
        .stat-label { font-size: 9px; color: #666; margin-top: 3px; }
        .data-table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 8px; }
        .data-table th { background: #1e40af; color: white; padding: 6px 4px; text-align: left; border: 1px solid #1e40af; font-weight: bold; }
        .data-table td { padding: 4px 3px; border: 1px solid #dee2e6; vertical-align: top; }
        .data-table tbody tr:nth-child(even) { background: #f8f9fa; }
        .status-completed { color: #16a34a; background: #dcfce7; padding: 2px 4px; border-radius: 3px; }
        .status-pending { color: #d97706; background: #fef3c7; padding: 2px 4px; border-radius: 3px; }
        .status-paid { color: #0891b2; background: #cffafe; padding: 2px 4px; border-radius: 3px; }
        .status-confirmed { color: #7c3aed; background: #e9d5ff; padding: 2px 4px; border-radius: 3px; }
        .or-number { font-weight: bold; color: #16a34a; background: #d1fae5; padding: 4px 8px; border-radius: 4px; border: 1px solid #10b981; }
        .or-pending { color: #9ca3af; font-style: italic; }
        .footer { margin-top: 20px; text-align: center; color: #666; font-size: 9px; border-top: 1px solid #dee2e6; padding-top: 10px; }
        .section-title { font-size: 12px; font-weight: bold; color: #1e40af; margin: 15px 0 8px 0; }
        .filter-info { background: #e0f2fe; padding: 10px; border-radius: 5px; margin-bottom: 15px; font-size: 9px; color: #0f172a; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Cashier Transactions Report</h1>
        <p>Camarines Sur Polytechnic Colleges - PRODAXSYS</p>
        <p>Generated: ' . $generatedDate . '</p>
    </div>
    
    <div class="cashier-info">
        <div style="display: table; width: 100%;">
            <div style="display: table-cell; width: 50%; vertical-align: top;">
                <strong>Cashier Information:</strong><br>
                Name: ' . htmlspecialchars($cashierInfo['name']) . '<br>
                Shift Date: ' . date('F j, Y') . '
            </div>
            <div style="display: table-cell; width: 50%; vertical-align: top; text-align: right;">
                <strong>Report Filters:</strong><br>
                ' . htmlspecialchars($filterText) . '<br>
                Total Records: ' . $totalTransactions . '
            </div>
        </div>
    </div>
    
    <div class="section-title">Transaction Statistics</div>
    <div class="stats-grid">
        <div class="stat-row">
            <div class="stat-cell">
                <div class="stat-number">' . number_format($statistics['total_transactions']) . '</div>
                <div class="stat-label">Total Transactions</div>
            </div>
            <div class="stat-cell">
                <div class="stat-number">₱' . number_format($statistics['total_revenue'], 2) . '</div>
                <div class="stat-label">Total Revenue</div>
            </div>
            <div class="stat-cell">
                <div class="stat-number">' . number_format($statistics['completed_transactions']) . '</div>
                <div class="stat-label">Completed Orders</div>
            </div>
            <div class="stat-cell">
                <div class="stat-number">' . number_format($statistics['today_transactions']) . '</div>
                <div class="stat-label">Today\'s Transactions</div>
            </div>
        </div>
    </div>
    
    <div class="section-title">Transaction Details (' . $totalTransactions . ' records)</div>';
    
    if (empty($transactions)) {
        $html .= '<p style="text-align: center; color: #666; font-style: italic; padding: 40px;">No transactions found matching the selected criteria.</p>';
    } else {
        $html .= '<table class="data-table">
            <thead>
                <tr>
                    <th style="width: 11%;">Order Number</th>
                    <th style="width: 13%;">Student Name</th>
                    <th style="width: 9%;">CSPC ID</th>
                    <th style="width: 10%;">Email</th>
                    <th style="width: 7%;">Course</th>
                    <th style="width: 17%;">Products</th>
                    <th style="width: 7%;">Amount</th>
                    <th style="width: 9%;">OR Number</th>
                    <th style="width: 8%;">Status</th>
                    <th style="width: 9%;">Date</th>
                </tr>
            </thead>
            <tbody>';
        
        foreach ($transactions as $transaction) {
            $status = strtolower($transaction['status'] ?? 'pending');
            $statusClass = 'status-' . str_replace('_', '-', $status);
            $statusText = ucfirst(str_replace('_', ' ', $transaction['status'] ?? 'pending'));
            
            // Truncate product summary for PDF
            $productSummary = strlen($transaction['product_summary']) > 60 
                ? substr($transaction['product_summary'], 0, 57) . '...' 
                : $transaction['product_summary'];
            
            $orNumber = !empty($transaction['or_number']) ? htmlspecialchars($transaction['or_number']) : '-';
            
            $html .= '<tr>
                <td>' . htmlspecialchars($transaction['order_number'] ?? 'N/A') . '</td>
                <td>' . htmlspecialchars($transaction['student_name'] ?? 'N/A') . '</td>
                <td>' . htmlspecialchars($transaction['cspc_id'] ?? 'N/A') . '</td>
                <td>' . htmlspecialchars($transaction['student_email'] ?? 'N/A') . '</td>
                <td>' . htmlspecialchars($transaction['student_course'] ?? 'N/A') . '</td>
                <td>' . htmlspecialchars($productSummary) . '</td>
                <td>₱' . number_format($transaction['total_amount'] ?? 0, 2) . '</td>
                <td>' . (!empty($transaction['or_number']) ? '<span class="or-number">' . $orNumber . '</span>' : '<span class="or-pending">Pending</span>') . '</td>
                <td><span class="' . $statusClass . '">' . htmlspecialchars($statusText) . '</span></td>
                <td>' . ($transaction['created_at'] ? date('M j, Y', strtotime($transaction['created_at'])) : 'N/A') . '</td>
            </tr>';
        }
        
        $html .= '</tbody>
        </table>';
    }
    
    $html .= '
</body>
</html>';
    
    return $html;
    }
    
    /**
     * Generate CSV fallback for cashier transactions
     */
    private function generateTransactionsCSV($transactions, $statistics = null, $errorMessage = null)
    {
        log_message('info', '[CASHIER-CSV-FALLBACK] Generating CSV fallback export');
        
        if ($statistics === null) {
            $statistics = $this->getAllTransactionStats();
        }
        
        $filename = 'Cashier_Transactions_' . date('Y-m-d_H-i-s') . '.csv';
        
        // Set CSV headers
        $this->response->setHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->response->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"');
        $this->response->setHeader('Cache-Control', 'no-cache, must-revalidate');
        
        // Create CSV content
        $csvContent = "\xEF\xBB\xBF"; // UTF-8 BOM
        $output = fopen('php://temp', 'r+');
        
        // Add header
        fputcsv($output, ['Cashier Transactions Report - Generated: ' . date('Y-m-d H:i:s')]);
        
        if ($errorMessage) {
            fputcsv($output, ['ERROR: ' . $errorMessage]);
        }
        
        fputcsv($output, ['']);
        fputcsv($output, ['CASHIER STATISTICS']);
        fputcsv($output, ['Total Transactions', $statistics['total_transactions']]);
        fputcsv($output, ['Total Revenue', '₱' . number_format($statistics['total_revenue'], 2)]);
        fputcsv($output, ['Completed Orders', $statistics['completed_transactions']]);
        fputcsv($output, ['Today Transactions', $statistics['today_transactions']]);
        fputcsv($output, ['']);
        
        // Add headers
        fputcsv($output, [
            'Order Number',
            'Student Name',
            'CSPC ID',
            'Email',
            'Phone',
            'Course/Program',
            'College',
            'Total Amount',
            'OR Number',
            'Products',
            'Status',
            'Payment Method',
            'Order Date',
            'Order Time'
        ]);
        
        // Add data
        foreach ($transactions as $transaction) {
            fputcsv($output, [
                $transaction['order_number'] ?? 'N/A',
                $transaction['student_name'] ?? 'N/A',
                $transaction['cspc_id'] ?? 'N/A',
                $transaction['student_email'] ?? 'N/A',
                $transaction['student_phone'] ?? 'N/A',
                $transaction['student_course'] ?? 'N/A',
                $transaction['student_year'] ?? 'N/A',
                '₱' . number_format($transaction['total_amount'] ?? 0, 2),
                $transaction['or_number'] ?? 'N/A',
                $transaction['product_summary'] ?? 'N/A',
                ucfirst($transaction['status'] ?? 'pending'),
                $transaction['payment_method'] ?? 'N/A',
                $transaction['created_at'] ? date('Y-m-d', strtotime($transaction['created_at'])) : 'N/A',
                $transaction['created_at'] ? date('H:i:s', strtotime($transaction['created_at'])) : 'N/A'
            ]);
        }
        
        // Get content
        rewind($output);
        $csvContent .= stream_get_contents($output);
        fclose($output);
        
        return $this->response->setBody($csvContent);
    }

    /**
     * Get pending payments (awaiting OR number input)
     */
    public function pendingPayments()
    {
        if (!$this->isCashierLoggedIn()) {
            return redirect()->to('/cashier/login');
        }

        $type = $this->request->getGet('type') ?? 'all'; // all, orders, vehicle_passes
        $search = $this->request->getGet('search') ?? '';

        $data = [
            'title' => 'Pending Payments - OR Number Entry',
            'cashier' => $this->getCashierInfo(),
            'pending_orders' => $this->getPendingOrders($search),
            'pending_vehicle_passes' => $this->getPendingVehiclePasses($search),
            'currentType' => $type,
            'currentSearch' => $search
        ];

        return view('cashier/pending_payments/index', $data);
    }

    /**
     * Submit OR number for an order
     */
    public function submitOrderORNumber()
    {
        if (!$this->isCashierLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized'])->setStatusCode(401);
        }

        $orderId = $this->request->getPost('order_id');
        $orNumber = $this->request->getPost('or_number');

        if (!$orderId || !$orNumber) {
            return $this->response->setJSON(['success' => false, 'message' => 'Order ID and OR Number are required']);
        }

        $db = \Config\Database::connect();
        
        // Get complete order details with student information
        $order = $db->table('orders o')
            ->select('o.*, sa.email, sp.name as student_name, sp.student_id_number')
            ->join('students_auth sa', 'o.student_id = sa.id', 'left')
            ->join('student_profiles sp', 'sa.id = sp.student_id', 'left')
            ->where('o.id', $orderId)
            ->get()->getRowArray();
            
        if (!$order) {
            return $this->response->setJSON(['success' => false, 'message' => 'Order not found']);
        }

        // Update order with OR number and mark as completed
        $cashierId = session()->get('cashier_id');
        $updateData = [
            'or_number' => $orNumber,
            'or_number_entered_at' => date('Y-m-d H:i:s'),
            'or_number_entered_by' => $cashierId,
            'payment_completed_at' => date('Y-m-d H:i:s'),
            'status' => 'completed',
            'updated_at' => date('Y-m-d H:i:s')
        ];

        if ($this->orderModel->update($orderId, $updateData)) {
            log_message('info', '[CASHIER-OR-SUBMIT] Order ' . $orderId . ' marked as completed with OR: ' . $orNumber);
            
            // ===================================================================
            // SEND NOTIFICATION AND EMAIL ASYNCHRONOUSLY (Non-blocking)
            // ===================================================================
            // Spawn background process to send notifications without blocking response
            if ($order['student_id']) {
                // Start background task (doesn't block)
                $this->sendORCompletionNotificationsAsync($order, $orNumber, $orderId);
            }
            // ===================================================================
            
            // Return immediately without waiting for email/notification
            return $this->response->setJSON([
                'success' => true,
                'message' => 'OR Number submitted successfully. Order marked as completed. Student notification being sent.',
                'order_number' => $order['order_number'],
                'or_number' => $orNumber
            ]);
        } else {
            return $this->response->setJSON(['success' => false, 'message' => 'Failed to update order']);
        }
    }

    /**
     * Submit OR number for a vehicle pass
     */
    public function submitVehiclePassORNumber()
    {
        if (!$this->isCashierLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized'])->setStatusCode(401);
        }

        $vehiclePassId = $this->request->getPost('vehicle_pass_id');
        $orNumber = $this->request->getPost('or_number');

        if (!$vehiclePassId || !$orNumber) {
            return $this->response->setJSON(['success' => false, 'message' => 'Vehicle Pass ID and OR Number are required']);
        }

        $vehiclePass = $this->vehiclePassModel->find($vehiclePassId);
        if (!$vehiclePass) {
            return $this->response->setJSON(['success' => false, 'message' => 'Vehicle Pass not found']);
        }

        // Update vehicle pass with OR number and mark payment as completed
        $cashierId = session()->get('cashier_id');
        $updateData = [
            'or_number' => $orNumber,
            'or_number_entered_at' => date('Y-m-d H:i:s'),
            'or_number_entered_by' => $cashierId,
            'payment_completed_at' => date('Y-m-d H:i:s'),
            'approval_stage' => 'fully_approved' // Mark as fully approved after payment
        ];

        if ($this->vehiclePassModel->update($vehiclePassId, $updateData)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'OR Number submitted successfully. Vehicle pass payment completed.',
                'application_number' => $vehiclePass['application_number'],
                'or_number' => $orNumber
            ]);
        } else {
            return $this->response->setJSON(['success' => false, 'message' => 'Failed to update vehicle pass']);
        }
    }

    /**
     * Complete order with adjusted items (handles checkboxes and quantity changes)
     */
    public function completeOrderWithAdjustments()
    {
        if (!session()->get('admin_id') && !$this->isCashierLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized'])->setStatusCode(401);
        }

        $orderId = $this->request->getPost('order_id');
        $adjustedItems = $this->request->getPost('adjusted_items'); // Array of adjusted items
        $orNumber = $this->request->getPost('or_number');

        if (!$orderId) {
            return $this->response->setJSON(['success' => false, 'message' => 'Order ID is required']);
        }

        $order = $this->orderModel->find($orderId);
        if (!$order) {
            return $this->response->setJSON(['success' => false, 'message' => 'Order not found']);
        }

        // Load OrderItemModel
        $orderItemModel = new \App\Models\OrderItemModel();
        
        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $newTotalAmount = 0;
            $hasChanges = false;

            // Process each adjusted item
            if (!empty($adjustedItems) && is_array($adjustedItems)) {
                foreach ($adjustedItems as $itemData) {
                    $itemId = $itemData['item_id'] ?? null;
                    $isChecked = $itemData['checked'] ?? false;
                    $newQuantity = $itemData['quantity'] ?? null;

                    if (!$itemId) continue;

                    $orderItem = $orderItemModel->find($itemId);
                    if (!$orderItem || $orderItem['order_id'] != $orderId) continue;

                    $updateData = [];

                    // Item is unchecked - mark as cancelled
                    if (!$isChecked) {
                        $updateData['is_cancelled'] = 1;
                        $updateData['cancelled_reason'] = 'Item unavailable at pickup';
                        $updateData['original_quantity'] = $orderItem['quantity'];
                        $updateData['adjusted_quantity'] = 0;
                        $hasChanges = true;
                    }
                    // Item is checked - check if quantity changed
                    else {
                        $originalQty = $orderItem['quantity'];
                        
                        if ($newQuantity !== null && $newQuantity != $originalQty) {
                            $updateData['original_quantity'] = $originalQty;
                            $updateData['adjusted_quantity'] = $newQuantity;
                            $updateData['quantity'] = $newQuantity; // Update current quantity
                            $hasChanges = true;
                        }

                        // Calculate item total for new total amount
                        $itemPrice = $orderItem['variation_price_adjustment'] > 0 
                            ? $orderItem['variation_price_adjustment'] 
                            : $orderItem['price'];
                        $itemQty = $newQuantity ?? $orderItem['quantity'];
                        $newTotalAmount += ($itemPrice * $itemQty);
                    }

                    if (!empty($updateData)) {
                        $orderItemModel->update($itemId, $updateData);
                    }
                }
            }

            // Update order total if items were adjusted
            if ($hasChanges && $newTotalAmount > 0) {
                $this->orderModel->update($orderId, ['total_amount' => $newTotalAmount]);
            }

            // Update order status and OR number
            $userId = session()->get('admin_id') ?? session()->get('cashier_id');
            $orderUpdateData = [
                'status' => 'completed',
                'or_number' => $orNumber,
                'or_number_entered_at' => date('Y-m-d H:i:s'),
                'or_number_entered_by' => $userId,
                'payment_completed_at' => date('Y-m-d H:i:s')
            ];

            $this->orderModel->update($orderId, $orderUpdateData);

            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Transaction failed. Please try again.'
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Order completed successfully' . ($hasChanges ? ' with adjustments' : ''),
                'order_number' => $order['order_number'],
                'or_number' => $orNumber,
                'adjusted_total' => $hasChanges ? $newTotalAmount : $order['total_amount'],
                'has_changes' => $hasChanges
            ]);

        } catch (\Exception $e) {
            $db->transRollback();
            log_message('error', 'Order completion error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get pending orders (awaiting OR number)
     */
    private function getPendingOrders($search = '')
    {
        $db = \Config\Database::connect();
        $builder = $db->table('orders o');
        
        $builder->select('
            o.*,
            sp.name as student_name,
            sp.student_id_number as cspc_id,
            sa.email as student_email,
            (SELECT GROUP_CONCAT(CONCAT(oi.quantity, "x ", p.name) SEPARATOR ", ")
             FROM order_items oi
             LEFT JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = o.id) as products
        ', false);
        $builder->join('student_profiles sp', 'sp.student_id = o.student_id', 'left');
        $builder->join('students_auth sa', 'sa.id = o.student_id', 'left');
        
        // Only get orders that have been scanned but don't have OR number yet
        $builder->where('o.qr_scanned', 1);
        $builder->groupStart()->where('o.or_number IS NULL')->orWhere('o.or_number', '')->groupEnd();
        $builder->whereIn('o.status', ['ready', 'awaiting_or']);
        
        if (!empty($search)) {
            $builder->groupStart();
            $builder->like('o.order_number', $search);
            $builder->orLike('sp.name', $search);
            $builder->orLike('sp.student_id_number', $search);
            $builder->groupEnd();
        }
        
        $builder->orderBy('o.qr_scanned_at', 'DESC');
        
        return $builder->get()->getResultArray();
    }

    /**
     * Get pending vehicle passes (awaiting OR number)
     */
    private function getPendingVehiclePasses($search = '')
    {
        $db = \Config\Database::connect();
        $cache = \Config\Services::cache();
        
        // Get vehicle passes from queue first (sent from admin QR scanner)
        $queueList = $cache->get('cashier_vp_queue_list') ?? [];
        $queuedIds = [];
        
        foreach ($queueList as $vpId) {
            $queueData = $cache->get('cashier_queue_vp_' . $vpId);
            if ($queueData) {
                $queuedIds[] = $vpId;
            }
        }
        
        // Build query for pending vehicle passes
        $builder = $db->table('vehicle_passes vp');
        
        $builder->select('
            vp.*,
            sp.name as student_name,
            sp.student_id_number as cspc_id,
            sa.email as student_email,
            CASE WHEN vp.id IN (' . ($queuedIds ? implode(',', $queuedIds) : '0') . ') THEN 1 ELSE 0 END as in_queue
        ');
        $builder->join('student_profiles sp', 'sp.student_id = vp.student_id', 'left');
        $builder->join('students_auth sa', 'sa.id = vp.student_id', 'left');
        
        // Only get vehicle passes that are approved and have sticker assigned but don't have OR number yet
        $builder->where('vp.status', 'approved');
        $builder->where('vp.approval_stage', 'sticker_assigned'); // Sticker assigned by admin, awaiting payment
        $builder->groupStart()->where('vp.or_number IS NULL')->orWhere('vp.or_number', '')->groupEnd();
        
        if (!empty($search)) {
            $builder->groupStart();
            $builder->like('vp.application_number', $search);
            $builder->orLike('sp.name', $search);
            $builder->orLike('vp.plate_number', $search);
            $builder->groupEnd();
        }
        
        // Order by queue status (queued items first) then by approved date
        $builder->orderBy('CASE WHEN vp.id IN (' . ($queuedIds ? implode(',', $queuedIds) : '0') . ') THEN 0 ELSE 1 END', 'ASC');
        $builder->orderBy('vp.approved_at', 'DESC');
        
        return $builder->get()->getResultArray();
    }

    /**
     * Add OR number to an order via AJAX
     */
    public function addOrNumberToOrder($orderId = null)
    {
        if (!$this->isCashierLoggedIn()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized access'
            ]);
        }

        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request method'
            ]);
        }

        $input = $this->request->getJSON(true);
        $orNumber = $input['or_number'] ?? '';

        if (empty($orNumber)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'OR number is required'
            ]);
        }

        // Start transaction for stock updates
        $db = \Config\Database::connect();
        $db->transStart();
        
        try {
            // Get complete order details with student information
            $order = $db->table('orders o')
                ->select('o.*, sa.email, sp.name as student_name, sp.student_id_number')
                ->join('students_auth sa', 'o.student_id = sa.id', 'left')
                ->join('student_profiles sp', 'sa.id = sp.student_id', 'left')
                ->where('o.id', $orderId)
                ->get()->getRowArray();
                
            if (!$order) {
                throw new \Exception('Order not found');
            }

            // Check if OR number already exists in database (for a DIFFERENT order)
            $existingOr = $this->orderModel->where('or_number', $orNumber)->first();
            if ($existingOr && $existingOr['id'] != $orderId) {
                throw new \Exception('This OR number is already used for another order');
            }
        
            // Check if this is an update (order already has an OR number)
            $isUpdate = !empty($order['or_number']);

            // Update order with OR number and mark as completed
            $updateData = [
                'or_number' => $orNumber,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            // Only set completion fields if this is a NEW OR entry (not an update)
            if (!$isUpdate) {
                $updateData['status'] = 'completed';
                $updateData['payment_completed_at'] = date('Y-m-d H:i:s');
                $updateData['admin_verified_at'] = date('Y-m-d H:i:s');
            }

            // Update order status
            if (!$this->orderModel->update($orderId, $updateData)) {
                throw new \Exception('Failed to update order');
            }

            // CRITICAL FIX: Only decrease stock for NEW completions (not OR number edits)
            if (!$isUpdate) {
                log_message('info', '[CASHIER-OR-ENTRY] Decreasing stock for order ' . $orderId);
            
            // Get all items in this order with variation details
            $orderItems = $db->table('order_items')
                ->select('product_id, quantity, selected_variations')
                ->where('order_id', $orderId)
                ->get()->getResultArray();
            
            if (!empty($orderItems)) {
                foreach ($orderItems as $item) {
                    $productId = $item['product_id'];
                    $quantity = (int)$item['quantity'];
                    $selectedVariations = json_decode($item['selected_variations'] ?? '[]', true);
                    
                    log_message('info', '[CASHIER-OR-ENTRY] Processing item - Product ID: ' . $productId . ', Quantity: ' . $quantity);
                    
                    if (!empty($selectedVariations)) {
                        // Product has variations - decrement option stock
                        log_message('info', '[CASHIER-OR-ENTRY] Product has variations: ' . json_encode($selectedVariations));
                        
                        foreach ($selectedVariations as $variation) {
                            $optionId = $variation['option_id'] ?? null;
                            if ($optionId) {
                                // Get current stock before decrement
                                $currentOption = $db->table('product_variation_options')
                                    ->select('option_name, stock_adjustment')
                                    ->where('id', $optionId)
                                    ->get()
                                    ->getRowArray();
                                
                                if ($currentOption) {
                                    $oldStock = $currentOption['stock_adjustment'];
                                    
                                    // Decrement stock
                                    $db->table('product_variation_options')
                                        ->where('id', $optionId)
                                        ->set('stock_adjustment', 'stock_adjustment - ' . $quantity, FALSE)
                                        ->update();
                                    
                                    $newStock = $oldStock - $quantity;
                                    log_message('info', '[CASHIER-OR-ENTRY] Decremented option "' . $currentOption['option_name'] . '" (ID: ' . $optionId . ') stock: ' . $oldStock . ' -> ' . $newStock);
                                } else {
                                    log_message('warning', '[CASHIER-OR-ENTRY] Variation option not found: ' . $optionId);
                                }
                            }
                        }
                    } else {
                        // No variations - decrement base product stock
                        log_message('info', '[CASHIER-OR-ENTRY] Product has no variations, decrementing base stock');
                        
                        // Get current stock before decrement
                        $currentProduct = $db->table('products')
                            ->select('name, stock')
                            ->where('id', $productId)
                            ->get()
                            ->getRowArray();
                        
                        if ($currentProduct) {
                            $oldStock = $currentProduct['stock'];
                            
                            // Decrement stock
                            $db->table('products')
                                ->where('id', $productId)
                                ->set('stock', 'stock - ' . $quantity, FALSE)
                                ->update();
                            
                            $newStock = $oldStock - $quantity;
                            log_message('info', '[CASHIER-OR-ENTRY] Decremented product "' . $currentProduct['name'] . '" (ID: ' . $productId . ') stock: ' . $oldStock . ' -> ' . $newStock);
                        } else {
                            log_message('warning', '[CASHIER-OR-ENTRY] Product not found: ' . $productId);
                        }
                    }
                }
                
                log_message('info', '[CASHIER-OR-ENTRY] Stock decrement completed for ' . count($orderItems) . ' items');
            } else {
                log_message('warning', '[CASHIER-OR-ENTRY] No order items found for order ' . $orderId);
            }
            } else {
                log_message('info', '[CASHIER-OR-ENTRY] Skipping stock decrement - this is an OR number UPDATE for order ' . $orderId);
            }
            
            // Commit transaction
            $db->transComplete();
            
            if ($db->transStatus() === false) {
                throw new \Exception('Transaction failed - stock update rolled back');
            }
            
            log_message('info', 'Cashier ' . ($isUpdate ? 'updated' : 'added') . ' OR number for order: ' . $order['order_number'] . ' - OR: ' . $orNumber . ($isUpdate ? '' : ' (Stock decreased, notification being sent)'));
            
            // ===================================================================
            // CRITICAL ASYNC FIX: Send response FIRST, then execute background tasks
            // ===================================================================
            // Prepare response data
            $responseData = [
                'success' => true,
                'message' => $isUpdate ? 'OR number updated successfully.' : 'OR number added successfully. Stock decreased. Student notification being sent.',
                'order' => array_merge($order, $updateData),
                'is_update' => $isUpdate
            ];
            
            // Send HTTP response immediately (instant button response)
            $this->response->setJSON($responseData);
            $this->response->send();
            
            // Close connection immediately (client sees instant response)
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            } else {
                // Fallback for non-FPM environments (e.g., built-in PHP server)
                ignore_user_abort(true);
                set_time_limit(0);
                ob_end_flush();
                flush();
            }
            
            // NOW execute background tasks (client already received response)
            // Send notifications for both NEW OR entries and updates
            if ($order['student_id']) {
                $this->sendORCompletionNotificationsAsync($order, $orNumber, $orderId, $isUpdate);
            }
            
            // Terminate script after async processing
            exit;
            // ===================================================================

        } catch (\Exception $e) {
            $db->transRollback();
            log_message('error', '[CASHIER-OR-ENTRY] Transaction error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to update order: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Add OR number to a vehicle pass via AJAX
     * 
     * WORKFLOW VALIDATION:
     * 1. GSU Approve → status='approved', approval_stage='gsu_approved'
     * 2. Admin Scan QR & Assign Sticker → approval_stage='sticker_assigned'
     * 3. Cashier Enter OR → approval_stage='payment_completed' (this method)
     * 4. User Upload Proof → GSU Full Approve → approval_stage='fully_approved'
     */
    public function addOrNumberToVehiclePass($vehiclePassId = null)
    {
        if (!$this->isCashierLoggedIn()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized access'
            ])->setStatusCode(401);
        }

        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request method'
            ])->setStatusCode(400);
        }

        $input = $this->request->getJSON(true);
        $orNumber = trim($input['or_number'] ?? '');

        // ========== VALIDATION: OR Number Required ==========
        if (empty($orNumber)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'OR number is required. Please enter a valid OR number.',
                'error_type' => 'validation'
            ])->setStatusCode(400);
        }

        // ========== VALIDATION: OR Number Format ==========
        // Basic format validation - alphanumeric with optional dashes
        if (!preg_match('/^[A-Za-z0-9\-]{3,50}$/', $orNumber)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid OR number format. Use letters, numbers, and dashes only (3-50 characters).',
                'error_type' => 'validation'
            ])->setStatusCode(400);
        }

        // Get vehicle pass details with student info
        $db = \Config\Database::connect();
        $vehiclePass = $db->table('vehicle_passes vp')
            ->select('vp.*, sa.email, sp.name as student_name, sp.student_id_number')
            ->join('students_auth sa', 'vp.student_id = sa.id', 'left')
            ->join('student_profiles sp', 'sa.id = sp.student_id', 'left')
            ->where('vp.id', $vehiclePassId)
            ->get()->getRowArray();
            
        if (!$vehiclePass) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Vehicle pass not found',
                'error_type' => 'not_found'
            ])->setStatusCode(404);
        }

        // ========== VALIDATION: Status Check ==========
        if ($vehiclePass['status'] !== 'approved') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cannot enter OR number. Vehicle pass must be approved first. Current status: ' . ucfirst($vehiclePass['status']),
                'error_type' => 'status',
                'current_status' => $vehiclePass['status']
            ])->setStatusCode(400);
        }

        // ========== VALIDATION: Sticker Number Required ==========
        // Sticker must be assigned by Admin BEFORE cashier can enter OR
        if (empty($vehiclePass['sticker_number'])) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cannot enter OR number yet. Admin must assign a sticker number first. Please wait for the Admin to complete sticker assignment.',
                'error_type' => 'prerequisite',
                'missing_step' => 'sticker_assignment',
                'application_number' => $vehiclePass['application_number']
            ])->setStatusCode(400);
        }

        // ========== VALIDATION: OR Number Uniqueness ==========
        // Check if OR number already exists in database (for a DIFFERENT vehicle pass)
        $existingOr = $this->vehiclePassModel->where('or_number', $orNumber)->first();
        if ($existingOr && $existingOr['id'] != $vehiclePassId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'This OR number is already used for another vehicle pass (Application: ' . $existingOr['application_number'] . '). Please enter a unique OR number.',
                'error_type' => 'duplicate',
                'existing_application' => $existingOr['application_number']
            ])->setStatusCode(409);
        }

        // Check if this is an update (vehicle pass already has an OR number)
        $isUpdate = !empty($vehiclePass['or_number']);
        
        // Update vehicle pass with OR number and mark payment as completed
        $cashierId = session()->get('cashier_id');
        $updateData = [
            'or_number' => $orNumber,
            'or_number_entered_at' => date('Y-m-d H:i:s'),
            'or_number_entered_by' => $cashierId,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Only update approval_stage and payment_completed_at if this is a NEW entry (not an update)
        if (!$isUpdate) {
            $updateData['approval_stage'] = 'payment_completed';
            $updateData['payment_completed_at'] = date('Y-m-d H:i:s');
            log_message('info', '[CASHIER-VP-OR] New OR entry - advancing approval_stage to payment_completed');
        } else {
            log_message('info', '[CASHIER-VP-OR] Updating existing OR number from ' . $vehiclePass['or_number'] . ' to ' . $orNumber);
        }

        if ($this->vehiclePassModel->update($vehiclePassId, $updateData)) {
            $action = $isUpdate ? 'Updated' : 'Added';
            log_message('info', '[CASHIER-VP-OR] ' . $action . ' OR number for vehicle pass: ' . $vehiclePass['application_number'] . ' - OR: ' . $orNumber);
            
            // Prepare response data
            $responseData = [
                'success' => true,
                'message' => $isUpdate ? 'OR number updated successfully.' : 'OR number added successfully. Student notification being sent.',
                'vehicle_pass' => array_merge($vehiclePass, $updateData),
                'is_update' => $isUpdate
            ];
            
            // Send HTTP response immediately (instant button response)
            $this->response->setJSON($responseData);
            $this->response->send();
            
            // Close connection immediately (client sees instant response)
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            } else {
                // Fallback for non-FPM environments
                ignore_user_abort(true);
                set_time_limit(0);
                ob_end_flush();
                flush();
            }
            
            // NOW execute background tasks (client already received response)
            // Send notifications for both NEW OR entries and updates
            if ($vehiclePass['student_id']) {
                $this->sendVehiclePassORNotificationsAsync($vehiclePass, $orNumber, $vehiclePassId, $isUpdate);
            }
            
            // Terminate script after async processing
            exit;
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => 'Failed to update vehicle pass'
        ]);
    }
    
    /**
     * Send vehicle pass OR completion notifications asynchronously (non-blocking)
     * This runs in the background and doesn't delay the HTTP response
     */
    private function sendVehiclePassORNotificationsAsync($vehiclePass, $orNumber, $vehiclePassId, $isUpdate = false)
    {
        try {
            $action = $isUpdate ? 'updated' : 'added';
            log_message('info', '[CASHIER-VP-ASYNC] Sending notifications for vehicle pass ' . $vehiclePassId . ', OR: ' . $orNumber . ' (isUpdate: ' . ($isUpdate ? 'true' : 'false') . ')');
            
            // 1. Create in-app notification
            try {
                $notificationModel = new \App\Models\NotificationModel();
                $title = $isUpdate ? 'Vehicle Pass OR Number Updated' : 'Vehicle Pass Payment Confirmed';
                $message = $isUpdate 
                    ? 'The OR number for your vehicle pass application ' . $vehiclePass['application_number'] . ' has been updated. New OR Number: ' . $orNumber
                    : 'Your payment for vehicle pass application ' . $vehiclePass['application_number'] . ' has been confirmed. OR Number: ' . $orNumber;
                
                $notificationResult = $notificationModel->insert([
                    'user_id' => $vehiclePass['student_id'],
                    'user_type' => 'student',
                    'title' => $title,
                    'message' => $message,
                    'type' => 'vehicle_pass_payment',
                    'reference_type' => 'vehicle_pass',
                    'reference_id' => $vehiclePassId,
                    'data' => json_encode([
                        'vehicle_pass_id' => $vehiclePassId,
                        'application_number' => $vehiclePass['application_number'],
                        'or_number' => $orNumber,
                        'amount' => $vehiclePass['price'] ?? 0,
                        'payment_date' => date('Y-m-d H:i:s'),
                        'is_update' => $isUpdate
                    ]),
                    'is_read' => 0,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
                
                if ($notificationResult) {
                    log_message('info', '[CASHIER-VP-ASYNC] ✅ In-app notification created successfully');
                } else {
                    log_message('warning', '[CASHIER-VP-ASYNC] ⚠️ In-app notification failed to insert');
                }
            } catch (\Exception $notificationError) {
                log_message('error', '[CASHIER-VP-ASYNC] ❌ Notification failed: ' . $notificationError->getMessage());
            }
            
            // 2. Send payment confirmation email
            try {
                log_message('info', '[CASHIER-VP-ASYNC] Sending payment email to: ' . $vehiclePass['email']);
                
                $vpEmailService = new \App\Services\VehiclePassEmailService();
                
                // Prepare email data with OR number
                $emailData = array_merge($vehiclePass, [
                    'or_number' => $orNumber,
                    'payment_completed_at' => date('Y-m-d H:i:s'),
                    'is_update' => $isUpdate
                ]);
                
                // Send payment completed email (works for both new and updates)
                $emailSent = $vpEmailService->sendPaymentCompletedEmail(
                    $vehiclePass['email'],
                    $vehiclePass['student_name'] ?? 'Student',
                    $emailData
                );
                
                if ($emailSent) {
                    log_message('info', '[CASHIER-VP-ASYNC] ✅ Payment email sent successfully to: ' . $vehiclePass['email']);
                } else {
                    log_message('warning', '[CASHIER-VP-ASYNC] ⚠️ Email sending returned false for: ' . $vehiclePass['email']);
                }
                
            } catch (\Exception $emailError) {
                log_message('error', '[CASHIER-VP-ASYNC] ❌ Email sending failed: ' . $emailError->getMessage());
            }
            
            // 3. Remove from cashier queue cache if present
            try {
                $cache = \Config\Services::cache();
                $queueList = $cache->get('cashier_vp_queue_list') ?? [];
                
                if (($key = array_search($vehiclePassId, $queueList)) !== false) {
                    unset($queueList[$key]);
                    $cache->save('cashier_vp_queue_list', array_values($queueList), 86400);
                    $cache->delete('cashier_queue_vp_' . $vehiclePassId);
                    log_message('info', '[CASHIER-VP-ASYNC] ✅ Removed vehicle pass from cashier queue');
                }
            } catch (\Exception $cacheError) {
                log_message('error', '[CASHIER-VP-ASYNC] Cache cleanup error: ' . $cacheError->getMessage());
            }
            
        } catch (\Exception $asyncError) {
            log_message('error', '[CASHIER-VP-ASYNC] ❌ Background notification failed: ' . $asyncError->getMessage());
        }
    }
    
    /**
     * Send OR completion notifications asynchronously (non-blocking)
     * This runs in the background and doesn't delay the HTTP response
     * Connection already closed by parent method
     */
    private function sendORCompletionNotificationsAsync($order, $orNumber, $orderId, $isUpdate = false)
    {
        try {
            $action = $isUpdate ? 'updated' : 'added';
            log_message('info', '[CASHIER-OR-ASYNC] Sending notifications for order ' . $orderId . ', OR: ' . $orNumber . ' (isUpdate: ' . ($isUpdate ? 'true' : 'false') . ')');
            
            // 1. Create in-app notification
            try {
                $notificationModel = new \App\Models\NotificationModel();
                
                if ($isUpdate) {
                    // For updates, create a custom notification instead of using createOrderStatusNotification
                    $notificationResult = $notificationModel->insert([
                        'user_id' => $order['student_id'],
                        'user_type' => 'student',
                        'title' => 'Order OR Number Updated',
                        'message' => 'The OR number for your order ' . $order['order_number'] . ' has been updated. New OR Number: ' . $orNumber,
                        'type' => 'order_or_updated',
                        'reference_type' => 'order',
                        'reference_id' => $orderId,
                        'data' => json_encode([
                            'order_id' => $orderId,
                            'order_number' => $order['order_number'],
                            'or_number' => $orNumber,
                            'total_amount' => $order['total_amount'],
                            'updated_at' => date('Y-m-d H:i:s'),
                            'is_update' => true
                        ]),
                        'is_read' => 0,
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s')
                    ]);
                    $notificationSuccess = $notificationResult ? true : false;
                } else {
                    // For new entries, use the existing method
                    $notificationResult = $notificationModel->createOrderStatusNotification(
                        $order['student_id'],
                        $order['order_number'],
                        'completed',
                        [
                            'order_id' => $orderId,
                            'order_number' => $order['order_number'],
                            'or_number' => $orNumber,
                            'total_amount' => $order['total_amount'],
                            'completed_at' => date('Y-m-d H:i:s'),
                            'completed_by' => 'cashier'
                        ]
                    );
                    $notificationSuccess = $notificationResult['success'] ?? false;
                }
                
                if ($notificationSuccess) {
                    log_message('info', '[CASHIER-OR-ASYNC] ✅ In-app notification sent successfully');
                } else {
                    log_message('warning', '[CASHIER-OR-ASYNC] ⚠️ In-app notification failed: ' . json_encode($notificationResult));
                }
            } catch (\Exception $notificationError) {
                log_message('error', '[CASHIER-OR-ASYNC] ❌ Notification failed: ' . $notificationError->getMessage());
            }
            
            // 2. Send completion email
            try {
                log_message('info', '[CASHIER-OR-ASYNC] Sending ' . ($isUpdate ? 'OR update' : 'completion') . ' email to: ' . $order['email']);
                
                $orderEmailService = new \App\Services\OrderEmailService();
                
                // Get order items for email
                $db = \Config\Database::connect();
                $orderItems = $db->table('order_items oi')
                    ->select('oi.quantity, oi.price, p.name as product_name')
                    ->join('products p', 'oi.product_id = p.id')
                    ->where('oi.order_id', $orderId)
                    ->get()->getResultArray();
                
                // Prepare email data
                $emailData = [
                    'id' => $orderId,
                    'order_number' => $order['order_number'],
                    'total_amount' => $order['total_amount'],
                    'or_number' => $orNumber,
                    'items' => $orderItems,
                    'pickup_location' => $order['pickup_location'] ?? 'CSPC - Production and Auxiliary Services',
                    'payment_completed_at' => date('Y-m-d H:i:s'),
                    'is_update' => $isUpdate
                ];
                
                // Send completion email (works for both new completions and OR updates)
                $emailSent = $orderEmailService->sendOrderCompletedEmail(
                    $order['email'],
                    $order['student_name'] ?? 'Student',
                    $emailData
                );
                
                if ($emailSent) {
                    log_message('info', '[CASHIER-OR-ASYNC] ✅ Completion email sent successfully to: ' . $order['email']);
                } else {
                    log_message('warning', '[CASHIER-OR-ASYNC] ⚠️ Email sending returned false for: ' . $order['email']);
                }
                
            } catch (\Exception $emailError) {
                log_message('error', '[CASHIER-OR-ASYNC] ❌ Email sending failed: ' . $emailError->getMessage());
            }
            
        } catch (\Exception $asyncError) {
            log_message('error', '[CASHIER-OR-ASYNC] ❌ Background notification failed: ' . $asyncError->getMessage());
        }
    }

    /**
     * Export Product Orders (PDF or CSV)
     */
    public function exportProducts()
    {
        if (!$this->isCashierLoggedIn()) {
            return redirect()->to('/cashier/login');
        }

        ini_set('memory_limit', '1024M');
        ini_set('max_execution_time', 300);
        set_time_limit(300);

        try {
            $status = $this->request->getGet('status') ?? 'all';
            $date = $this->request->getGet('date') ?? '';
            $search = $this->request->getGet('search') ?? '';
            $format = $this->request->getGet('format') ?? 'pdf';

            $transactions = $this->getAllProductTransactions($status, $date, $search, 1000);
            $statistics = $this->getAllTransactionStats();

            if ($format === 'csv') {
                return $this->generateTransactionsCSV($transactions, $statistics);
            }

            // Generate PDF
            $vendorAutoload = ROOTPATH . 'vendor/autoload.php';
            if (file_exists($vendorAutoload)) {
                require_once $vendorAutoload;
            }

            $options = new \Dompdf\Options();
            $options->set('defaultFont', 'DejaVu Sans');
            $options->set('isRemoteEnabled', true); // Enable remote images for logo
            $options->set('isPhpEnabled', false);

            $dompdf = new \Dompdf\Dompdf($options);
            $html = $this->generateProductOrdersHTML($transactions, $statistics, $status, $date, $search);
            $dompdf->loadHtml($html);
            $dompdf->setPaper([0, 0, 612, 936], 'portrait'); // 8.5x13 inches (Legal)
            $dompdf->render();

            $filename = 'Product_Orders_Report_' . date('Y-m-d_H-i-s') . '.pdf';
            return $this->response
                ->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
                ->setBody($dompdf->output());

        } catch (\Exception $e) {
            log_message('error', '[CASHIER-EXPORT-PRODUCTS] Error: ' . $e->getMessage());
            return $this->generateTransactionsCSV([], null, 'Export failed: ' . $e->getMessage());
        }
    }

    /**
     * Export Vehicle Passes (PDF or CSV)
     */
    public function exportVehiclePasses()
    {
        if (!$this->isCashierLoggedIn()) {
            return redirect()->to('/cashier/login');
        }

        ini_set('memory_limit', '1024M');
        ini_set('max_execution_time', 300);
        set_time_limit(300);

        try {
            $status = $this->request->getGet('status') ?? 'all';
            $date = $this->request->getGet('date') ?? '';
            $search = $this->request->getGet('search') ?? '';
            $format = $this->request->getGet('format') ?? 'pdf';

            $vehiclePasses = $this->getAllVehiclePasses($status, $date, $search, 1000);
            $statistics = $this->getVehiclePassStats();

            if ($format === 'csv') {
                return $this->generateVehiclePassesCSV($vehiclePasses, $statistics);
            }

            // Generate PDF
            $vendorAutoload = ROOTPATH . 'vendor/autoload.php';
            if (file_exists($vendorAutoload)) {
                require_once $vendorAutoload;
            }

            $options = new \Dompdf\Options();
            $options->set('defaultFont', 'DejaVu Sans');
            $options->set('isRemoteEnabled', true); // Enable remote images for logo
            $options->set('isPhpEnabled', false);

            $dompdf = new \Dompdf\Dompdf($options);
            $html = $this->generateVehiclePassesHTML($vehiclePasses, $statistics, $status, $date, $search);
            $dompdf->loadHtml($html);
            $dompdf->setPaper([0, 0, 612, 936], 'portrait'); // 8.5x13 inches (Legal)
            $dompdf->render();

            $filename = 'Vehicle_Passes_Report_' . date('Y-m-d_H-i-s') . '.pdf';
            return $this->response
                ->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
                ->setBody($dompdf->output());

        } catch (\Exception $e) {
            log_message('error', '[CASHIER-EXPORT-VP] Error: ' . $e->getMessage());
            return $this->generateVehiclePassesCSV([], null, 'Export failed: ' . $e->getMessage());
        }
    }

    /**
     * Get all vehicle passes for export
     */
    private function getAllVehiclePasses($status = 'all', $date = '', $search = '', $limit = 500)
    {
        $db = \Config\Database::connect();
        
        $whereClause = "WHERE 1=1";
        $params = [];

        if ($status !== 'all') {
            if ($status === 'paid') {
                $whereClause .= " AND vp.or_number IS NOT NULL AND vp.or_number <> ''";
            } elseif ($status === 'pending') {
                $whereClause .= " AND (vp.or_number IS NULL OR vp.or_number = '') AND vp.status = 'approved'";
            } else {
                $whereClause .= " AND vp.status = ?";
                $params[] = $status;
            }
        }

        if (!empty($date)) {
            $whereClause .= " AND DATE(vp.created_at) = ?";
            $params[] = $date;
        }

        if (!empty($search)) {
            $whereClause .= " AND (vp.application_number LIKE ? OR vp.plate_number LIKE ? OR sp.name LIKE ? OR sp.student_id_number LIKE ?)";
            $searchParam = '%' . $search . '%';
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
        }

        $vehiclePasses = $db->query("
            SELECT 
                vp.id,
                vp.application_number,
                vp.plate_number,
                vp.vehicle_make,
                vp.vehicle_model,
                vp.vehicle_year,
                vp.vehicle_color,
                vp.applicant_type,
                vp.license_number,
                vp.status,
                vp.approval_stage,
                vp.price,
                vp.or_number,
                vp.or_number_entered_at,
                vp.sticker_number,
                vp.sticker_valid_until,
                vp.payment_completed_at,
                vp.created_at,
                vp.approved_at,
                sp.name as student_name,
                sp.student_id_number as cspc_id,
                sp.program as student_course,
                sp.college,
                sa.email as student_email
            FROM vehicle_passes vp
            LEFT JOIN student_profiles sp ON sp.student_id = vp.student_id
            LEFT JOIN students_auth sa ON sa.id = vp.student_id
            {$whereClause}
            ORDER BY vp.created_at DESC
            LIMIT ?
        ", array_merge($params, [$limit]))->getResultArray();

        return $vehiclePasses;
    }

    /**
     * Get vehicle pass statistics
     */
    private function getVehiclePassStats()
    {
        $db = \Config\Database::connect();
        
        $total = $db->query("SELECT COUNT(*) as count, COALESCE(SUM(price), 0) as revenue FROM vehicle_passes WHERE status = 'approved'")->getRow();
        $paid = $db->query("SELECT COUNT(*) as count, COALESCE(SUM(price), 0) as revenue FROM vehicle_passes WHERE or_number IS NOT NULL")->getRow();
        $pending = $db->query("SELECT COUNT(*) as count, COALESCE(SUM(price), 0) as revenue FROM vehicle_passes WHERE status = 'approved' AND or_number IS NULL")->getRow();
        $today = date('Y-m-d');
        $todayStats = $db->query("SELECT COUNT(*) as count, COALESCE(SUM(price), 0) as revenue FROM vehicle_passes WHERE DATE(created_at) = ?", [$today])->getRow();

        return [
            'total' => (int)($total->count ?? 0),
            'total_revenue' => (float)($total->revenue ?? 0),
            'paid' => (int)($paid->count ?? 0),
            'paid_revenue' => (float)($paid->revenue ?? 0),
            'pending' => (int)($pending->count ?? 0),
            'pending_revenue' => (float)($pending->revenue ?? 0),
            'today' => (int)($todayStats->count ?? 0),
            'today_revenue' => (float)($todayStats->revenue ?? 0)
        ];
    }

    /**
     * Generate Product Orders HTML for PDF
     * Note: Uses PHP peso sign (P) for PDF compatibility, will be replaced with proper symbol
     */
    private function generateProductOrdersHTML($transactions, $statistics, $status, $date, $search)
    {
        $generatedDate = date('F j, Y \\a\\t g:i A');
        $totalTransactions = count($transactions);
        $cashierInfo = $this->getCashierInfo();
        
        $filterInfo = [];
        if ($status !== 'all') $filterInfo[] = 'Status: ' . ucfirst($status);
        if (!empty($date)) $filterInfo[] = 'Date: ' . date('F j, Y', strtotime($date));
        if (!empty($search)) $filterInfo[] = 'Search: "' . htmlspecialchars($search) . '"';
        $filterText = empty($filterInfo) ? 'All transactions' : implode(' | ', $filterInfo);

        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Product Orders Report</title>
    <style>
        @page { margin: 15mm 10mm; }
        body { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 9px; color: #333; }
        .header { background: #1e40af; color: white; padding: 15px; text-align: center; margin-bottom: 15px; border-radius: 6px; }
        .header h1 { margin: 0 0 5px 0; font-size: 18px; }
        .header p { margin: 0; font-size: 11px; opacity: 0.9; }
        .info-box { background: #f8f9fa; padding: 12px; border-radius: 6px; margin-bottom: 15px; border: 1px solid #e9ecef; }
        .stats-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        .stats-table td { background: #f8f9fa; border: 1px solid #dee2e6; padding: 10px; text-align: center; width: 25%; }
        .stats-number { font-size: 16px; font-weight: bold; color: #1e40af; }
        .stats-label { font-size: 8px; color: #666; }
        .data-table { width: 100%; border-collapse: collapse; font-size: 8px; }
        .data-table th { background: #1e40af; color: white; padding: 6px 4px; text-align: left; font-weight: bold; }
        .data-table td { padding: 5px 4px; border: 1px solid #dee2e6; }
        .data-table tbody tr:nth-child(even) { background: #f8f9fa; }
        .status-completed { color: #16a34a; }
        .status-pending { color: #d97706; }
        .or-number { font-weight: bold; color: #16a34a; background: #d1fae5; padding: 4px 8px; border-radius: 4px; border: 1px solid #10b981; }
        .or-pending { color: #9ca3af; font-style: italic; }
        .footer { margin-top: 20px; text-align: center; color: #666; font-size: 8px; border-top: 1px solid #dee2e6; padding-top: 10px; }
        .peso { font-family: "DejaVu Sans", Arial, sans-serif; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Product Orders Report</h1>
        <p>PRODAXSYS - Camarines Sur Polytechnic Colleges</p>
        <p>Generated: ' . $generatedDate . '</p>
    </div>

    <div class="info-box">
        <table style="width: 100%;">
            <tr>
                <td style="width: 50%; vertical-align: top;">
                    <strong>Cashier:</strong> ' . htmlspecialchars($cashierInfo['name']) . '<br>
                    <strong>Report Date:</strong> ' . date('F j, Y') . '
                </td>
                <td style="width: 50%; vertical-align: top; text-align: right;">
                    <strong>Filters:</strong> ' . htmlspecialchars($filterText) . '<br>
                    <strong>Total Records:</strong> ' . $totalTransactions . '
                </td>
            </tr>
        </table>
    </div>

    <table class="stats-table">
        <tr>
            <td>
                <div class="stats-number">' . number_format($statistics['total_transactions']) . '</div>
                <div class="stats-label">Total Transactions</div>
            </td>
            <td>
                <div class="stats-number peso">&#8369;' . number_format($statistics['total_revenue'], 2) . '</div>
                <div class="stats-label">Total Revenue</div>
            </td>
            <td>
                <div class="stats-number">' . number_format($statistics['completed_transactions']) . '</div>
                <div class="stats-label">Completed</div>
            </td>
            <td>
                <div class="stats-number">' . number_format($statistics['today_transactions']) . '</div>
                <div class="stats-label">Today</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 10%;">Order #</th>
                <th style="width: 14%;">Customer</th>
                <th style="width: 9%;">CSPC ID</th>
                <th style="width: 12%;">Email</th>
                <th style="width: 20%;">Products</th>
                <th style="width: 8%;">Amount</th>
                <th style="width: 10%;">OR Number</th>
                <th style="width: 8%;">Status</th>
                <th style="width: 9%;">Date</th>
            </tr>
        </thead>
        <tbody>';

        if (empty($transactions)) {
            $html .= '<tr><td colspan="9" style="text-align: center; padding: 30px; color: #666;">No transactions found</td></tr>';
        } else {
            foreach ($transactions as $t) {
                $statusClass = $t['status'] === 'completed' ? 'status-completed' : 'status-pending';
                $productSummary = strlen($t['product_summary'] ?? '') > 50 
                    ? substr($t['product_summary'], 0, 47) . '...' 
                    : ($t['product_summary'] ?? 'N/A');
                $orNumber = !empty($t['or_number']) ? htmlspecialchars($t['or_number']) : '-';

                $html .= '<tr>
                    <td>' . htmlspecialchars($t['order_number'] ?? 'N/A') . '</td>
                    <td>' . htmlspecialchars($t['student_name'] ?? 'N/A') . '</td>
                    <td>' . htmlspecialchars($t['cspc_id'] ?? 'N/A') . '</td>
                    <td>' . htmlspecialchars($t['student_email'] ?? 'N/A') . '</td>
                    <td>' . htmlspecialchars($productSummary) . '</td>
                    <td class="peso">&#8369;' . number_format($t['total_amount'] ?? 0, 2) . '</td>
                    <td>' . (!empty($t['or_number']) ? '<span class="or-number">' . $orNumber . '</span>' : '<span class="or-pending">Pending</span>') . '</td>
                    <td class="' . $statusClass . '">' . ucfirst(str_replace('_', ' ', $t['status'] ?? 'pending')) . '</td>
                    <td>' . ($t['created_at'] ? date('M j, Y', strtotime($t['created_at'])) : 'N/A') . '</td>
                </tr>';
            }
        }

        $html .= '</tbody>
    </table>

    <div class="footer">
        <p>Generated by PRODAXSYS Cashier System | ' . date('Y') . ' CSPC</p>
    </div>
</body>
</html>';

        return $html;
    }

    /**
     * Generate Vehicle Passes HTML for PDF
     */
    private function generateVehiclePassesHTML($vehiclePasses, $statistics, $status, $date, $search)
    {
        $generatedDate = date('F j, Y \\a\\t g:i A');
        $totalPasses = count($vehiclePasses);
        $cashierInfo = $this->getCashierInfo();
        
        $filterInfo = [];
        if ($status !== 'all') $filterInfo[] = 'Status: ' . ucfirst($status);
        if (!empty($date)) $filterInfo[] = 'Date: ' . date('F j, Y', strtotime($date));
        if (!empty($search)) $filterInfo[] = 'Search: "' . htmlspecialchars($search) . '"';
        $filterText = empty($filterInfo) ? 'All vehicle passes' : implode(' | ', $filterInfo);

        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Vehicle Passes Report</title>
    <style>
        @page { margin: 15mm 10mm; }
        body { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 9px; color: #333; }
        .header { background: #7c3aed; color: white; padding: 15px; text-align: center; margin-bottom: 15px; border-radius: 6px; }
        .header h1 { margin: 0 0 5px 0; font-size: 18px; }
        .header p { margin: 0; font-size: 11px; opacity: 0.9; }
        .info-box { background: #f8f9fa; padding: 12px; border-radius: 6px; margin-bottom: 15px; border: 1px solid #e9ecef; }
        .stats-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        .stats-table td { background: #f8f9fa; border: 1px solid #dee2e6; padding: 10px; text-align: center; width: 25%; }
        .stats-number { font-size: 16px; font-weight: bold; color: #7c3aed; }
        .stats-label { font-size: 8px; color: #666; }
        .data-table { width: 100%; border-collapse: collapse; font-size: 8px; }
        .data-table th { background: #7c3aed; color: white; padding: 6px 4px; text-align: left; font-weight: bold; }
        .data-table td { padding: 5px 4px; border: 1px solid #dee2e6; }
        .data-table tbody tr:nth-child(even) { background: #f8f9fa; }
        .status-paid { color: #16a34a; }
        .status-pending { color: #d97706; }
        .or-number { font-weight: bold; color: #16a34a; background: #d1fae5; padding: 4px 8px; border-radius: 4px; border: 1px solid #10b981; }
        .sticker-number { font-weight: bold; color: #7c3aed; background: #ede9fe; padding: 4px 8px; border-radius: 4px; border: 1px solid #a78bfa; }
        .or-pending { color: #9ca3af; font-style: italic; }
        .footer { margin-top: 20px; text-align: center; color: #666; font-size: 8px; border-top: 1px solid #dee2e6; padding-top: 10px; }
        .peso { font-family: "DejaVu Sans", Arial, sans-serif; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Vehicle Passes Report</h1>
        <p>PRODAXSYS - Camarines Sur Polytechnic Colleges</p>
        <p>Generated: ' . $generatedDate . '</p>
    </div>

    <div class="info-box">
        <table style="width: 100%;">
            <tr>
                <td style="width: 50%; vertical-align: top;">
                    <strong>Cashier:</strong> ' . htmlspecialchars($cashierInfo['name']) . '<br>
                    <strong>Report Date:</strong> ' . date('F j, Y') . '
                </td>
                <td style="width: 50%; vertical-align: top; text-align: right;">
                    <strong>Filters:</strong> ' . htmlspecialchars($filterText) . '<br>
                    <strong>Total Records:</strong> ' . $totalPasses . '
                </td>
            </tr>
        </table>
    </div>

    <table class="stats-table">
        <tr>
            <td>
                <div class="stats-number">' . number_format($statistics['total']) . '</div>
                <div class="stats-label">Total Approved</div>
            </td>
            <td>
                <div class="stats-number peso">&#8369;' . number_format($statistics['total_revenue'], 2) . '</div>
                <div class="stats-label">Total Value</div>
            </td>
            <td>
                <div class="stats-number">' . number_format($statistics['paid']) . '</div>
                <div class="stats-label">Paid (OR Entered)</div>
            </td>
            <td>
                <div class="stats-number">' . number_format($statistics['pending']) . '</div>
                <div class="stats-label">Pending Payment</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 10%;">Application #</th>
                <th style="width: 12%;">Applicant</th>
                <th style="width: 9%;">CSPC ID</th>
                <th style="width: 9%;">Plate #</th>
                <th style="width: 14%;">Vehicle</th>
                <th style="width: 7%;">Type</th>
                <th style="width: 7%;">Price</th>
                <th style="width: 9%;">Sticker #</th>
                <th style="width: 9%;">OR Number</th>
                <th style="width: 7%;">Status</th>
                <th style="width: 7%;">Date</th>
            </tr>
        </thead>
        <tbody>';

        if (empty($vehiclePasses)) {
            $html .= '<tr><td colspan="11" style="text-align: center; padding: 30px; color: #666;">No vehicle passes found</td></tr>';
        } else {
            foreach ($vehiclePasses as $vp) {
                $isPaid = !empty($vp['or_number']);
                $statusClass = $isPaid ? 'status-paid' : 'status-pending';
                $statusText = $isPaid ? 'Paid' : 'Pending';
                $vehicle = trim(($vp['vehicle_make'] ?? '') . ' ' . ($vp['vehicle_model'] ?? '') . ' ' . ($vp['vehicle_year'] ?? ''));
                $vehicle = $vehicle ?: 'N/A';

                $html .= '<tr>
                    <td>' . htmlspecialchars($vp['application_number'] ?? 'N/A') . '</td>
                    <td>' . htmlspecialchars($vp['student_name'] ?? 'N/A') . '</td>
                    <td>' . htmlspecialchars($vp['cspc_id'] ?? 'N/A') . '</td>
                    <td>' . htmlspecialchars($vp['plate_number'] ?? 'N/A') . '</td>
                    <td>' . htmlspecialchars(strlen($vehicle) > 25 ? substr($vehicle, 0, 22) . '...' : $vehicle) . '</td>
                    <td>' . ucfirst($vp['applicant_type'] ?? 'N/A') . '</td>
                    <td class="peso">&#8369;' . number_format($vp['price'] ?? 0, 2) . '</td>
                    <td>' . (!empty($vp['sticker_number']) ? '<span class="sticker-number">' . htmlspecialchars($vp['sticker_number']) . '</span>' : '<span class="or-pending">-</span>') . '</td>
                    <td>' . (!empty($vp['or_number']) ? '<span class="or-number">' . htmlspecialchars($vp['or_number']) . '</span>' : '<span class="or-pending">Pending</span>') . '</td>
                    <td class="' . $statusClass . '">' . $statusText . '</td>
                    <td>' . ($vp['created_at'] ? date('M j, Y', strtotime($vp['created_at'])) : 'N/A') . '</td>
                </tr>';
            }
        }

        $html .= '</tbody>
    </table>

    <div class="footer">
        <p>Generated by PRODAXSYS Cashier System | ' . date('Y') . ' CSPC</p>
    </div>
</body>
</html>';

        return $html;
    }

    /**
     * Generate Vehicle Passes CSV
     */
    private function generateVehiclePassesCSV($vehiclePasses, $statistics = null, $errorMessage = null)
    {
        if ($statistics === null) {
            $statistics = $this->getVehiclePassStats();
        }

        $filename = 'Vehicle_Passes_' . date('Y-m-d_H-i-s') . '.csv';

        $this->response->setHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->response->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"');

        $csvContent = "\xEF\xBB\xBF"; // UTF-8 BOM
        $output = fopen('php://temp', 'r+');

        fputcsv($output, ['Vehicle Passes Report - Generated: ' . date('Y-m-d H:i:s')]);
        if ($errorMessage) {
            fputcsv($output, ['ERROR: ' . $errorMessage]);
        }
        fputcsv($output, ['']);
        fputcsv($output, ['STATISTICS']);
        fputcsv($output, ['Total Approved', $statistics['total']]);
        fputcsv($output, ['Total Value', 'PHP ' . number_format($statistics['total_revenue'], 2)]);
        fputcsv($output, ['Paid', $statistics['paid']]);
        fputcsv($output, ['Pending Payment', $statistics['pending']]);
        fputcsv($output, ['']);

        fputcsv($output, [
            'Application Number',
            'Applicant Name',
            'CSPC ID',
            'Email',
            'Applicant Type',
            'Plate Number',
            'Vehicle Make',
            'Vehicle Model',
            'Vehicle Year',
            'Vehicle Color',
            'License Number',
            'Price',
            'Sticker Number',
            'Sticker Valid Until',
            'OR Number',
            'OR Entered At',
            'Status',
            'Approval Stage',
            'Application Date',
            'Approved Date'
        ]);

        foreach ($vehiclePasses as $vp) {
            fputcsv($output, [
                $vp['application_number'] ?? 'N/A',
                $vp['student_name'] ?? 'N/A',
                $vp['cspc_id'] ?? 'N/A',
                $vp['student_email'] ?? 'N/A',
                ucfirst($vp['applicant_type'] ?? 'N/A'),
                $vp['plate_number'] ?? 'N/A',
                $vp['vehicle_make'] ?? 'N/A',
                $vp['vehicle_model'] ?? 'N/A',
                $vp['vehicle_year'] ?? 'N/A',
                $vp['vehicle_color'] ?? 'N/A',
                $vp['license_number'] ?? 'N/A',
                'PHP ' . number_format($vp['price'] ?? 0, 2),
                $vp['sticker_number'] ?? 'N/A',
                $vp['sticker_valid_until'] ?? 'N/A',
                $vp['or_number'] ?? 'N/A',
                $vp['or_number_entered_at'] ?? 'N/A',
                ucfirst($vp['status'] ?? 'N/A'),
                ucfirst(str_replace('_', ' ', $vp['approval_stage'] ?? 'N/A')),
                $vp['created_at'] ? date('Y-m-d H:i:s', strtotime($vp['created_at'])) : 'N/A',
                $vp['approved_at'] ? date('Y-m-d H:i:s', strtotime($vp['approved_at'])) : 'N/A'
            ]);
        }

        rewind($output);
        $csvContent .= stream_get_contents($output);
        fclose($output);

        return $this->response->setBody($csvContent);
    }
}
