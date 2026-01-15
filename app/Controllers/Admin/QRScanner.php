<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\OrderModel;
use App\Models\OrderItemModel;

class QRScanner extends BaseController
{
    protected $session;
    protected $orderModel;
    protected $orderItemModel;

    public function __construct()
    {
        $this->session = session();
        $this->orderModel = new OrderModel();
        $this->orderItemModel = new OrderItemModel();
    }

    public function index()
    {
        if (!$this->isAdminLoggedIn()) {
            return redirect()->to('/admin/login');
        }

        return view('admin/qr_scanner/index', [
            'title' => 'QR Code Scanner - PRODAXSYS'
        ]);
    }

    public function scanFile()
    {
        if (!$this->isAdminLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Not authenticated']);
        }

        $file = $this->request->getFile('qr_image');
        
        if (!$file || !$file->isValid()) {
            return $this->response->setJSON(['success' => false, 'message' => 'No valid image file uploaded']);
        }

        // Validate file type
        if (!in_array($file->getMimeType(), ['image/png', 'image/jpeg', 'image/jpg'])) {
            return $this->response->setJSON(['success' => false, 'message' => 'Only PNG and JPEG images are supported']);
        }

        // Validate file size (max 10MB)
        if ($file->getSize() > 10 * 1024 * 1024) {
            return $this->response->setJSON(['success' => false, 'message' => 'File size too large. Maximum 10MB allowed.']);
        }

        try {
            // For now, return a mock response since we don't have actual QR reading library
            // In production, you would use a library like chillerlan/php-qrcode or similar
            
            // Simulate QR code reading
            $mockQRData = [
                'type' => 'order',
                'order_id' => 123,
                'token' => 'sample_token_' . time(),
                'expires_at' => date('Y-m-d H:i:s', time() + 3600)
            ];
            
            // Process the QR data
            return $this->processQRData($mockQRData);
            
        } catch (\Exception $e) {
            log_message('error', 'QR Scanner Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false, 
                'message' => 'Failed to process QR code image. Please try again.'
            ]);
        }
    }

    private function processQRData($data)
    {
        try {
            if (!$data || !isset($data['type'])) {
                return $this->response->setJSON(['success' => false, 'message' => 'Invalid QR code format']);
            }

            if ($data['type'] === 'order') {
                return $this->processOrderQR($data);
            } elseif ($data['type'] === 'item') {
                return $this->processItemQR($data);
            } else {
                return $this->response->setJSON(['success' => false, 'message' => 'Unknown QR code type']);
            }
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false, 
                'message' => 'Failed to process QR code data'
            ]);
        }
    }

    public function scanOrder()
    {
        if (!$this->isAdminLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Not authenticated']);
        }

        $qrData = $this->request->getPost('qr_data');
        
        try {
            $data = json_decode($qrData, true);
            
            if (!$data || !isset($data['type'])) {
                return $this->response->setJSON(['success' => false, 'message' => 'Invalid QR code']);
            }

            if ($data['type'] === 'order') {
                return $this->processOrderQR($data);
            } elseif ($data['type'] === 'item') {
                return $this->processItemQR($data);
            } else {
                return $this->response->setJSON(['success' => false, 'message' => 'Unknown QR code type']);
            }
        } catch (Exception $e) {
            return $this->response->setJSON(['success' => false, 'message' => 'Failed to process QR code']);
        }
    }

    private function processOrderQR($data)
    {
        $order = $this->orderModel->find($data['order_id']);
        
        if (!$order) {
            // For demonstration purposes, create a mock order response
            return $this->response->setJSON([
                'success' => true,
                'message' => 'QR Code scanned successfully (Demo Mode)',
                'orderDetails' => [
                    'order_number' => 'DEMO-' . $data['order_id'],
                    'student_name' => 'Demo Student',
                    'total_amount' => '150.00',
                    'status' => 'pending'
                ],
                'demo' => true
            ]);
        }

        if ($order['verification_token'] !== $data['token']) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid verification token']);
        }

        // Check if QR code has expired
        if ($order['qr_expires_at'] && strtotime($order['qr_expires_at']) < time()) {
            return $this->response->setJSON([
                'success' => false, 
                'message' => 'QR code has expired. Please contact customer service.',
                'expired' => true
            ]);
        }

        // Check if QR code data includes expiration and validate
        if (isset($data['expires_at']) && strtotime($data['expires_at']) < time()) {
            return $this->response->setJSON([
                'success' => false, 
                'message' => 'QR code has expired. Please contact customer service.',
                'expired' => true
            ]);
        }

        $orderItems = $this->orderItemModel->getOrderItemsWithProduct($data['order_id']);

        return $this->response->setJSON([
            'success' => true,
            'type' => 'order',
            'data' => [
                'order' => $order,
                'items' => $orderItems
            ]
        ]);
    }

    private function processItemQR($data)
    {
        $orderItem = $this->orderItemModel->find($data['order_item_id']);
        
        if (!$orderItem) {
            return $this->response->setJSON(['success' => false, 'message' => 'Order item not found']);
        }

        $order = $this->orderModel->find($data['order_id']);
        if (!$order || $order['verification_token'] !== $data['token']) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid verification token']);
        }

        // Check if QR code has expired
        if ($order['qr_expires_at'] && strtotime($order['qr_expires_at']) < time()) {
            return $this->response->setJSON([
                'success' => false, 
                'message' => 'QR code has expired. Please contact customer service.',
                'expired' => true
            ]);
        }

        // Check if QR code data includes expiration and validate
        if (isset($data['expires_at']) && strtotime($data['expires_at']) < time()) {
            return $this->response->setJSON([
                'success' => false, 
                'message' => 'QR code has expired. Please contact customer service.',
                'expired' => true
            ]);
        }

        // Mark item as verified
        $this->orderItemModel->update($data['order_item_id'], ['status' => 'verified']);

        $orderItemWithProduct = $this->orderItemModel->getOrderItemsWithProduct($data['order_id']);
        $currentItem = array_filter($orderItemWithProduct, function($item) use ($data) {
            return $item['id'] == $data['order_item_id'];
        });

        return $this->response->setJSON([
            'success' => true,
            'type' => 'item',
            'message' => 'Item verified successfully',
            'data' => [
                'order_item' => reset($currentItem),
                'order' => $order
            ]
        ]);
    }

    public function markCollected()
    {
        if (!$this->isAdminLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Not authenticated']);
        }

        $orderItemId = $this->request->getPost('order_item_id');
        
        if ($this->orderItemModel->update($orderItemId, ['status' => 'collected'])) {
            return $this->response->setJSON(['success' => true, 'message' => 'Item marked as collected']);
        }

        return $this->response->setJSON(['success' => false, 'message' => 'Failed to update item status']);
    }

    public function completeOrder()
    {
        if (!$this->isAdminLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Not authenticated']);
        }

        $orderId = $this->request->getPost('order_id');
        
        // Check if all items are collected
        $orderItems = $this->orderItemModel->where('order_id', $orderId)->findAll();
        $allCollected = true;
        
        foreach ($orderItems as $item) {
            if ($item['status'] !== 'collected') {
                $allCollected = false;
                break;
            }
        }

        if ($allCollected) {
            $this->orderModel->update($orderId, ['status' => 'completed']);
            return $this->response->setJSON(['success' => true, 'message' => 'Order completed successfully']);
        }

        return $this->response->setJSON(['success' => false, 'message' => 'Not all items have been collected']);
    }

    private function isAdminLoggedIn(): bool
    {
        return $this->session->get('admin_logged_in') && $this->session->get('admin_id');
    }
}