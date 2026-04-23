<?php

namespace App\Controllers\Student;

use CodeIgniter\Controller;
use App\Services\QRCodeService;

class QRTestController extends Controller
{
    /**
     * Test QR code generation and scanning
     */
    public function testQR($orderId)
    {
        try {
            log_message('info', '[QR-TEST] Testing QR for order: ' . $orderId);
            
            // Get order data (simulated)
            $orderData = [
                'id' => $orderId,
                'order_number' => 'ORD-' . str_pad($orderId, 6, '0', STR_PAD_LEFT),
                'student_id' => 123,
                'total_amount' => 150.50,
                'status' => 'confirmed',
                'pickup_location' => 'main_office',
                'created_at' => date('Y-m-d H:i:s'),
                'generated_at' => date('Y-m-d H:i:s'),
                'expires_at' => date('Y-m-d H:i:s', strtotime('+7 days')),
                'verification_code' => 'ORD' . str_pad($orderId, 6, '0', STR_PAD_LEFT) . 'VER'
            ];
            
            // Generate QR code
            $qrService = new QRCodeService();
            $result = $qrService->generateOrderQR($orderData);
            
            if (!$result['success']) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'QR Generation Failed: ' . $result['error']
                ]);
            }
            
            // Try to scan the QR code back (only if it's a PNG file)
            $fileExtension = pathinfo($result['file_path'], PATHINFO_EXTENSION);
            
            if (strtolower($fileExtension) === 'png') {
                $scanResult = $qrService->scanQRCode($result['file_path']);
            } else {
                $scanResult = [
                    'success' => false,
                    'error' => 'SVG files cannot be scanned - scanning requires PNG format',
                    'info' => 'QR generation successful but scanning test skipped for SVG files',
                    'file_type' => $fileExtension,
                    'scanning_supported' => false
                ];
            }
            
            $responseData = [
                'success' => true,
                'generation' => [
                    'file_path' => $result['file_path'],
                    'file_name' => $result['file_name'],
                    'file_exists' => file_exists($result['file_path']),
                    'file_size' => file_exists($result['file_path']) ? filesize($result['file_path']) : 0
                ],
                'scan_test' => $scanResult,
                'original_data' => $orderData
            ];
            
            // If scan was successful, compare data
            if ($scanResult['success'] && $scanResult['is_json']) {
                $scannedData = $scanResult['decoded_data'];
                $responseData['data_integrity'] = [
                    'matches' => $scannedData === $orderData,
                    'scanned_order_id' => $scannedData['id'] ?? null,
                    'scanned_verification_code' => $scannedData['verification_code'] ?? null
                ];
            }
            
            return $this->response->setJSON($responseData);
            
        } catch (\Exception $e) {
            log_message('error', '[QR-TEST] Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
    
    /**
     * Simple QR view test
     */
    public function view($orderId)
    {
        try {
            // Generate fresh QR for testing
            $orderData = [
                'id' => $orderId,
                'order_number' => 'ORD-' . str_pad($orderId, 6, '0', STR_PAD_LEFT),
                'student_id' => 123,
                'total_amount' => 150.50,
                'status' => 'confirmed',
                'pickup_location' => 'main_office',
                'verification_code' => 'ORD' . str_pad($orderId, 6, '0', STR_PAD_LEFT) . 'VER'
            ];
            
            $qrService = new QRCodeService();
            $result = $qrService->generateOrderQR($orderData);
            
            if (!$result['success']) {
                return $this->response->setStatusCode(500)->setJSON(['error' => $result['error']]);
            }
            
            // Read and serve the file
            $fileContents = file_get_contents($result['file_path']);
            $fileExtension = pathinfo($result['file_path'], PATHINFO_EXTENSION);
            $contentType = ($fileExtension === 'svg') ? 'image/svg+xml' : 'image/png';
            
            return $this->response
                ->setHeader('Content-Type', $contentType)
                ->setHeader('Cache-Control', 'public, max-age=3600')
                ->setHeader('X-QR-Test', 'true')
                ->setHeader('X-File-Type', $fileExtension)
                ->setBody($fileContents);
                
        } catch (\Exception $e) {
            return $this->response->setStatusCode(500)->setJSON(['error' => $e->getMessage()]);
        }
    }
}