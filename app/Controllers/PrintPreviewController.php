<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Services\Print\PrintPreviewService;

class PrintPreviewController extends BaseController
{
    protected $printPreviewService;
    
    public function __construct()
    {
        $this->printPreviewService = new PrintPreviewService();
    }
    
    /**
     * Generate print preview for various document types
     */
    public function preview()
    {
        try {
            $type = $this->request->getPost('type') ?? $this->request->getGet('type');
            $data = $this->request->getPost('data') ?? $this->request->getGet('data') ?? [];
            $options = $this->request->getPost('options') ?? $this->request->getGet('options') ?? [];
            
            if (!$type) {
                throw new \InvalidArgumentException('Document type is required');
            }
            
            // Validate and sanitize input data
            $data = $this->validateAndSanitizeData($type, $data);
            $options = $this->validateAndSanitizeOptions($options);
            
            // Generate preview
            $previewHtml = $this->printPreviewService->generatePreview($type, $data, $options);
            
            // Return preview HTML
            return $this->response
                ->setContentType('text/html')
                ->setBody($previewHtml);
                
        } catch (\Exception $e) {
            log_message('error', '[PRINT-PREVIEW] Preview generation failed: ' . $e->getMessage());
            
            return $this->response
                ->setJSON([
                    'success' => false,
                    'message' => 'Preview generation failed: ' . $e->getMessage()
                ])
                ->setStatusCode(500);
        }
    }
    
    /**
     * Handle preview actions (print, pdf, cancel)
     */
    public function action($action = null, $previewId = null)
    {
        try {
            if (!$action || !$previewId) {
                throw new \InvalidArgumentException('Action and preview ID are required');
            }
            
            return $this->printPreviewService->handlePreviewAction($action, $previewId);
            
        } catch (\Exception $e) {
            log_message('error', '[PRINT-PREVIEW] Action failed: ' . $e->getMessage());
            
            return $this->response
                ->setJSON([
                    'success' => false,
                    'message' => 'Action failed: ' . $e->getMessage()
                ])
                ->setStatusCode(500);
        }
    }
    
    /**
     * Quick receipt preview endpoint
     */
    public function receiptPreview()
    {
        try {
            // Get order data from request
            $orderId = $this->request->getPost('order_id') ?? $this->request->getGet('order_id');
            
            if (!$orderId) {
                throw new \InvalidArgumentException('Order ID is required');
            }
            
            // Load order data
            $orderData = $this->loadOrderData($orderId);
            
            // Generate preview
            $previewHtml = $this->printPreviewService->generatePreview('receipt', $orderData, [
                'title' => 'Receipt Preview - Order #' . ($orderData['order']['order_number'] ?? $orderId),
                'paperSize' => 'A4',
                'orientation' => 'portrait'
            ]);
            
            return $this->response
                ->setContentType('text/html')
                ->setBody($previewHtml);
                
        } catch (\Exception $e) {
            log_message('error', '[PRINT-PREVIEW] Receipt preview failed: ' . $e->getMessage());
            
            return $this->response
                ->setJSON([
                    'success' => false,
                    'message' => 'Receipt preview failed: ' . $e->getMessage()
                ])
                ->setStatusCode(500);
        }
    }
    
