<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Services\OrderEmailService;
use App\Services\ComprehensiveNotificationService;

class MonitorOrderStatusChanges extends BaseCommand
{
    protected $group       = 'Orders';
    protected $name        = 'orders:monitor-status';
    protected $description = 'Real-time monitoring of order status changes in database and auto-send emails';

    private $lastKnownStatuses = [];
    private $orderEmailService;
    private $notificationService;
    private $db;

    public function run(array $params)
    {
        CLI::write('═══════════════════════════════════════════════════════════', 'cyan');
        CLI::write('  ORDER STATUS MONITOR - Real-Time Email System', 'green');
        CLI::write('═══════════════════════════════════════════════════════════', 'cyan');
        CLI::write('', 'white');
        CLI::write('Monitoring database for order status changes...', 'yellow');
        CLI::write('Press Ctrl+C to stop monitoring', 'yellow');
        CLI::write('', 'white');
        
        // Log startup
        log_message('info', '[ORDER-MONITOR] ═════════════════════════════════════════════════════════');
        log_message('info', '[ORDER-MONITOR] 🚀 Monitoring system STARTED at ' . date('Y-m-d H:i:s'));
        log_message('info', '[ORDER-MONITOR] Polling interval: 3 seconds');
        log_message('info', '[ORDER-MONITOR] Email triggers: confirmed, ready, completed, cancelled');
        log_message('info', '[ORDER-MONITOR] Auto-expiry check: Every 60 seconds (7+ days old)');
        log_message('info', '[ORDER-MONITOR] ═════════════════════════════════════════════════════════');
        
        $this->orderEmailService = new OrderEmailService();
        $this->notificationService = new ComprehensiveNotificationService();
        $this->db = \Config\Database::connect();
        
        // Initialize - get current order statuses
        $this->initializeOrderStatuses();
        
        CLI::write("Initialized with " . count($this->lastKnownStatuses) . " existing orders", 'cyan');
        log_message('info', '[ORDER-MONITOR] 📊 Initialized with ' . count($this->lastKnownStatuses) . ' existing orders');
        CLI::write("Starting real-time monitoring loop...", 'green');
        log_message('info', '[ORDER-MONITOR] 🔄 Starting real-time monitoring loop...');
        CLI::write('', 'white');
        
        $checkCount = 0;
        
        // Infinite loop - check database every 3 seconds
        while (true) {
            $checkCount++;
            
            try {
                // Check for status changes
                $changes = $this->detectStatusChanges();
                
                if (!empty($changes)) {
                    CLI::write("", 'white');
                    CLI::write("┌─ STATUS CHANGES DETECTED [" . date('Y-m-d H:i:s') . "] ─┐", 'yellow');
                    
                    foreach ($changes as $change) {
                        $this->processStatusChange($change);
                    }
                    
                    CLI::write("└─────────────────────────────────────────────────────────┘", 'yellow');
                    CLI::write("", 'white');
                } else {
                    // Show heartbeat every 20 checks (1 minute)
                    if ($checkCount % 20 === 0) {
                        CLI::write("[" . date('H:i:s') . "] ♥ Monitoring... (Checked {$checkCount} times)", 'cyan');
                    }
                }
                
                // Check for expired orders every 60 seconds
                if ($checkCount % 20 === 0) {
                    $this->checkExpiredOrders();
                }
                
                // Sleep for 3 seconds before next check
                sleep(3);
                
            } catch (\Exception $e) {
                CLI::write("Error in monitoring loop: " . $e->getMessage(), 'red');
                log_message('error', "[ORDER-MONITOR] Exception: " . $e->getMessage());
                sleep(5); // Wait longer on error
            }
        }
    }
    
    /**
     * Initialize tracking of current order statuses
     */
    private function initializeOrderStatuses()
    {
        $orders = $this->db->table('orders')
            ->select('id, order_number, status')
            ->get()->getResultArray();
        
        foreach ($orders as $order) {
            $this->lastKnownStatuses[$order['id']] = [
                'order_number' => $order['order_number'],
                'status' => $order['status'],
                'last_checked' => time()
            ];
        }
    }
    
