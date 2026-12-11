<?php

/**
 * Order Email Helper
 * Helper functions to send order emails with QR codes
 */

if (!function_exists('sendOrderReadyEmailWithQR')) {
    /**
     * Send order ready email with automatic QR code generation
     * 
     * @param int $orderId Order ID
     * @param int $studentId Student ID
     * @return bool Success status
     */
    function sendOrderReadyEmailWithQR(int $orderId, int $studentId): bool
    {
        try {
            log_message('info', "[ORDER-EMAIL-HELPER] Sending order ready email for order {$orderId}, student {$studentId}");
            
            // Load required models and services
            $orderModel = new \App\Models\OrderModel();
            $studentAuthModel = new \App\Models\StudentAuthModel();
            $studentProfileModel = new \App\Models\StudentProfileModel();
            $orderItemModel = new \App\Models\OrderItemModel();
            $productModel = new \App\Models\ProductModel();
            $orderEmailService = new \App\Services\OrderEmailService();
            $qrCodeService = new \App\Services\QRCodeService();
            
            // Get order details
            $order = $orderModel->find($orderId);
            if (!$order) {
                log_message('error', "[ORDER-EMAIL-HELPER] Order {$orderId} not found");
                return false;
            }
            
            // Get student details
            $studentAuth = $studentAuthModel->find($studentId);
            $studentProfile = $studentProfileModel->where('student_id', $studentId)->first();
            
            if (!$studentAuth) {
                log_message('error', "[ORDER-EMAIL-HELPER] Student {$studentId} not found");
                return false;
            }
            
            $studentEmail = $studentAuth['email'];
            $studentName = $studentProfile['name'] ?? 'Student';
            
            log_message('info', "[ORDER-EMAIL-HELPER] Student: {$studentName} <{$studentEmail}>");
            
            // Get order items
            $orderItems = $orderItemModel->where('order_id', $orderId)->findAll();
            $items = [];
            foreach ($orderItems as $item) {
                $product = $productModel->find($item['product_id']);
                $items[] = [
                    'product_name' => $product['name'] ?? 'Product',
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'selected_variations' => $item['selected_variations'] ?? null
                ];
            }
            
            // ALWAYS generate fresh QR code using QRCodeService (same as student order view)
            // This ensures the QR data is always current and matches what student sees on their view page
            // Previously we searched for cached files but this caused stale/wrong QR codes to be sent
            log_message('info', "[ORDER-EMAIL-HELPER] Generating fresh QR code for order {$orderId}");
            
            // Prepare comprehensive order data for QR (matching student view exactly)
            $qrData = [
                'id' => $orderId,
                'order_number' => $order['order_number'],
                'student_id' => $studentId,
                'total_amount' => $order['total_amount'],
                'status' => $order['status'],
                'pickup_location' => $order['pickup_location'] ?? 'CSPC - Production and Auxiliary Services',
                'created_at' => $order['created_at'],
                'generated_at' => date('Y-m-d H:i:s'),
                'expires_at' => date('Y-m-d H:i:s', strtotime('+7 days')),
                'verification_code' => 'ORD' . str_pad($orderId, 6, '0', STR_PAD_LEFT) . 'VER'
            ];
            
            log_message('info', "[ORDER-EMAIL-HELPER] QR data prepared: " . json_encode($qrData));
            $qrResult = $qrCodeService->generateOrderQR($qrData);
            
            if ($qrResult['success']) {
                $qrFilePath = $qrResult['file_path'];
                log_message('info', "[ORDER-EMAIL-HELPER] QR code generated successfully: {$qrFilePath}");
                log_message('info', "[ORDER-EMAIL-HELPER] QR file size: " . filesize($qrFilePath) . " bytes");
            } else {
                log_message('error', "[ORDER-EMAIL-HELPER] QR code generation failed: " . ($qrResult['error'] ?? 'Unknown error'));
                return false;
            }
            
            // Prepare email data
            // Pass absolute path directly - OrderEmailService expects absolute path
            $orderDataForEmail = [
                'id' => $orderId,
                'order_number' => $order['order_number'],
                'total_amount' => $order['total_amount'],
                'pickup_location' => $order['pickup_location'] ?? 'CSPC - Production and Auxiliary Services',
                'ready_at' => $order['ready_at'] ?? date('Y-m-d H:i:s'),
                'qr_code_path' => $qrFilePath,  // Pass full absolute path
                'qr_expires_in_days' => 7,
                'items' => $items
            ];
            
            log_message('info', "[ORDER-EMAIL-HELPER] QR code path for email: {$qrFilePath}");
            log_message('info', "[ORDER-EMAIL-HELPER] File exists check: " . (file_exists($qrFilePath) ? 'YES' : 'NO'));
            
            // Send email
            $emailSent = $orderEmailService->sendOrderReadyEmail($studentEmail, $studentName, $orderDataForEmail);
            
            if ($emailSent) {
                log_message('info', "[ORDER-EMAIL-HELPER] Order ready email sent successfully to {$studentEmail}");
                return true;
            } else {
                log_message('error', "[ORDER-EMAIL-HELPER] Failed to send email to {$studentEmail}");
                return false;
            }
            
        } catch (\Exception $e) {
            log_message('error', "[ORDER-EMAIL-HELPER] Exception: " . $e->getMessage());
            log_message('error', "[ORDER-EMAIL-HELPER] Trace: " . $e->getTraceAsString());
            return false;
        }
    }
}