    /**
     * Quick report preview endpoint
     */
    public function reportPreview()
    {
        if (!session()->get('admin_logged_in') && !session()->get('gsu_admin_logged_in') && !session()->get('cashier_logged_in')) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Staff access required']);
        }
        try {
            $reportType = $this->request->getPost('report_type') ?? $this->request->getGet('report_type');
            $reportData = $this->request->getPost('report_data') ?? $this->request->getGet('report_data') ?? [];
            
            if (!$reportType) {
                throw new \InvalidArgumentException('Report type is required');
            }
            
            // Load report data based on type
            $data = $this->loadReportData($reportType, $reportData);
            
            // Determine title and options based on report type
            $options = $this->getReportOptions($reportType, $reportData);
            
            // Generate preview
            $previewHtml = $this->printPreviewService->generatePreview($reportType, $data, $options);
            
            return $this->response
                ->setContentType('text/html')
                ->setBody($previewHtml);
                
        } catch (\Exception $e) {
            log_message('error', '[PRINT-PREVIEW] Report preview failed: ' . $e->getMessage());
            
            return $this->response
                ->setJSON([
                    'success' => false,
                    'message' => 'Report preview failed: ' . $e->getMessage()
                ])
                ->setStatusCode(500);
        }
    }
    
    /**
     * Cleanup expired preview sessions
     */
    public function cleanup()
    {
        try {
            $this->printPreviewService->cleanupExpiredPreviews();
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Cleanup completed successfully'
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[PRINT-PREVIEW] Cleanup failed: ' . $e->getMessage());
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cleanup failed: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }
    
    /**
     * Validate and sanitize input data based on document type
     */
    private function validateAndSanitizeData(string $type, array $data): array
    {
        switch ($type) {
            case 'receipt':
                return $this->validateReceiptData($data);
            case 'sales_report':
                return $this->validateSalesReportData($data);
            case 'financial_report':
                return $this->validateFinancialReportData($data);
            case 'product_report':
                return $this->validateProductReportData($data);
            case 'customer_report':
                return $this->validateCustomerReportData($data);
            case 'vehicle_pass_report':
                return $this->validateVehiclePassReportData($data);
            default:
                return $data; // Custom data, minimal validation
        }
    }
    
    /**
     * Validate and sanitize options
     */
    private function validateAndSanitizeOptions(array $options): array
    {
        $defaultOptions = [
            'title' => 'Print Preview',
            'showPrintButton' => true,
            'showPDFButton' => true,
            'showCancelButton' => true,
            'orientation' => 'portrait',
            'paperSize' => 'A4'
        ];
        
        $validatedOptions = array_merge($defaultOptions, $options);
        
        // Validate specific values
        if (!in_array($validatedOptions['orientation'], ['portrait', 'landscape'])) {
            $validatedOptions['orientation'] = 'portrait';
        }
        
        if (!in_array($validatedOptions['paperSize'], ['A4', 'Letter', 'Legal'])) {
            $validatedOptions['paperSize'] = 'A4';
        }
        
        return $validatedOptions;
    }
    
    /**
     * Validate receipt data
     */
    private function validateReceiptData(array $data): array
    {
        $validated = [
            'order' => $data['order'] ?? [],
            'orderItems' => $data['orderItems'] ?? [],
            'studentInfo' => $data['studentInfo'] ?? [],
            'cashier' => $data['cashier'] ?? []
        ];
        
        // Ensure required fields have defaults
        if (empty($validated['order']['order_number'])) {
            $validated['order']['order_number'] = 'N/A';
        }
        
        if (empty($validated['order']['created_at'])) {
            $validated['order']['created_at'] = date('Y-m-d H:i:s');
        }
        
        return $validated;
    }
    
    /**
     * Validate sales report data
     */
    private function validateSalesReportData(array $data): array
    {
        return [
            'salesData' => $data['salesData'] ?? [],
            'startDate' => $data['startDate'] ?? date('Y-m-d', strtotime('-30 days')),
            'endDate' => $data['endDate'] ?? date('Y-m-d')
        ];
    }
    
    /**
     * Validate financial report data
     */
    private function validateFinancialReportData(array $data): array
    {
        return [
            'financialData' => $data['financialData'] ?? [],
            'startDate' => $data['startDate'] ?? date('Y-m-d', strtotime('-30 days')),
            'endDate' => $data['endDate'] ?? date('Y-m-d')
        ];
    }
    
    /**
     * Validate product report data
     */
    private function validateProductReportData(array $data): array
    {
        return [
            'productData' => $data['productData'] ?? [],
            'startDate' => $data['startDate'] ?? date('Y-m-d', strtotime('-30 days')),
            'endDate' => $data['endDate'] ?? date('Y-m-d')
        ];
    }
    
    /**
     * Validate customer report data
     */
    private function validateCustomerReportData(array $data): array
    {
        return [
            'customerData' => $data['customerData'] ?? [],
            'startDate' => $data['startDate'] ?? date('Y-m-d', strtotime('-30 days')),
            'endDate' => $data['endDate'] ?? date('Y-m-d')
        ];
    }
    
    /**
     * Validate vehicle pass report data
     */
    private function validateVehiclePassReportData(array $data): array
    {
        return [
            'applications' => $data['applications'] ?? [],
            'statistics' => $data['statistics'] ?? []
        ];
    }
    
    /**
     * Load order data for receipt preview
     */
    private function loadOrderData(int $orderId): array
    {
        $orderModel = new \App\Models\OrderModel();
        $orderItemModel = new \App\Models\OrderItemModel();
        $studentAuthModel = new \App\Models\StudentAuthModel();
        $studentProfileModel = new \App\Models\StudentProfileModel();
        
        // Get order
        $order = $orderModel->find($orderId);
        if (!$order) {
            throw new \RuntimeException('Order not found');
        }

        if (!session()->get('admin_logged_in') && !session()->get('cashier_logged_in')
            && !session()->get('gsu_admin_logged_in')
            && (int) $order['student_id'] !== (int) session()->get('student_id')) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        
        // Get order items
        $orderItems = $orderItemModel->where('order_id', $orderId)->findAll();
        
        // Get student info
        $studentAuth = $studentAuthModel->find($order['student_id']);
        $studentProfile = $studentProfileModel->where('student_id', $order['student_id'])->first();
        
        $studentInfo = [];
        if ($studentAuth) {
            $studentInfo['auth_email'] = $studentAuth['email'];
        }
        if ($studentProfile) {
            $studentInfo = array_merge($studentInfo, $studentProfile);
        }
        
        return [
            'order' => $order,
            'orderItems' => $orderItems,
            'studentInfo' => $studentInfo,
            'cashier' => ['name' => 'System'] // Default cashier info
        ];
    }
    
    /**
     * Load report data based on type
     */
    private function loadReportData(string $reportType, array $params): array
    {
        switch ($reportType) {
            case 'sales_report':
                return $this->loadSalesReportData($params);
            case 'financial_report':
                return $this->loadFinancialReportData($params);
            case 'product_report':
                return $this->loadProductReportData($params);
            case 'customer_report':
                return $this->loadCustomerReportData($params);
            case 'vehicle_pass_report':
                return $this->loadVehiclePassReportData($params);
            default:
                return [];
        }
    }
    
    /**
     * Load sales report data
     */
    private function loadSalesReportData(array $params): array
    {
        // Implement sales data loading logic
        // For now, return sample data
        return [
            'salesData' => [],
            'startDate' => $params['start_date'] ?? date('Y-m-d', strtotime('-30 days')),
            'endDate' => $params['end_date'] ?? date('Y-m-d')
        ];
    }
    
    /**
     * Load financial report data
     */
    private function loadFinancialReportData(array $params): array
    {
        // Implement financial data loading logic
        return [
            'financialData' => [],
            'startDate' => $params['start_date'] ?? date('Y-m-d', strtotime('-30 days')),
            'endDate' => $params['end_date'] ?? date('Y-m-d')
        ];
    }
    
    /**
     * Load product report data
     */
    private function loadProductReportData(array $params): array
    {
        // Implement product data loading logic
        return [
            'productData' => [],
            'startDate' => $params['start_date'] ?? date('Y-m-d', strtotime('-30 days')),
            'endDate' => $params['end_date'] ?? date('Y-m-d')
        ];
    }
    
    /**
     * Load customer report data
     */
    private function loadCustomerReportData(array $params): array
    {
        // Implement customer data loading logic
        return [
            'customerData' => [],
            'startDate' => $params['start_date'] ?? date('Y-m-d', strtotime('-30 days')),
            'endDate' => $params['end_date'] ?? date('Y-m-d')
        ];
    }
    
    /**
     * Load vehicle pass report data
     */
    private function loadVehiclePassReportData(array $params): array
    {
        // Implement vehicle pass data loading logic
        return [
            'applications' => [],
            'statistics' => []
        ];
    }
    
    /**
     * Get report options based on type
     */
    private function getReportOptions(string $reportType, array $params): array
    {
        $baseOptions = [
            'showPrintButton' => true,
            'showPDFButton' => true,
            'showCancelButton' => true
        ];
        
        switch ($reportType) {
            case 'sales_report':
                return array_merge($baseOptions, [
                    'title' => 'Sales Report Preview',
                    'orientation' => 'landscape',
                    'paperSize' => 'A4'
                ]);
            case 'financial_report':
                return array_merge($baseOptions, [
                    'title' => 'Financial Report Preview',
                    'orientation' => 'portrait',
                    'paperSize' => 'A4'
                ]);
            case 'product_report':
                return array_merge($baseOptions, [
                    'title' => 'Product Report Preview',
                    'orientation' => 'landscape',
                    'paperSize' => 'A4'
                ]);
            case 'customer_report':
                return array_merge($baseOptions, [
                    'title' => 'Customer Report Preview',
                    'orientation' => 'portrait',
                    'paperSize' => 'A4'
                ]);
            case 'vehicle_pass_report':
                return array_merge($baseOptions, [
                    'title' => 'Vehicle Pass Report Preview',
                    'orientation' => 'landscape',
                    'paperSize' => 'A4'
                ]);
            default:
                return array_merge($baseOptions, [
                    'title' => 'Document Preview',
                    'orientation' => 'portrait',
                    'paperSize' => 'A4'
                ]);
        }
    }
}