    /**
     * Detect changes in order statuses
     */
    private function detectStatusChanges()
    {
        $changes = [];
        
        $currentOrders = $this->db->table('orders')
            ->select('id, order_number, status, student_id')
            ->get()->getResultArray();
        
        foreach ($currentOrders as $order) {
            $orderId = $order['id'];
            $currentStatus = $order['status'];
            
            // Check if this is a new order
            if (!isset($this->lastKnownStatuses[$orderId])) {
                $this->lastKnownStatuses[$orderId] = [
                    'order_number' => $order['order_number'],
                    'status' => $currentStatus,
                    'last_checked' => time()
                ];
                
                $changes[] = [
                    'order_id' => $orderId,
                    'order_number' => $order['order_number'],
                    'old_status' => null,
                    'new_status' => $currentStatus,
                    'student_id' => $order['student_id'],
                    'change_type' => 'new_order'
                ];
                continue;
            }
            
            // Check if status has changed
            $oldStatus = $this->lastKnownStatuses[$orderId]['status'];
            if ($oldStatus !== $currentStatus) {
                $changes[] = [
                    'order_id' => $orderId,
                    'order_number' => $order['order_number'],
                    'old_status' => $oldStatus,
                    'new_status' => $currentStatus,
                    'student_id' => $order['student_id'],
                    'change_type' => 'status_change'
                ];
                
                // Update tracked status
                $this->lastKnownStatuses[$orderId]['status'] = $currentStatus;
                $this->lastKnownStatuses[$orderId]['last_checked'] = time();
            }
        }
        
        return $changes;
    }
    
    /**
     * Process a status change and send appropriate emails
     */
    private function processStatusChange($change)
    {
        $orderId = $change['order_id'];
        $orderNumber = $change['order_number'];
        $oldStatus = $change['old_status'];
        $newStatus = $change['new_status'];
        $changeType = $change['change_type'];
        
        // Display change
        if ($changeType === 'new_order') {
            CLI::write("│ 🆕 NEW ORDER: {$orderNumber} → Status: {$newStatus}", 'green');
            log_message('info', "[ORDER-MONITOR] 🆕 NEW ORDER DETECTED: {$orderNumber} with status: {$newStatus}");
        } else {
            CLI::write("│ 📝 ORDER: {$orderNumber}", 'white');
            CLI::write("│    {$oldStatus} → {$newStatus}", 'yellow');
            log_message('info', "[ORDER-MONITOR] 📝 STATUS CHANGE: Order {$orderNumber} changed from '{$oldStatus}' to '{$newStatus}'");
        }
        
        // Send email for statuses that trigger notifications
        $emailStatuses = ['confirmed', 'ready', 'completed', 'cancelled'];
        
        if (in_array($newStatus, $emailStatuses)) {
            log_message('info', "[ORDER-MONITOR] 📧 Email trigger activated for status: {$newStatus}");
            $this->sendStatusChangeEmail($orderId, $orderNumber, $newStatus);
        } else {
            CLI::write("│    ℹ Status '{$newStatus}' does not trigger email", 'cyan');
            log_message('info', "[ORDER-MONITOR] ℹ️ Status '{$newStatus}' does not trigger email - skipped");
        }
    }
    
