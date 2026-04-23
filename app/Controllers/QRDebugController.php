<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use App\Services\QRCodeService;

class QRDebugController extends Controller
{
    /**
     * Simple index page for QR debugging
     */
    public function index()
    {
        return view('qr_debug_index');
    }
    
    /**
     * Test QR generation with simple data
     */
    public function simple($orderId)
    {
        try {
            $orderData = [
                'id' => $orderId,
                'order_number' => 'TEST-' . $orderId,
                'test_timestamp' => date('Y-m-d H:i:s'),
                'message' => 'This is a test QR code for order ' . $orderId
            ];
            
            $qrService = new QRCodeService();
            $result = $qrService->generateOrderQR($orderData);
            
            return $this->response->setJSON($result);
            
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Test actual order QR generation
     */
    public function testOrder($orderId)
    {
        try {
            // Get real order data from database
            $db = \Config\Database::connect();
            $order = $db->table('orders')->where('id', $orderId)->get()->getRowArray();
            
            if (!$order) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Order not found'
                ]);
            }
            
            // Prepare comprehensive order data
            $orderData = [
                'id' => $order['id'],
                'order_number' => $order['order_number'],
                'student_id' => $order['student_id'],
                'total_amount' => $order['total_amount'],
                'status' => $order['status'],
                'pickup_location' => $order['pickup_location'],
                'created_at' => $order['created_at'],
                'generated_at' => date('Y-m-d H:i:s'),
                'expires_at' => date('Y-m-d H:i:s', strtotime('+7 days')),
                'verification_code' => 'ORD' . str_pad($order['id'], 6, '0', STR_PAD_LEFT) . 'VER'
            ];
            
            $qrService = new QRCodeService();
            $result = $qrService->generateOrderQR($orderData);
            
            return $this->response->setJSON($result);
            
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
    
    /**
     * View QR code image
     */
    public function viewQR($orderId)
    {
        try {
            // Get real order data from database
            $db = \Config\Database::connect();
            $order = $db->table('orders')->where('id', $orderId)->get()->getRowArray();
            
            if (!$order) {
                return $this->response->setStatusCode(404)->setJSON(['error' => 'Order not found']);
            }
            
            // Prepare comprehensive order data
            $orderData = [
                'id' => $order['id'],
                'order_number' => $order['order_number'],
                'student_id' => $order['student_id'],
                'total_amount' => $order['total_amount'],
                'status' => $order['status'],
                'pickup_location' => $order['pickup_location'],
                'created_at' => $order['created_at'],
                'generated_at' => date('Y-m-d H:i:s'),
                'expires_at' => date('Y-m-d H:i:s', strtotime('+7 days')),
                'verification_code' => 'ORD' . str_pad($order['id'], 6, '0', STR_PAD_LEFT) . 'VER'
            ];
            
            $qrService = new QRCodeService();
            $result = $qrService->generateOrderQR($orderData);
            
            if (!$result['success']) {
                return $this->response->setStatusCode(500)->setJSON(['error' => $result['error']]);
            }
            
            // Read and serve the file
            if (!file_exists($result['file_path'])) {
                return $this->response->setStatusCode(500)->setJSON(['error' => 'QR file not found']);
            }
            
            $fileContents = file_get_contents($result['file_path']);
            $fileExtension = pathinfo($result['file_path'], PATHINFO_EXTENSION);
            $contentType = ($fileExtension === 'svg') ? 'image/svg+xml' : 'image/png';
            
            return $this->response
                ->setHeader('Content-Type', $contentType)
                ->setHeader('Cache-Control', 'public, max-age=3600')
                ->setHeader('X-QR-Debug', 'true')
                ->setHeader('X-File-Type', $fileExtension)
                ->setBody($fileContents);
                
        } catch (\Exception $e) {
            return $this->response->setStatusCode(500)->setJSON(['error' => $e->getMessage()]);
        }
    }
}