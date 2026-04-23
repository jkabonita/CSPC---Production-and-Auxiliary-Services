<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Services\OrderEmailService;
use App\Services\ComprehensiveNotificationService;

class ProcessExpiredOrders extends BaseCommand
{
    protected $group       = 'Orders';
    protected $name        = 'orders:process-expired';
    protected $description = 'Process and automatically cancel orders with expired QR codes (7+ days old)';

    public function run(array $params)
    {
        CLI::write('Starting to process expired orders...', 'yellow');
        
        try {
            $orderModel = new \App\Models\OrderModel();
            $orderEmailService = new OrderEmailService();
            $notificationService = new ComprehensiveNotificationService();
            $db = \Config\Database::connect();
            
            // Get all non-cancelled, non-completed orders
            $orders = $orderModel->whereNotIn('status', ['cancelled', 'completed'])
                                ->findAll();
            
            $processedCount = 0;
            $cancelledCount = 0;
            
            foreach ($orders as $order) {
                $processedCount++;
                
                // Check if order is older than 7 days
                $orderCreatedAt = strtotime($order['created_at']);
                $expirationTime = strtotime('+7 days', $orderCreatedAt);
                
                if (time() > $expirationTime) {
                    CLI::write("Processing expired order: {$order['order_number']} (ID: {$order['id']})", 'red');
                    
                    // Get student details for email
                    $orderDetails = $db->table('orders o')
                        ->select('o.*, sa.email, sp.name as student_name')
                        ->join('students_auth sa', 'o.student_id = sa.id', 'left')
                        ->join('student_profiles sp', 'sa.id = sp.student_id', 'left')
                        ->where('o.id', $order['id'])
                        ->get()->getRowArray();
                    
                    $cancellationReason = 'Automatically cancelled - QR code expired after 7 days';
                    
                    $updated = $orderModel->update($order['id'], [
                        'status' => 'cancelled',
                        'cancelled_at' => date('Y-m-d H:i:s'),
                        'cancellation_reason' => $cancellationReason
                    ]);
                    
                    if ($updated) {
                        $cancelledCount++;
                        CLI::write("✓ Auto-cancelled order: {$order['order_number']}", 'green');
                        
                        // Send in-app notification
                        if ($order['student_id']) {
                            try {
                                $notificationService->notifyStudentOrderUpdate(
                                    $order['id'],
                                    $order['student_id'],
                                    'cancelled',
                                    [
                                        'reason' => $cancellationReason,
                                        'cancelled_by' => 'system',
                                        'auto_cancelled' => true
                                    ]
                                );
                                CLI::write("  ✓ In-app notification sent", 'cyan');
                            } catch (\Exception $e) {
                                CLI::write("  ✗ In-app notification failed: {$e->getMessage()}", 'red');
                            }
                        }
                        
                        // Send email notification
                        if ($orderDetails && !empty($orderDetails['email'])) {
                            try {
                                // Get order items for email
                                $orderItems = $db->table('order_items oi')
                                    ->select('oi.quantity, oi.price, p.name as product_name')
                                    ->join('products p', 'oi.product_id = p.id')
                                    ->where('oi.order_id', $order['id'])
                                    ->get()->getResultArray();
                                
                                $emailData = [
                                    'id' => $order['id'],
                                    'order_number' => $order['order_number'],
                                    'total_amount' => $order['total_amount'],
                                    'items' => $orderItems,
                                    'cancellation_reason' => $cancellationReason,
                                    'cancelled_at' => date('Y-m-d H:i:s'),
                                    'days_expired' => 7
                                ];
                                
                                $emailSent = $orderEmailService->sendOrderCancelledEmail(
                                    $orderDetails['email'],
                                    $orderDetails['student_name'] ?? 'Student',
                                    $emailData
                                );
                                
                                if ($emailSent) {
                                    CLI::write("  ✓ Email sent to: {$orderDetails['email']}", 'green');
                                    log_message('info', "[AUTO-CANCEL] Email sent for expired order {$order['order_number']} to {$orderDetails['email']}");
                                } else {
                                    CLI::write("  ✗ Email sending failed for: {$orderDetails['email']}", 'red');
                                    log_message('warning', "[AUTO-CANCEL] Email failed for expired order {$order['order_number']}");
                                }
                            } catch (\Exception $e) {
                                CLI::write("  ✗ Email error: {$e->getMessage()}", 'red');
                                log_message('error', "[AUTO-CANCEL] Email exception for order {$order['order_number']}: {$e->getMessage()}");
                            }
                        } else {
                            CLI::write("  ⚠ No email address found for student", 'yellow');
                        }
                    } else {
                        CLI::write("✗ Failed to cancel order: {$order['order_number']}", 'red');
                    }
                }
            }
            
            CLI::write("", 'white'); // Empty line
            CLI::write("Processing complete!", 'green');
            CLI::write("Total orders processed: {$processedCount}", 'yellow');
            CLI::write("Orders cancelled due to expiration: {$cancelledCount}", 'red');
            
            // Log the results
            log_message('info', "[CRON-EXPIRED-ORDERS] Processed {$processedCount} orders, cancelled {$cancelledCount} expired orders");
            
        } catch (\Exception $e) {
            CLI::write("Error processing expired orders: " . $e->getMessage(), 'red');
            log_message('error', '[CRON-EXPIRED-ORDERS] Exception: ' . $e->getMessage());
        }
    }
}