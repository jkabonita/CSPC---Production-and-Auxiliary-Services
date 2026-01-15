<?php

namespace App\Controllers;

use App\Models\OrderModel;
use App\Models\OrderItemModel;
use App\Models\VehiclePassModel;
use App\Models\StudentProfileModel;
use App\Services\QRCodeService;
use CodeIgniter\HTTP\ResponseInterface;

class AdminQRController extends BaseController
{
    private QRCodeService $qrService;
    private OrderModel $orderModel;
    private OrderItemModel $orderItemModel;
    private VehiclePassModel $vehiclePassModel;
    private StudentProfileModel $studentProfileModel;

    public function __construct()
    {
        $this->qrService = new QRCodeService();
        $this->orderModel = new OrderModel();
        $this->orderItemModel = new OrderItemModel();
        $this->vehiclePassModel = new VehiclePassModel();
        $this->studentProfileModel = new StudentProfileModel();
    }

    /**
     * Lookup application data by application number
     */
    public function lookupApplication(): ResponseInterface
    {
        if (!$this->isAdmin()) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Access denied'
            ]);
        }

        $jsonData = $this->request->getJSON(true);
        $applicationNumber = $jsonData['application_number'] ?? null;

        if (!$applicationNumber) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Application number is required'
            ]);
        }

        try {
            log_message('info', 'AdminQR: Looking up application: ' . $applicationNumber);

            // Find application by application number
            $application = $this->vehiclePassModel
                ->where('application_number', $applicationNumber)
                ->first();

            if (!$application) {
                return $this->response->setJSON([
                    'success' => false,
                    'type' => 'vehicle_pass',
                    'data' => null,
                    'error' => 'Application not found in database',
                    'message' => 'No application found with number: ' . $applicationNumber
                ]);
            }

            // Get student information
            $studentProfile = $this->studentProfileModel
                ->where('student_id', $application['student_id'])
                ->first();

            // Enhance application data with student info
            $enhancedApplication = $application;
            if ($studentProfile) {
                $enhancedApplication['student_name'] = $studentProfile['name'];
                $enhancedApplication['student_id_number'] = $studentProfile['student_id_number'];
                $enhancedApplication['program'] = $studentProfile['program'];
                $enhancedApplication['college'] = $studentProfile['college'];
            }

            log_message('info', 'AdminQR: Application found - Status: ' . $application['status']);

            return $this->response->setJSON([
                'success' => true,
                'type' => 'vehicle_pass',
                'data' => $enhancedApplication,
                'application' => $enhancedApplication, // Keep both for compatibility
                'message' => 'Application found successfully'
            ]);

        } catch (\Exception $e) {
            log_message('error', 'AdminQR Application Lookup Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'type' => 'vehicle_pass',
                'data' => null,
                'error' => 'Database error occurred while looking up application',
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Lookup order data by order identifier (order number or ID)
     */
    public function lookupOrder(): ResponseInterface
    {
        if (!$this->isAdmin()) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Access denied'
            ]);
        }

        $jsonData = $this->request->getJSON(true);
        $orderIdentifier = $jsonData['order_identifier'] ?? null;

        if (!$orderIdentifier) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Order identifier is required'
            ]);
        }

        try {
            log_message('info', 'AdminQR: Looking up order: ' . $orderIdentifier);

            $order = null;

            // Try to find by order number first
            if (preg_match('/^ORD-\d{8}-\d{4}$/', $orderIdentifier)) {
                $order = $this->orderModel
                    ->where('order_number', $orderIdentifier)
                    ->first();
                log_message('info', 'AdminQR: Searching by order number (ORD format)');
            } 
            // Try to find by order ID if it's numeric
            elseif (is_numeric($orderIdentifier)) {
                $order = $this->orderModel->find((int)$orderIdentifier);
                log_message('info', 'AdminQR: Searching by order ID (numeric)');
            }
            // Try to find by order number (any format)
            else {
                $order = $this->orderModel
                    ->where('order_number', $orderIdentifier)
                    ->first();
                log_message('info', 'AdminQR: Searching by order number (any format)');
            }

            if (!$order) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Order not found in database',
                    'message' => 'No order found with identifier: ' . $orderIdentifier
                ]);
            }

            // Get student information
            $studentProfile = $this->studentProfileModel
                ->where('student_id', $order['student_id'])
                ->first();

            // Get order items
            $orderItems = $this->orderItemModel
                ->where('order_id', $order['id'])
                ->findAll();

            // Enhance order data with student info and items
            $enhancedOrder = $order;
            if ($studentProfile) {
                $enhancedOrder['student_name'] = $studentProfile['name'];
                $enhancedOrder['student_id_number'] = $studentProfile['student_id_number'];
                $enhancedOrder['program'] = $studentProfile['program'];
                $enhancedOrder['college'] = $studentProfile['college'];
            }
            $enhancedOrder['items'] = $orderItems;
            $enhancedOrder['total_items'] = count($orderItems);

            log_message('info', 'AdminQR: Order found - Status: ' . $order['status'] . ', Total: ' . $order['total_amount']);

            return $this->response->setJSON([
                'success' => true,
                'order' => $enhancedOrder,
                'message' => 'Order found successfully'
            ]);

        } catch (\Exception $e) {
            log_message('error', 'AdminQR Order Lookup Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Database error occurred while looking up order',
                'message' => $e->getMessage()
            ]);
        }
    }
    public function scanner(): string
    {
        // Check if user is admin (implement your admin check logic)
        if (!$this->isAdmin()) {
            return redirect()->to('/login')->with('error', 'Access denied. Admin privileges required.');
        }

        return view('admin/qr_scanner', [
            'title' => 'QR Code Scanner - Admin Dashboard'
        ]);
    }

    /**
     * Handle QR Code Upload and Scanning
     */
    public function uploadScan(): ResponseInterface
    {
        if (!$this->isAdmin()) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Access denied!'
            ]);
        }

        try {
            $file = $this->request->getFile('qr_image');
            
            if (!$file || !$file->isValid()) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'No valid file uploaded'
                ]);
            }

            log_message('info', 'AdminQR: Processing uploaded QR image: ' . $file->getName());

            // Convert to array format for QRCodeService
            $uploadedFile = [
                'name' => $file->getName(),
                'type' => $file->getMimeType(),
                'tmp_name' => $file->getTempName(),
                'error' => $file->getError(),
                'size' => $file->getSize()
            ];

            $scanResult = $this->qrService->scanUploadedQR($uploadedFile);

            if ($scanResult['success']) {
                // Try to find the order if it's order data
                $orderInfo = null;
                if ($scanResult['is_json'] && isset($scanResult['decoded_data']['id'])) {
                    $orderId = $scanResult['decoded_data']['id'];
                    $orderInfo = $this->getOrderDetails($orderId);
                }

                return $this->response->setJSON([
                    'success' => true,
                    'scan_data' => $scanResult,
                    'order_info' => $orderInfo,
                    'timestamp' => date('Y-m-d H:i:s')
                ]);
            } else {
                return $this->response->setJSON($scanResult);
            }

        } catch (\Exception $e) {
            log_message('error', 'Admin QR Upload Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to process QR code: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Scan QR Code from existing file
     */
    public function scanFile(): ResponseInterface
    {
        if (!$this->isAdmin()) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Access denied'
            ]);
        }

        $filePath = $this->request->getPost('file_path');
        
        if (!$filePath || !file_exists($filePath)) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'File not found'
            ]);
        }

        try {
            $scanResult = $this->qrService->scanQRCode($filePath);
            
            if ($scanResult['success'] && $scanResult['is_json']) {
                $orderInfo = null;
                if (isset($scanResult['decoded_data']['id'])) {
                    $orderId = $scanResult['decoded_data']['id'];
                    $orderInfo = $this->getOrderDetails($orderId);
                }

                return $this->response->setJSON([
                    'success' => true,
                    'scan_data' => $scanResult,
                    'order_info' => $orderInfo
                ]);
            }

            return $this->response->setJSON($scanResult);

        } catch (\Exception $e) {
            log_message('error', 'AdminQR Scan Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to scan QR code: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Batch scan multiple QR codes
     */
    public function batchScan(): ResponseInterface
    {
        if (!$this->isAdmin()) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Access denied'
            ]);
        }

        $filePaths = $this->request->getPost('file_paths');
        
        if (!$filePaths || !is_array($filePaths)) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'No file paths provided'
            ]);
        }

        try {
            $batchResult = $this->qrService->batchScanQRCodes($filePaths);
            
            // Enhance results with order information
            foreach ($batchResult['batch_results'] as &$result) {
                if ($result['success'] && isset($result['is_json']) && $result['is_json']) {
                    if (isset($result['decoded_data']['id'])) {
                        $result['order_info'] = $this->getOrderDetails($result['decoded_data']['id']);
                    }
                }
            }

            return $this->response->setJSON([
                'success' => true,
                'batch_result' => $batchResult
            ]);

        } catch (\Exception $e) {
            log_message('error', 'AdminQR Batch Scan Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to process batch scan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Verify Order QR Code
     */
    public function verifyOrder(): ResponseInterface
    {
        if (!$this->isAdmin()) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Access denied'
            ]);
        }

        $orderId = $this->request->getPost('order_id');
        $scannedData = $this->request->getPost('scanned_data');

        if (!$orderId || !$scannedData) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Missing order ID or scanned data'
            ]);
        }

        try {
            $order = $this->orderModel->find($orderId);
            
            if (!$order) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Order not found'
                ]);
            }

            // Decode stored QR data
            $storedQRData = json_decode(base64_decode($order['qr_data']), true);
            $scannedQRData = json_decode($scannedData, true);

            // Verify data matches
            $isValid = $this->verifyQRData($storedQRData, $scannedQRData);

            log_message('info', 'AdminQR: Order verification - Order ID: ' . $orderId . ', Valid: ' . ($isValid ? 'Yes' : 'No'));

            return $this->response->setJSON([
                'success' => true,
                'is_valid' => $isValid,
                'order_id' => $orderId,
                'stored_data' => $storedQRData,
                'scanned_data' => $scannedQRData,
                'verification_time' => date('Y-m-d H:i:s')
            ]);

        } catch (\Exception $e) {
            log_message('error', 'AdminQR Verify Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to verify order: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get admin dashboard with QR statistics
     */
    public function dashboard(): string
    {
        if (!$this->isAdmin()) {
            return redirect()->to('/login')->with('error', 'Access denied. Admin privileges required.');
        }

        try {
            // Get QR statistics
            $stats = $this->getQRStatistics();
            
            return view('admin/qr_dashboard', [
                'title' => 'QR Code Management Dashboard',
                'stats' => $stats
            ]);

        } catch (\Exception $e) {
            log_message('error', 'AdminQR Dashboard Error: ' . $e->getMessage());
            return view('admin/qr_dashboard', [
                'title' => 'QR Code Management Dashboard',
                'error' => 'Failed to load dashboard data',
                'stats' => []
            ]);
        }
    }

    /**
     * Generate enhanced QR with logo/label (admin feature)
     */
    public function generateEnhanced(): ResponseInterface
    {
        if (!$this->isAdmin()) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Access denied'
            ]);
        }

        $orderId = $this->request->getPost('order_id');
        $options = $this->request->getPost('options') ?? [];

        if (!$orderId) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Order ID required'
            ]);
        }

        try {
            $order = $this->orderModel->find($orderId);
            if (!$order) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Order not found'
                ]);
            }

            $orderData = json_decode(base64_decode($order['qr_data']), true);
            $result = $this->qrService->generateEnhancedQR($orderData, $options);

            return $this->response->setJSON($result);

        } catch (\Exception $e) {
            log_message('error', 'AdminQR Enhanced Generation Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to generate enhanced QR: ' . $e->getMessage()
            ]);
        }
    }

    // Private helper methods

    private function isAdmin(): bool
    {
        // Implement your admin check logic here
        // This is a placeholder - replace with your actual admin authentication
        $session = session();
        return $session->get('user_role') === 'admin' || $session->get('is_admin') === true;
    }

    private function getOrderDetails(int $orderId): ?array
    {
        try {
            $order = $this->orderModel->find($orderId);
            if (!$order) {
                return null;
            }

            $items = $this->orderItemModel->where('order_id', $orderId)->findAll();
            
            return [
                'order' => $order,
                'items' => $items,
                'total_items' => count($items),
                'status' => $order['status'] ?? 'unknown'
            ];

        } catch (\Exception $e) {
            log_message('error', 'AdminQR Get Order Details Error: ' . $e->getMessage());
            return null;
        }
    }

    private function verifyQRData(array $stored, array $scanned): bool
    {
        // Basic verification - you can enhance this based on your needs
        $keyFields = ['id', 'student_id', 'total_amount', 'order_date'];
        
        foreach ($keyFields as $field) {
            if (!isset($stored[$field]) || !isset($scanned[$field])) {
                return false;
            }
            
            if ($stored[$field] !== $scanned[$field]) {
                return false;
            }
        }
        
        return true;
    }

    private function getQRStatistics(): array
    {
        try {
            $totalOrders = $this->orderModel->countAll();
            $ordersWithQR = $this->orderModel->where('qr_data IS NOT NULL')->countAllResults();
            
            $qrDir = WRITEPATH . 'uploads/qr_codes/';
            $qrFiles = glob($qrDir . '*.png');
            $totalQRFiles = count($qrFiles);

            return [
                'total_orders' => $totalOrders,
                'orders_with_qr' => $ordersWithQR,
                'total_qr_files' => $totalQRFiles,
                'qr_coverage_percentage' => $totalOrders > 0 ? round(($ordersWithQR / $totalOrders) * 100, 2) : 0,
                'recent_scans' => 0, // Implement scan logging if needed
                'last_updated' => date('Y-m-d H:i:s')
            ];

        } catch (\Exception $e) {
            log_message('error', 'AdminQR Statistics Error: ' . $e->getMessage());
            return [
                'total_orders' => 0,
                'orders_with_qr' => 0,
                'total_qr_files' => 0,
                'qr_coverage_percentage' => 0,
                'error' => 'Failed to load statistics'
            ];
        }
    }
}