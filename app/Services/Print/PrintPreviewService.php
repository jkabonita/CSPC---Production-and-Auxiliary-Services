<?php

namespace App\Services\Print;

use App\Services\PDFService;

class PrintPreviewService
{
    private $pdfService;
    private $request;
    private $response;
    
    public function __construct()
    {
        $this->pdfService = new PDFService();
        $this->request = service('request');
        $this->response = service('response');
    }
    
    /**
     * Generate print preview with options for PDF, Print, or Cancel
     */
    public function generatePreview(string $type, array $data = [], array $options = [])
    {
        $previewData = [
            'type' => $type,
            'data' => $data,
            'options' => array_merge([
                'title' => 'Print Preview',
                'showPrintButton' => true,
                'showPDFButton' => true,
                'showCancelButton' => true,
                'orientation' => 'portrait',
                'paperSize' => 'A4'
            ], $options),
            'timestamp' => time(),
            'preview_id' => $this->generatePreviewId()
        ];
        
        // Store preview data in session for later retrieval
        session()->set('print_preview_' . $previewData['preview_id'], $previewData);
        
        return $this->renderPreview($previewData);
    }
    
    /**
     * Handle print preview actions (print, pdf, cancel)
     */
    public function handlePreviewAction(string $action, string $previewId)
    {
        $previewData = session()->get('print_preview_' . $previewId);
        
        if (!$previewData) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Preview data not found or has expired'
            ])->setStatusCode(404);
        }
        
        try {
            switch ($action) {
                case 'print':
                    return $this->processPrint($previewData);
                case 'pdf':
                    return $this->processPDF($previewData);
                case 'cancel':
                    return $this->processCancel($previewId);
                default:
                    throw new \InvalidArgumentException('Invalid action: ' . $action);
            }
        } catch (\Exception $e) {
            log_message('error', '[PRINT-PREVIEW] Action failed: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Action failed: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }
    
    /**
     * Generate specific preview content based on type
     */
    private function renderPreview(array $previewData): string
    {
        $type = $previewData['type'];
        $data = $previewData['data'];
        $options = $previewData['options'];
        
        switch ($type) {
            case 'receipt':
                return $this->renderReceiptPreview($data, $options, $previewData['preview_id']);
            case 'sales_report':
                return $this->renderSalesReportPreview($data, $options, $previewData['preview_id']);
            case 'financial_report':
                return $this->renderFinancialReportPreview($data, $options, $previewData['preview_id']);
            case 'product_report':
                return $this->renderProductReportPreview($data, $options, $previewData['preview_id']);
            case 'customer_report':
                return $this->renderCustomerReportPreview($data, $options, $previewData['preview_id']);
            case 'vehicle_pass_report':
                return $this->renderVehiclePassReportPreview($data, $options, $previewData['preview_id']);
            case 'custom':
                return $this->renderCustomPreview($data, $options, $previewData['preview_id']);
            default:
                throw new \InvalidArgumentException('Unsupported preview type: ' . $type);
        }
    }
    
    /**
     * Render receipt preview
     */
    private function renderReceiptPreview(array $data, array $options, string $previewId): string
    {
        $order = $data['order'] ?? [];
        $orderItems = $data['orderItems'] ?? [];
        $studentInfo = $data['studentInfo'] ?? [];
        $cashier = $data['cashier'] ?? [];
        
        return view('print/preview/receipt', [
            'order' => $order,
            'orderItems' => $orderItems,
            'studentInfo' => $studentInfo,
            'cashier' => $cashier,
            'options' => $options,
            'preview_id' => $previewId
        ]);
    }
    
    /**
     * Render sales report preview
     */
    private function renderSalesReportPreview(array $data, array $options, string $previewId): string
    {
        return view('print/preview/sales_report', [
            'salesData' => $data['salesData'] ?? [],
            'startDate' => $data['startDate'] ?? '',
            'endDate' => $data['endDate'] ?? '',
            'options' => $options,
            'preview_id' => $previewId
        ]);
    }
    
    /**
     * Render financial report preview
     */
    private function renderFinancialReportPreview(array $data, array $options, string $previewId): string
    {
        return view('print/preview/financial_report', [
            'financialData' => $data['financialData'] ?? [],
            'startDate' => $data['startDate'] ?? '',
            'endDate' => $data['endDate'] ?? '',
            'options' => $options,
            'preview_id' => $previewId
        ]);
    }
    
    /**
     * Render product report preview
     */
    private function renderProductReportPreview(array $data, array $options, string $previewId): string
    {
        return view('print/preview/product_report', [
            'productData' => $data['productData'] ?? [],
            'startDate' => $data['startDate'] ?? '',
            'endDate' => $data['endDate'] ?? '',
            'options' => $options,
            'preview_id' => $previewId
        ]);
    }
    
    /**
     * Render customer report preview
     */
    private function renderCustomerReportPreview(array $data, array $options, string $previewId): string
    {
        return view('print/preview/customer_report', [
            'customerData' => $data['customerData'] ?? [],
            'startDate' => $data['startDate'] ?? '',
            'endDate' => $data['endDate'] ?? '',
            'options' => $options,
            'preview_id' => $previewId
        ]);
    }
    
    /**
     * Render vehicle pass report preview
     */
    private function renderVehiclePassReportPreview(array $data, array $options, string $previewId): string
    {
        return view('print/preview/vehicle_pass_report', [
            'applications' => $data['applications'] ?? [],
            'statistics' => $data['statistics'] ?? [],
            'options' => $options,
            'preview_id' => $previewId
        ]);
    }
    
    /**
     * Render custom preview with provided HTML
     */
    private function renderCustomPreview(array $data, array $options, string $previewId): string
    {
        return view('print/preview/custom', [
            'content' => $data['content'] ?? '',
            'title' => $data['title'] ?? 'Print Preview',
            'options' => $options,
            'preview_id' => $previewId
        ]);
    }
    
    /**
     * Process print action
     */
    private function processPrint(array $previewData)
    {
        // Generate printable HTML
        $printableContent = $this->generatePrintableContent($previewData);
        
        // Clean up session data
        session()->remove('print_preview_' . $previewData['preview_id']);
        
        return $this->response->setJSON([
            'success' => true,
            'action' => 'print',
            'content' => $printableContent,
            'message' => 'Print content generated successfully'
        ]);
    }
    
    /**
     * Process PDF generation
     */
    private function processPDF(array $previewData)
    {
        $type = $previewData['type'];
        $data = $previewData['data'];
        
        try {
            switch ($type) {
                case 'receipt':
                    $pdfResponse = $this->pdfService->generateStudentReceipt(
                        $data['order'] ?? [],
                        $data['studentInfo'] ?? []
                    );
                    break;
                case 'sales_report':
                    $pdfResponse = $this->pdfService->generateSalesReport(
                        $data['salesData'] ?? [],
                        $data['startDate'] ?? '',
                        $data['endDate'] ?? ''
                    );
                    break;
                case 'financial_report':
                    $pdfResponse = $this->pdfService->generateFinancialReport(
                        $data['financialData'] ?? [],
                        $data['startDate'] ?? '',
                        $data['endDate'] ?? ''
                    );
                    break;
                case 'product_report':
                    $pdfResponse = $this->pdfService->generateProductReport(
                        $data['productData'] ?? [],
                        $data['startDate'] ?? '',
                        $data['endDate'] ?? ''
                    );
                    break;
                case 'customer_report':
                    $pdfResponse = $this->pdfService->generateCustomerReport(
                        $data['customerData'] ?? [],
                        $data['startDate'] ?? '',
                        $data['endDate'] ?? ''
                    );
                    break;
                case 'vehicle_pass_report':
                    $pdfResponse = $this->pdfService->generateVehiclePassReport(
                        $data['applications'] ?? [],
                        $data['statistics'] ?? []
                    );
                    break;
                default:
                    throw new \InvalidArgumentException('PDF generation not supported for type: ' . $type);
            }
            
            // Clean up session data
            session()->remove('print_preview_' . $previewData['preview_id']);
            
            return $pdfResponse;
            
        } catch (\Exception $e) {
            log_message('error', '[PRINT-PREVIEW] PDF generation failed: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Process cancel action
     */
    private function processCancel(string $previewId)
    {
        // Clean up session data
        session()->remove('print_preview_' . $previewId);
        
        return $this->response->setJSON([
            'success' => true,
            'action' => 'cancel',
            'message' => 'Preview cancelled successfully'
        ]);
    }
    
    /**
     * Generate printable content for browser printing
     */
    private function generatePrintableContent(array $previewData): string
    {
        $type = $previewData['type'];
        $data = $previewData['data'];
        $options = $previewData['options'];
        
        // Generate the content based on type
        switch ($type) {
            case 'receipt':
                return $this->generatePrintableReceipt($data, $options);
            case 'sales_report':
                return $this->generatePrintableSalesReport($data, $options);
            case 'financial_report':
                return $this->generatePrintableFinancialReport($data, $options);
            case 'product_report':
                return $this->generatePrintableProductReport($data, $options);
            case 'customer_report':
                return $this->generatePrintableCustomerReport($data, $options);
            case 'vehicle_pass_report':
                return $this->generatePrintableVehiclePassReport($data, $options);
            default:
                return $this->generatePrintableCustom($data, $options);
        }
    }
    
    /**
     * Generate printable receipt content
     */
    private function generatePrintableReceipt(array $data, array $options): string
    {
        return view('print/printable/receipt', [
            'order' => $data['order'] ?? [],
            'orderItems' => $data['orderItems'] ?? [],
            'studentInfo' => $data['studentInfo'] ?? [],
            'cashier' => $data['cashier'] ?? [],
            'options' => $options
        ]);
    }
    
    /**
     * Generate printable sales report content
     */
    private function generatePrintableSalesReport(array $data, array $options): string
    {
        return view('print/printable/sales_report', [
            'salesData' => $data['salesData'] ?? [],
            'startDate' => $data['startDate'] ?? '',
            'endDate' => $data['endDate'] ?? '',
            'options' => $options
        ]);
    }
    
    /**
     * Generate printable financial report content
     */
    private function generatePrintableFinancialReport(array $data, array $options): string
    {
        return view('print/printable/financial_report', [
            'financialData' => $data['financialData'] ?? [],
            'startDate' => $data['startDate'] ?? '',
            'endDate' => $data['endDate'] ?? '',
            'options' => $options
        ]);
    }
    
    /**
     * Generate printable product report content
     */
    private function generatePrintableProductReport(array $data, array $options): string
    {
        return view('print/printable/product_report', [
            'productData' => $data['productData'] ?? [],
            'startDate' => $data['startDate'] ?? '',
            'endDate' => $data['endDate'] ?? '',
            'options' => $options
        ]);
    }
    
    /**
     * Generate printable customer report content
     */
    private function generatePrintableCustomerReport(array $data, array $options): string
    {
        return view('print/printable/customer_report', [
            'customerData' => $data['customerData'] ?? [],
            'startDate' => $data['startDate'] ?? '',
            'endDate' => $data['endDate'] ?? '',
            'options' => $options
        ]);
    }
    
    /**
     * Generate printable vehicle pass report content
     */
    private function generatePrintableVehiclePassReport(array $data, array $options): string
    {
        return view('print/printable/vehicle_pass_report', [
            'applications' => $data['applications'] ?? [],
            'statistics' => $data['statistics'] ?? [],
            'options' => $options
        ]);
    }
    
    /**
     * Generate printable custom content
     */
    private function generatePrintableCustom(array $data, array $options): string
    {
        return view('print/printable/custom', [
            'content' => $data['content'] ?? '',
            'title' => $data['title'] ?? 'Print Document',
            'options' => $options
        ]);
    }
    
    /**
     * Generate unique preview ID
     */
    private function generatePreviewId(): string
    {
        return 'preview_' . uniqid() . '_' . time();
    }
    
    /**
     * Clean up expired preview sessions
     */
    public function cleanupExpiredPreviews(): void
    {
        $session = session();
        $allSessions = $session->get();
        $cutoffTime = time() - (30 * 60); // 30 minutes ago
        
        foreach ($allSessions as $key => $value) {
            if (strpos($key, 'print_preview_') === 0 && is_array($value)) {
                if (isset($value['timestamp']) && $value['timestamp'] < $cutoffTime) {
                    $session->remove($key);
                }
            }
        }
    }
}