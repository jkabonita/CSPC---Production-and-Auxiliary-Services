<?php

namespace App\Config;

use CodeIgniter\Config\BaseConfig;

/**
 * QR Code Configuration
 * 
 * Configure QR code generation, encryption, and scanning settings
 */
class QRConfig extends BaseConfig
{
    /**
     * Enable QR code encryption by default
     */
    public bool $encryptionEnabled = true;
    
    /**
     * QR code encryption key (can be overridden by environment variable)
     * Set QR_ENCRYPTION_KEY in .env for production
     */
    public string $encryptionKey = 'prodaxsys-qr-encryption-key-2024-secure';
    
    /**
     * QR code expiration settings
     */
    public array $expiration = [
        'default_hours' => 24,      // Default QR expiration in hours
        'max_hours' => 168,         // Maximum allowed expiration (7 days)
        'min_hours' => 1,           // Minimum allowed expiration
        'check_expired' => true     // Check expiration when scanning
    ];
    
    /**
     * QR code generation settings
     */
    public array $generation = [
        'size' => 300,              // Default QR code size in pixels
        'margin' => 10,             // Default margin around QR code
        'error_correction' => 'medium', // Error correction level: low, medium, quartile, high
        'format' => 'auto',         // Format: png, svg, auto (png if GD available, svg otherwise)
        'background_color' => [255, 255, 255], // RGB background color
        'foreground_color' => [0, 0, 0]        // RGB foreground color
    ];
    
    /**
     * QR code security settings
     */
    public array $security = [
        'require_admin_scan' => true,   // Only admins can scan QR codes
        'log_scans' => true,            // Log all QR scans
        'prevent_replay' => false,      // Prevent replay attacks (requires database tracking)
        'max_scan_attempts' => 5        // Maximum scan attempts before lockout
    ];
    
    /**
     * QR code storage settings
     */
    public array $storage = [
        'path' => WRITEPATH . 'uploads/qr_codes/',
        'cleanup_expired' => true,      // Auto-cleanup expired QR files
        'retention_days' => 30,         // Keep QR files for N days after expiration
        'max_file_size' => 1048576     // Maximum QR file size in bytes (1MB)
    ];
    
    /**
     * Batch processing settings
     */
    public array $batch = [
        'max_batch_size' => 100,        // Maximum QR codes to process in one batch
        'timeout_seconds' => 300,       // Batch processing timeout
        'memory_limit' => '256M'        // Memory limit for batch operations
    ];
    
    /**
     * Admin interface settings
     */
    public array $admin = [
        'show_encryption_status' => true,   // Show encryption status in admin
        'allow_encryption_toggle' => false, // Allow admins to toggle encryption
        'show_qr_preview' => true,          // Show QR code preview in admin
        'download_enabled' => true          // Allow QR code downloads
    ];
    
    /**
     * Development/debugging settings
     */
    public array $debug = [
        'log_qr_data' => false,         // Log QR data content (security risk in production)
        'show_debug_info' => false,     // Show debug info in responses
        'test_mode' => false,           // Enable test mode features
        'bypass_expiration' => false    // Bypass expiration checks (dev only)
    ];
    
    /**
     * Get encryption key from environment or config
     */
    public function getEncryptionKey(): string
    {
        // Priority: environment variable > config > default
        return env('QR_ENCRYPTION_KEY') ?? $this->encryptionKey;
    }
    
    /**
     * Check if encryption is enabled
     */
    public function isEncryptionEnabled(): bool
    {
        // Can be disabled via environment variable
        if (env('QR_ENCRYPTION_DISABLED') === 'true') {
            return false;
        }
        
        return $this->encryptionEnabled;
    }
    
    /**
     * Get QR expiration time in seconds
     */
    public function getExpirationSeconds(int $hours = null): int
    {
        $hours = $hours ?? $this->expiration['default_hours'];
        
        // Enforce min/max limits
        $hours = max($this->expiration['min_hours'], $hours);
        $hours = min($this->expiration['max_hours'], $hours);
        
        return $hours * 3600;
    }
    
    /**
     * Get storage path with trailing slash
     */
    public function getStoragePath(): string
    {
        $path = rtrim($this->storage['path'], '/\\') . DIRECTORY_SEPARATOR;
        
        // Ensure directory exists
        if (!is_dir($path)) {
            mkdir($path, 0755, true);
        }
        
        return $path;
    }
    
    /**
     * Validate QR configuration
     */
    public function validate(): array
    {
        $errors = [];
        
        // Check encryption key length
        if (strlen($this->getEncryptionKey()) < 16) {
            $errors[] = 'Encryption key must be at least 16 characters long';
        }
        
        // Check storage path
        if (!is_writable($this->getStoragePath())) {
            $errors[] = 'QR storage path is not writable: ' . $this->getStoragePath();
        }
        
        // Check expiration settings
        if ($this->expiration['min_hours'] >= $this->expiration['max_hours']) {
            $errors[] = 'Minimum expiration hours must be less than maximum';
        }
        
        // Check generation settings
        if ($this->generation['size'] < 50 || $this->generation['size'] > 2000) {
            $errors[] = 'QR size must be between 50 and 2000 pixels';
        }
        
        return $errors;
    }
    
    /**
     * Get configuration summary for admin display
     */
    public function getSummary(): array
    {
        return [
            'encryption_enabled' => $this->isEncryptionEnabled(),
            'default_expiration_hours' => $this->expiration['default_hours'],
            'default_size' => $this->generation['size'],
            'storage_path' => $this->getStoragePath(),
            'batch_enabled' => true,
            'admin_features' => [
                'encryption_status' => $this->admin['show_encryption_status'],
                'qr_preview' => $this->admin['show_qr_preview'],
                'downloads' => $this->admin['download_enabled']
            ],
            'security_features' => [
                'admin_only_scan' => $this->security['require_admin_scan'],
                'scan_logging' => $this->security['log_scans'],
                'replay_prevention' => $this->security['prevent_replay']
            ]
        ];
    }
}