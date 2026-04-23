<?php

namespace App\Models;

use CodeIgniter\Model;

class VerificationCodeModel extends Model
{
    protected $table = 'admin_verification_codes';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'admin_id',
        'email',
        'verification_code',
        'expires_at',
        'used_at',
        'created_at'
    ];
    protected $useTimestamps = false; // We'll handle timestamps manually for more control

    /**
     * Generate and store a new verification code
     */
    public function generateVerificationCode(int $adminId, string $email): string
    {
        // Generate 6-digit verification code
        $code = sprintf('%06d', mt_rand(100000, 999999));
        
        // Set expiration time (10 minutes from now)
        $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));
        
        // Clean up any existing unused codes for this admin
        $this->where('admin_id', $adminId)
             ->where('used_at IS NULL')
             ->delete();
        
        // Insert new verification code
        $this->insert([
            'admin_id' => $adminId,
            'email' => $email,
            'verification_code' => $code,
            'expires_at' => $expiresAt,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        log_message('info', "Generated verification code for admin ID: {$adminId}, email: {$email}");
        
        return $code;
    }

    /**
     * Verify a code and mark it as used
     */
    public function verifyCode(int $adminId, string $code): bool
    {
        $record = $this->where('admin_id', $adminId)
                      ->where('verification_code', $code)
                      ->where('used_at IS NULL')
                      ->where('expires_at >', date('Y-m-d H:i:s'))
                      ->first();
        
        if ($record) {
            // Mark code as used
            $this->update($record['id'], [
                'used_at' => date('Y-m-d H:i:s')
            ]);
            
            log_message('info', "Verification code verified successfully for admin ID: {$adminId}");
            return true;
        }
        
        log_message('warning', "Invalid or expired verification code for admin ID: {$adminId}");
        return false;
    }

    /**
     * Clean up expired verification codes
     */
    public function cleanupExpiredCodes(): int
    {
        $deleted = $this->where('expires_at <', date('Y-m-d H:i:s'))->delete();
        
        if ($deleted > 0) {
            log_message('info', "Cleaned up {$deleted} expired verification codes");
        }
        
        return $deleted;
    }

    /**
     * Get verification attempt count for rate limiting
     */
    public function getRecentAttemptCount(string $email, int $minutes = 60): int
    {
        $since = date('Y-m-d H:i:s', strtotime("-{$minutes} minutes"));
        
        return $this->where('email', $email)
                   ->where('created_at >', $since)
                   ->countAllResults();
    }

    /**
     * Check if email has exceeded verification attempts
     */
    public function isRateLimited(string $email, int $maxAttempts = 5, int $minutes = 60): bool
    {
        return $this->getRecentAttemptCount($email, $minutes) >= $maxAttempts;
    }
}