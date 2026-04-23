<?php

namespace App\Services;

/**
 * Email Queue Service
 * Handles asynchronous email sending via file-based queue
 * Emails are queued and processed in background without blocking UI
 */
class EmailQueueService
{
    protected $queuePath;

    public function __construct()
    {
        $this->queuePath = WRITEPATH . 'cache/email_queue/';
        
        // Create queue directory if it doesn't exist
        if (!is_dir($this->queuePath)) {
            mkdir($this->queuePath, 0755, true);
        }
    }

    /**
     * Queue an email for async sending
     * 
     * @param string $type Email type (confirmed, ready, completed, cancelled)
     * @param int $orderId Order ID
     * @param int $studentId Student ID
     * @return bool Success status
     */
    public function queueOrderEmail(string $type, int $orderId, int $studentId): bool
    {
        try {
            $queueItem = [
                'type' => $type,
                'order_id' => $orderId,
                'student_id' => $studentId,
                'queued_at' => date('Y-m-d H:i:s'),
                'status' => 'pending'
            ];

            $filename = $this->queuePath . 'email_' . $type . '_' . $orderId . '_' . time() . '.json';
            
            $written = file_put_contents($filename, json_encode($queueItem));
            
            if ($written !== false) {
                log_message('info', "[EMAIL-QUEUE] Email queued successfully: {$filename}");
                
                // Trigger async processing immediately (non-blocking)
                $this->triggerAsyncProcessing();
                
                return true;
            }
            
            log_message('error', "[EMAIL-QUEUE] Failed to write queue file: {$filename}");
            return false;
            
        } catch (\Exception $e) {
            log_message('error', "[EMAIL-QUEUE] Error queuing email: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Trigger async processing of queued emails (non-blocking)
     */
    protected function triggerAsyncProcessing(): void
    {
        try {
            // Call a PHP script directly to process the queue without waiting
            $scriptPath = FCPATH . '../process_email_queue.php';
            
            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                // Windows: Use start command to run in background
                $command = 'start /B php "' . $scriptPath . '"';
                pclose(popen($command, 'r'));
            } else {
                // Linux/Unix: Use & to run in background
                exec('php "' . $scriptPath . '" > /dev/null 2>&1 &');
            }
            
            log_message('info', "[EMAIL-QUEUE] Async processing triggered");
        } catch (\Exception $e) {
            log_message('error', "[EMAIL-QUEUE] Error triggering async processing: " . $e->getMessage());
        }
    }

    /**
     * Process all queued emails
     * This is called by the CLI command
     * 
     * @return int Number of emails processed
     */
    public function processQueue(): int
    {
        $processed = 0;
        
        try {
            helper('order_email');
            
            $files = glob($this->queuePath . 'email_*.json');
            
            if (empty($files)) {
                log_message('info', "[EMAIL-QUEUE] No emails in queue");
                return 0;
            }
            
            log_message('info', "[EMAIL-QUEUE] Processing " . count($files) . " emails");
            
            foreach ($files as $file) {
                try {
                    $queueItem = json_decode(file_get_contents($file), true);
                    
                    if (!$queueItem) {
                        log_message('error', "[EMAIL-QUEUE] Invalid queue file: {$file}");
                        unlink($file);
                        continue;
                    }
                    
                    $type = $queueItem['type'];
                    $orderId = $queueItem['order_id'];
                    $studentId = $queueItem['student_id'];
                    
                    log_message('info', "[EMAIL-QUEUE] Processing {$type} email for order {$orderId}");
                    
                    // Send email based on type
                    $result = false;
                    switch ($type) {
                        case 'confirmed':
                            $result = sendOrderConfirmedEmailHelper($orderId, $studentId);
                            break;
                        
                        case 'ready':
                        case 'ready_for_pickup':
                            $result = sendOrderReadyEmailWithQR($orderId, $studentId);
                            break;
                        
                        case 'completed':
                            $result = sendOrderCompletedEmailHelper($orderId, $studentId);
                            break;
                        
                        case 'cancelled':
                            $result = sendOrderCancelledEmailHelper($orderId, $studentId);
                            break;
                    }
                    
                    if ($result) {
                        log_message('info', "[EMAIL-QUEUE] Email sent successfully: {$type} for order {$orderId}");
                        unlink($file); // Remove from queue
                        $processed++;
                    } else {
                        log_message('error', "[EMAIL-QUEUE] Email sending failed: {$type} for order {$orderId}");
                        
                        // Keep file but mark as failed (optional: add retry logic)
                        $queueItem['status'] = 'failed';
                        $queueItem['failed_at'] = date('Y-m-d H:i:s');
                        file_put_contents($file, json_encode($queueItem));
                    }
                    
                } catch (\Exception $e) {
                    log_message('error', "[EMAIL-QUEUE] Error processing queue file {$file}: " . $e->getMessage());
                }
            }
            
            log_message('info', "[EMAIL-QUEUE] Processed {$processed} emails successfully");
            
        } catch (\Exception $e) {
            log_message('error', "[EMAIL-QUEUE] Error processing email queue: " . $e->getMessage());
        }
        
        return $processed;
    }

    /**
     * Get queue statistics
     * 
     * @return array Queue stats
     */
    public function getQueueStats(): array
    {
        $files = glob($this->queuePath . 'email_*.json');
        
        $pending = 0;
        $failed = 0;
        
        foreach ($files as $file) {
            $queueItem = json_decode(file_get_contents($file), true);
            if ($queueItem && isset($queueItem['status'])) {
                if ($queueItem['status'] === 'pending') {
                    $pending++;
                } elseif ($queueItem['status'] === 'failed') {
                    $failed++;
                }
            }
        }
        
        return [
            'total' => count($files),
            'pending' => $pending,
            'failed' => $failed
        ];
    }
}
