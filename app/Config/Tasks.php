<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use CodeIgniter\Tasks\Schedule;

class Tasks extends BaseConfig
{
    /**
     * Register any tasks within this method for the application.
     */
    public function init(Schedule $schedule)
    {
        // Run QR code expiration check every hour
        $schedule->command('qr:check-expired')->hourly();
    }
} 