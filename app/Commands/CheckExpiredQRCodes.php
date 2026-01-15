<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Models\OrderModel;
use App\Models\VehiclePassModel;

class CheckExpiredQRCodes extends BaseCommand
{
    protected $group       = 'Custom';
    protected $name       = 'qr:check-expired';
    protected $description = 'Checks and updates expired QR codes for both orders and vehicle passes, and handles sticker expiration';

    public function run(array $params)
    {
        CLI::write('========================================', 'yellow');
        CLI::write('  QR Code & Sticker Expiration Check', 'yellow');
        CLI::write('========================================', 'yellow');
        CLI::newLine();
        
        $this->processExpiredOrderQRCodes();
        CLI::newLine();
        
        $this->processExpiredVehiclePassQRCodes();
        CLI::newLine();
        
        $this->processExpiredStickerValidity();
        CLI::newLine();
        
        CLI::write('========================================', 'green');
        CLI::write('  Expiration check completed!', 'green');
        CLI::write('========================================', 'green');
    }
    
    /**
     * Process expired ORDER QR codes
     * Orders with expired QR codes are marked as 'cancelled'
     */
    private function processExpiredOrderQRCodes()
    {
        CLI::write('🛒 Checking expired ORDER QR codes...', 'cyan');
        
        $orderModel = new OrderModel();

        // Get all orders with expired QR codes that are still pending
        $expiredOrders = $orderModel->where('status', 'pending')
                                   ->where('qr_expires_at IS NOT NULL')
                                   ->where('qr_expires_at <', date('Y-m-d H:i:s'))
                                   ->findAll();

        $updatedOrders = 0;

        foreach ($expiredOrders as $order) {
            // Update order status to cancelled due to QR expiration
            $orderModel->update($order['id'], [
                'status' => 'cancelled',
                'cancellation_reason' => 'Automatically cancelled - QR code expired without payment',
                'cancelled_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]);
            $updatedOrders++;
            
            CLI::write("  ⏰ Order #{$order['order_number']} cancelled (QR expired)", 'yellow');
            
            // Send notification to student
            $this->createNotification(
                $order['student_id'],
                $order['id'],
                'order_update',
                'Order Cancelled - QR Expired',
                "Your order #{$order['order_number']} has been automatically cancelled because the payment QR code expired without being scanned.",
                [
                    'order_id' => $order['id'],
                    'order_number' => $order['order_number'],
                    'reason' => 'QR code expired without payment',
                    'cancelled_at' => date('Y-m-d H:i:s')
                ],
                '/student/orders/view/' . $order['id']
            );
        }

        if ($updatedOrders > 0) {
            CLI::write("  ✅ Cancelled $updatedOrders orders with expired QR codes.", 'green');
            log_message('info', '[QR-CLEANUP] Cancelled ' . $updatedOrders . ' orders due to QR expiration');
        } else {
            CLI::write('  ✓ No expired order QR codes found.', 'green');
        }
    }
    
    /**
     * Process expired VEHICLE PASS QR codes
     * Vehicle passes with expired QR codes (no payment within 7 days) are cancelled
     */
    private function processExpiredVehiclePassQRCodes()
    {
        CLI::write('🚗 Checking expired VEHICLE PASS QR codes...', 'cyan');
        
        $vehiclePassModel = new VehiclePassModel();

        // Get all vehicle passes with expired QR codes that are still in partially_approved stage
        // These are approved passes where student hasn't paid within 7 days
        $expiredVehiclePasses = $vehiclePassModel
            ->where('status', 'approved')
            ->where('approval_stage', 'partially_approved')
            ->where('qr_expires_at IS NOT NULL')
            ->where('qr_expires_at <', date('Y-m-d H:i:s'))
            ->findAll();

        $cancelledPasses = 0;

        foreach ($expiredVehiclePasses as $pass) {
            // Update vehicle pass status to cancelled due to non-payment
            $vehiclePassModel->update($pass['id'], [
                'status' => 'cancelled',
                'approval_stage' => 'cancelled',
                'remarks' => 'Automatically cancelled due to non-payment within 7 days of approval',
                'cancelled_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]);
            $cancelledPasses++;
            
            CLI::write("  ⏰ Vehicle Pass #{$pass['application_number']} cancelled (QR expired - no payment)", 'yellow');
            
            // Send notification to student
            $this->createNotification(
                $pass['student_id'],
                $pass['id'],
                'vehicle_pass_update',
                'Vehicle Pass Cancelled - Payment Not Received',
                "Your vehicle pass application #{$pass['application_number']} has been automatically cancelled because payment was not completed within 7 days of approval.",
                [
                    'application_id' => $pass['id'],
                    'application_number' => $pass['application_number'],
                    'cancellation_reason' => 'Payment not completed within 7 days',
                    'cancelled_at' => date('Y-m-d H:i:s')
                ],
                '/student/vehicle-pass/view/' . $pass['id']
            );
        }

        if ($cancelledPasses > 0) {
            CLI::write("  ✅ Cancelled $cancelledPasses vehicle passes with expired QR codes (no payment).", 'green');
            log_message('info', '[QR-CLEANUP] Cancelled ' . $cancelledPasses . ' vehicle passes due to QR expiration');
        } else {
            CLI::write('  ✓ No expired vehicle pass QR codes found.', 'green');
        }
    }
    
    /**
     * Process expired STICKER VALIDITY (2-year expiry)
     * Vehicle passes with expired sticker_valid_until date are marked as 'expired'
     */
    private function processExpiredStickerValidity()
    {
        CLI::write('🏷️ Checking expired STICKER validity (2-year expiry)...', 'cyan');
        
        $vehiclePassModel = new VehiclePassModel();

        // Get all vehicle passes with expired sticker validity
        // These are fully approved passes where the 2-year validity period has ended
        $expiredStickers = $vehiclePassModel
            ->where('status', 'approved')
            ->whereIn('approval_stage', ['fully_approved', 'partially_approved'])
            ->where('sticker_valid_until IS NOT NULL')
            ->where('sticker_valid_until <', date('Y-m-d'))
            ->findAll();

        $expiredCount = 0;

        foreach ($expiredStickers as $pass) {
            // Update vehicle pass status to expired
            $vehiclePassModel->update($pass['id'], [
                'status' => 'expired',
                'remarks' => ($pass['remarks'] ? $pass['remarks'] . ' | ' : '') . 'Vehicle pass sticker expired on ' . date('F j, Y', strtotime($pass['sticker_valid_until'])) . '. Please apply for renewal.',
                'updated_at' => date('Y-m-d H:i:s')
            ]);
            $expiredCount++;
            
            CLI::write("  ⏰ Vehicle Pass #{$pass['application_number']} expired (Sticker: {$pass['sticker_number']}, Expired: {$pass['sticker_valid_until']})", 'yellow');
            
            // Send notification to student about expiration
            $this->createNotification(
                $pass['student_id'],
                $pass['id'],
                'vehicle_pass_update',
                'Vehicle Pass Expired - Renewal Required',
                "Your vehicle pass (Sticker #{$pass['sticker_number']}) for application #{$pass['application_number']} has expired as of " . date('F j, Y', strtotime($pass['sticker_valid_until'])) . ". Please apply for a new vehicle pass to continue campus access.",
                [
                    'application_id' => $pass['id'],
                    'application_number' => $pass['application_number'],
                    'sticker_number' => $pass['sticker_number'],
                    'expired_at' => $pass['sticker_valid_until'],
                    'reason' => '2-year sticker validity period ended'
                ],
                '/student/vehicle-pass'
            );
        }

        if ($expiredCount > 0) {
            CLI::write("  ✅ Marked $expiredCount vehicle passes as expired (sticker validity ended).", 'green');
            log_message('info', '[STICKER-EXPIRY] Marked ' . $expiredCount . ' vehicle passes as expired due to sticker validity ending');
        } else {
            CLI::write('  ✓ No expired sticker validity found.', 'green');
        }
    }
    
    /**
     * Create notification for student
     */
    private function createNotification(int $studentId, int $relatedId, string $type, string $title, string $message, array $data, string $actionUrl)
    {
        try {
            $db = \Config\Database::connect();
            $db->table('notifications')->insert([
                'student_id' => $studentId,
                'admin_id' => null,
                'related_id' => $relatedId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'data' => json_encode($data),
                'action_url' => $actionUrl,
                'action_text' => 'View Details',
                'is_read' => 0,
                'created_at' => date('Y-m-d H:i:s')
            ]);
        } catch (\Exception $e) {
            log_message('error', '[QR-CLEANUP] Failed to send notification: ' . $e->getMessage());
        }
    }
}
