<?php

namespace App\Models;

use CodeIgniter\Model;

class PasswordResetModel extends Model
{
    protected $table = 'password_resets';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'email',
        'token',
        'expires_at',
        'is_used',
        'ip_address',
        'user_agent',
        'created_at'
    ];
    protected $useTimestamps = false; // We'll handle timestamps manually
    
    protected $db;
    
    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    /**
     * Create password_resets table if it doesn't exist
     */
    public function createTableIfNotExists()
    {
        try {
            $sql = "CREATE TABLE IF NOT EXISTS password_resets (
                id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(255) NOT NULL,
                token VARCHAR(255) NOT NULL UNIQUE,
                expires_at DATETIME NOT NULL,
                is_used TINYINT(1) NOT NULL DEFAULT 0,
                ip_address VARCHAR(45) NULL,
                user_agent TEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_email (email),
                INDEX idx_token (token),
                INDEX idx_expires_at (expires_at),
                INDEX idx_created_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
            
            $this->db->query($sql);
            return true;
        } catch (\Exception $e) {
            log_message('error', 'Failed to create password_resets table: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Generate and store a new password reset token
     */
    public function generateResetToken(string $email): string
    {
        // Ensure table exists
        $this->createTableIfNotExists();
        
        // Generate secure token
        $token = bin2hex(random_bytes(32)); // 64 character hex string
        
        // Clean up any existing unused tokens for this email
        $this->db->table($this->table)
                 ->where('email', $email)
                 ->where('is_used', 0)
                 ->delete();
        
        // Get client information for security
        $request = service('request');
        $ipAddress = $request->getIPAddress();
        $userAgent = $request->getUserAgent()->getAgentString();
        
        // Set expiration time to 1 hour from now
        $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Insert new reset token
        $this->db->table($this->table)->insert([
            'email' => $email,
            'token' => $token,
            'expires_at' => $expiresAt,
            'is_used' => 0,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        log_message('info', "Generated password reset token for email: {$email}, expires at: {$expiresAt}");
        
        return $token;
    }

    /**
     * Verify a reset token and mark it as used
     */
    public function verifyResetToken(string $token): ?array
    {
        log_message('info', "[PASSWORD RESET] Verifying token: {$token}");
        
        // Find valid token
        $record = $this->db->table($this->table)
                           ->where('token', $token)
                           ->where('is_used', 0)
                           ->where('expires_at > NOW()')
                           ->get()
                           ->getRowArray();
        
        if ($record) {
            log_message('info', "[PASSWORD RESET] Valid token found for email: {$record['email']}");
            return $record;
        }
        
        log_message('warning', "[PASSWORD RESET] Invalid or expired token: {$token}");
        return null;
    }

    /**
     * Mark token as used
     */
    public function markTokenAsUsed(string $token): bool
    {
        $updated = $this->db->table($this->table)
                           ->where('token', $token)
                           ->update(['is_used' => 1]);
        
        if ($updated) {
            log_message('info', "[PASSWORD RESET] Token marked as used: {$token}");
            return true;
        }
        
        return false;
    }

    /**
     * Clean up expired tokens
     */
    public function cleanupExpiredTokens(): int
    {
        $deleted = $this->db->table($this->table)
                           ->where('expires_at <', date('Y-m-d H:i:s'))
                           ->delete();
        
        if ($deleted > 0) {
            log_message('info', "Cleaned up {$deleted} expired password reset tokens");
        }
        
        return $deleted;
    }

    /**
     * Get recent reset attempt count for rate limiting
     */
    public function getRecentAttemptCount(string $email, int $minutes = 60): int
    {
        try {
            $since = date('Y-m-d H:i:s', strtotime("-{$minutes} minutes"));
            
            return $this->db->table($this->table)
                           ->where('email', $email)
                           ->where('created_at >', $since)
                           ->countAllResults();
        } catch (\Exception $e) {
            log_message('error', 'Failed to get recent reset attempt count: ' . $e->getMessage());
            return 0; // Return 0 on error to avoid blocking
        }
    }

    /**
     * Check if email has exceeded reset attempts
     */
    public function isRateLimited(string $email, int $maxAttempts = 3, int $minutes = 60): bool
    {
        try {
            return $this->getRecentAttemptCount($email, $minutes) >= $maxAttempts;
        } catch (\Exception $e) {
            log_message('error', 'Rate limiting check failed: ' . $e->getMessage());
            return false; // Don't block on error
        }
    }

    /**
     * Get latest reset token for email (for debugging)
     */
    public function getLatestToken(string $email): ?array
    {
        return $this->db->table($this->table)
                       ->where('email', $email)
                       ->where('is_used', 0)
                       ->where('expires_at >', date('Y-m-d H:i:s'))
                       ->orderBy('created_at', 'DESC')
                       ->get()
                       ->getRowArray();
    }
}