if (!function_exists('sendOrderConfirmedEmailHelper')) {
    /**
     * Send order confirmed email
     */
    function sendOrderConfirmedEmailHelper(int $orderId, int $studentId): bool
    {
        try {
            $orderModel = new \App\Models\OrderModel();
            $studentAuthModel = new \App\Models\StudentAuthModel();
            $studentProfileModel = new \App\Models\StudentProfileModel();
            $orderItemModel = new \App\Models\OrderItemModel();
            $productModel = new \App\Models\ProductModel();
            $orderEmailService = new \App\Services\OrderEmailService();
            
            $order = $orderModel->find($orderId);
            $studentAuth = $studentAuthModel->find($studentId);
            $studentProfile = $studentProfileModel->where('student_id', $studentId)->first();
            
            if (!$order || !$studentAuth) {
                return false;
            }
            
            $orderItems = $orderItemModel->where('order_id', $orderId)->findAll();
            $items = [];
            foreach ($orderItems as $item) {
                $product = $productModel->find($item['product_id']);
                $items[] = [
                    'product_name' => $product['name'] ?? 'Product',
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'selected_variations' => $item['selected_variations'] ?? null
                ];
            }
            
            $orderDataForEmail = [
                'id' => $orderId,
                'order_number' => $order['order_number'],
                'total_amount' => $order['total_amount'],
                'pickup_location' => $order['pickup_location'] ?? 'CSPC - Production and Auxiliary Services',
                'confirmed_at' => $order['confirmed_at'] ?? date('Y-m-d H:i:s'),
                'items' => $items
            ];
            
            return $orderEmailService->sendOrderConfirmedEmail(
                $studentAuth['email'],
                $studentProfile['name'] ?? 'Student',
                $orderDataForEmail
            );
            
        } catch (\Exception $e) {
            log_message('error', "[ORDER-EMAIL-HELPER] Error sending confirmed email: " . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('sendOrderCompletedEmailHelper')) {
    /**
     * Send order completed email
     */
    function sendOrderCompletedEmailHelper(int $orderId, int $studentId): bool
    {
        try {
            $orderModel = new \App\Models\OrderModel();
            $studentAuthModel = new \App\Models\StudentAuthModel();
            $studentProfileModel = new \App\Models\StudentProfileModel();
            $orderItemModel = new \App\Models\OrderItemModel();
            $productModel = new \App\Models\ProductModel();
            $orderEmailService = new \App\Services\OrderEmailService();
            
            $order = $orderModel->find($orderId);
            $studentAuth = $studentAuthModel->find($studentId);
            $studentProfile = $studentProfileModel->where('student_id', $studentId)->first();
            
            if (!$order || !$studentAuth) {
                return false;
            }
            
            $orderItems = $orderItemModel->where('order_id', $orderId)->findAll();
            $items = [];
            foreach ($orderItems as $item) {
                $product = $productModel->find($item['product_id']);
                $items[] = [
                    'product_name' => $product['name'] ?? 'Product',
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'selected_variations' => $item['selected_variations'] ?? null
                ];
            }
            
            $orderDataForEmail = [
                'id' => $orderId,
                'order_number' => $order['order_number'],
                'total_amount' => $order['total_amount'],
                'payment_completed_at' => $order['payment_completed_at'] ?? $order['completed_at'] ?? null,
                'or_number' => $order['or_number'] ?? '',
                'items' => $items
            ];
            
            return $orderEmailService->sendOrderCompletedEmail(
                $studentAuth['email'],
                $studentProfile['name'] ?? 'Student',
                $orderDataForEmail
            );
            
        } catch (\Exception $e) {
            log_message('error', "[ORDER-EMAIL-HELPER] Error sending completed email: " . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('sendOrderCancelledEmailHelper')) {
    /**
     * Send order cancelled email
     */
    function sendOrderCancelledEmailHelper(int $orderId, int $studentId): bool
    {
        try {
            $orderModel = new \App\Models\OrderModel();
            $studentAuthModel = new \App\Models\StudentAuthModel();
            $studentProfileModel = new \App\Models\StudentProfileModel();
            $orderItemModel = new \App\Models\OrderItemModel();
            $productModel = new \App\Models\ProductModel();
            $orderEmailService = new \App\Services\OrderEmailService();
            
            $order = $orderModel->find($orderId);
            $studentAuth = $studentAuthModel->find($studentId);
            $studentProfile = $studentProfileModel->where('student_id', $studentId)->first();
            
            if (!$order || !$studentAuth) {
                return false;
            }
            
            $orderItems = $orderItemModel->where('order_id', $orderId)->findAll();
            $items = [];
            foreach ($orderItems as $item) {
                $product = $productModel->find($item['product_id']);
                $items[] = [
                    'product_name' => $product['name'] ?? 'Product',
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'selected_variations' => $item['selected_variations'] ?? null
                ];
            }
            
            $orderDataForEmail = [
                'id' => $orderId,
                'order_number' => $order['order_number'],
                'total_amount' => $order['total_amount'],
                'cancelled_at' => $order['cancelled_at'] ?? date('Y-m-d H:i:s'),
                'cancellation_reason' => $order['cancellation_reason'] ?? 'Administrative decision',
                'items' => $items
            ];
            
            return $orderEmailService->sendOrderCancelledEmail(
                $studentAuth['email'],
                $studentProfile['name'] ?? 'Student',
                $orderDataForEmail
            );
            
        } catch (\Exception $e) {
            log_message('error', "[ORDER-EMAIL-HELPER] Error sending cancelled email: " . $e->getMessage());
            return false;
        }
    }
}