    /**
     * Send email for status change
     */
    private function sendStatusChangeEmail($orderId, $orderNumber, $status)
    {
        try {
            log_message('info', "[ORDER-MONITOR] 📨 Preparing to send email for order {$orderNumber} (status: {$status})");
            
            // Get complete order details
            $order = $this->db->table('orders o')
                ->select('o.*, sa.email, sp.name as student_name')
                ->join('students_auth sa', 'o.student_id = sa.id', 'left')
                ->join('student_profiles sp', 'sa.id = sp.student_id', 'left')
                ->where('o.id', $orderId)
                ->get()->getRowArray();
            
            if (!$order || empty($order['email'])) {
                CLI::write("│    ⚠ No email address found for order {$orderNumber}", 'yellow');
                log_message('warning', "[ORDER-MONITOR] ⚠️ No email address found for order {$orderNumber} - skipping email");
                return;
            }
            
            log_message('info', "[ORDER-MONITOR] 📬 Recipient: {$order['email']} (Student: {$order['student_name']})");
            
            // Get order items
            $orderItems = $this->db->table('order_items oi')
                ->select('oi.*, p.name as product_name')
                ->join('products p', 'oi.product_id = p.id')
                ->where('oi.order_id', $orderId)
                ->get()->getResultArray();
            
            log_message('info', "[ORDER-MONITOR] 📦 Order has " . count($orderItems) . " item(s)");
            
            // Prepare email data
            $emailData = [
                'id' => $orderId,
                'order_number' => $orderNumber,
                'total_amount' => $order['total_amount'],
                'or_number' => $order['or_number'] ?? '',
                'payment_completed_at' => $order['payment_completed_at'] ?? $order['completed_at'] ?? null,
                'items' => $orderItems,
                'pickup_location' => $order['pickup_location'] ?? 'CSPC - Production and Auxiliary Services',
                'confirmed_at' => $order['confirmed_at'] ?? null,
                'ready_at' => $order['ready_at'] ?? null,
                'qr_expires_in_hours' => 24,
                'cancellation_reason' => $order['cancellation_reason'] ?? 'Order was cancelled'
            ];
            
            $emailSent = false;
            $emailType = '';
            
            log_message('info', "[ORDER-MONITOR] 🚀 Calling OrderEmailService for status: {$status}");
            
            // Send appropriate email based on status
            switch ($status) {
                case 'confirmed':
                    $emailSent = $this->orderEmailService->sendOrderConfirmedEmail(
                        $order['email'],
                        $order['student_name'] ?? 'Student',
                        $emailData
                    );
                    $emailType = 'Order Confirmed';
                    break;
                    
                case 'ready':
                    $emailSent = $this->orderEmailService->sendOrderReadyEmail(
                        $order['email'],
                        $order['student_name'] ?? 'Student',
                        $emailData
                    );
                    $emailType = 'Order Ready';
                    break;
                    
                case 'completed':
                    $emailSent = $this->orderEmailService->sendOrderCompletedEmail(
                        $order['email'],
                        $order['student_name'] ?? 'Student',
                        $emailData
                    );
                    $emailType = 'Order Completed';
                    break;
                    
                case 'cancelled':
                    $emailSent = $this->orderEmailService->sendOrderCancelledEmail(
                        $order['email'],
                        $order['student_name'] ?? 'Student',
                        $emailData
                    );
                    $emailType = 'Order Cancelled';
                    break;
            }
            
            if ($emailSent) {
                CLI::write("│    ✅ EMAIL SENT: {$emailType} → {$order['email']}", 'green');
                log_message('info', "[ORDER-MONITOR] ✅ SUCCESS: {$emailType} email sent to {$order['email']} for order {$orderNumber}");
            } else {
                CLI::write("│    ❌ EMAIL FAILED: {$emailType} → {$order['email']}", 'red');
                log_message('error', "[ORDER-MONITOR] ❌ FAILED: {$emailType} email failed for order {$orderNumber} (returned false)");
            }
            
        } catch (\Exception $e) {
            CLI::write("│    ❌ EMAIL ERROR: " . $e->getMessage(), 'red');
            log_message('error', "[ORDER-MONITOR] ❌ EXCEPTION: Email error for order {$orderNumber}: " . $e->getMessage());
            log_message('error', "[ORDER-MONITOR] Stack trace: " . $e->getTraceAsString());
        }
    }
    
