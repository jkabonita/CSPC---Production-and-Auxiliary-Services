<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Services\EmailQueueService;

class ProcessEmailQueue extends BaseCommand
{
    protected $group       = 'Email';
    protected $name        = 'email:process-queue';
    protected $description = 'Process queued emails asynchronously';

    public function run(array $params)
    {
        CLI::write('Starting email queue processing...', 'green');
        
        $emailQueueService = new EmailQueueService();
        
        try {
            $processed = $emailQueueService->processQueue();
            
            if ($processed > 0) {
                CLI::write("Successfully processed {$processed} email(s)", 'green');
            } else {
                CLI::write('No emails to process', 'yellow');
            }
            
            $stats = $emailQueueService->getQueueStats();
            CLI::write("Queue stats - Total: {$stats['total']}, Pending: {$stats['pending']}, Failed: {$stats['failed']}", 'blue');
            
        } catch (\Exception $e) {
            CLI::error('Error processing email queue: ' . $e->getMessage());
        }
    }
}