    /**
     * Check for expired orders (QR codes older than 7 days)
     */
    private function checkExpiredOrders()
    {
        try {
            log_message('info', '[ORDER-MONITOR] 🔍 Checking for expired orders (7+ days old)...');
            
            $expiredOrders = $this->db->table('orders')
                ->select('id, order_number, status, created_at, student_id')
                ->whereNotIn('status', ['cancelled', 'completed'])
                ->where('created_at <', date('Y-m-d H:i:s', strtotime('-7 days')))
                ->get()->getResultArray();
            
            if (!empty($expiredOrders)) {
                CLI::write("", 'white');
                CLI::write("┌─ EXPIRED ORDERS DETECTED [" . date('Y-m-d H:i:s') . "] ─┐", 'red');
                CLI::write("│ Found " . count($expiredOrders) . " expired order(s)", 'red');
                log_message('warning', '[ORDER-MONITOR] ⚠️ EXPIRED ORDERS FOUND: ' . count($expiredOrders) . ' order(s) older than 7 days');
                
                foreach ($expiredOrders as $order) {
                    $this->autoExpireOrder($order);
                }
                
                CLI::write("└─────────────────────────────────────────────────────────┘", 'red');
                CLI::write("", 'white');
                log_message('info', '[ORDER-MONITOR] ✅ Expiry check complete - processed ' . count($expiredOrders) . ' order(s)');
            } else {
                log_message('info', '[ORDER-MONITOR] ✅ Expiry check complete - no expired orders found');
            }
            
        } catch (\Exception $e) {
            CLI::write("Error checking expired orders: " . $e->getMessage(), 'red');
            log_message('error', "[ORDER-MONITOR] ❌ Expired check exception: " . $e->getMessage());
        }
    }
    
    /**
     * Automatically expire an order
     */
    private function autoExpireOrder($order)
    {
        try {
            $daysOld = floor((time() - strtotime($order['created_at'])) / 86400);
            CLI::write("│ 🕒 EXPIRING: {$order['order_number']} (Created: " . date('M j, Y', strtotime($order['created_at'])) . ")", 'red');
            log_message('warning', "[ORDER-MONITOR] 🕒 AUTO-EXPIRING: Order {$order['order_number']} - {$daysOld} days old (created: {$order['created_at']})");
            
            $cancellationReason = 'Automatically cancelled - QR code expired after 7 days';
            
            // Update order status
            $this->db->table('orders')
                ->where('id', $order['id'])
                ->update([
                    'status' => 'cancelled',
                    'cancelled_at' => date('Y-m-d H:i:s'),
                    'cancellation_reason' => $cancellationReason
                ]);
            
            CLI::write("│    ✅ Status updated to CANCELLED", 'green');
            log_message('info', "[ORDER-MONITOR] ✅ Database updated - Order {$order['order_number']} status changed to 'cancelled'");
            
            // Update local tracking
            if (isset($this->lastKnownStatuses[$order['id']])) {
                $this->lastKnownStatuses[$order['id']]['status'] = 'cancelled';
                log_message('info', "[ORDER-MONITOR] 📋 Local cache updated for order {$order['order_number']}");
            }
            
            // Send notification and email
            if ($order['student_id']) {
                // In-app notification
                try {
                    log_message('info', "[ORDER-MONITOR] 🔔 Sending in-app notification to student ID: {$order['student_id']}");
                    $this->notificationService->notifyStudentOrderUpdate(
                        $order['id'],
                        $order['student_id'],
                        'cancelled',
                        [
                            'reason' => $cancellationReason,
                            'cancelled_by' => 'system',
                            'auto_cancelled' => true
                        ]
                    );
                    CLI::write("│    ✅ In-app notification sent", 'green');
                    log_message('info', "[ORDER-MONITOR] ✅ In-app notification sent successfully");
                } catch (\Exception $e) {
                    CLI::write("│    ⚠ In-app notification failed", 'yellow');
                    log_message('warning', "[ORDER-MONITOR] ⚠️ In-app notification failed: " . $e->getMessage());
                }
            } else {
                log_message('info', "[ORDER-MONITOR] ℹ️ No student ID found - skipping in-app notification");
            }
            
            // Send email
            log_message('info', "[ORDER-MONITOR] 📧 Triggering cancellation email for expired order {$order['order_number']}");
            $this->sendStatusChangeEmail($order['id'], $order['order_number'], 'cancelled');
            
            log_message('info', "[ORDER-MONITOR] ✅ AUTO-EXPIRY COMPLETE: Order {$order['order_number']} successfully expired and notifications sent");
            
        } catch (\Exception $e) {
            CLI::write("│    ❌ Failed to expire order: " . $e->getMessage(), 'red');
            log_message('error', "[ORDER-MONITOR] ❌ AUTO-EXPIRY FAILED for order {$order['order_number']}: " . $e->getMessage());
            log_message('error', "[ORDER-MONITOR] Stack trace: " . $e->getTraceAsString());
        }
    }
}
