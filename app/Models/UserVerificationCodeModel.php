<?php

namespace App\Models;

use CodeIgniter\Model;

class UserVerificationCodeModel extends Model
{
    protected $table = 'user_verification_codes';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'email',
        'code',
        'expires_at',
        'is_used',
        'ip_address',
        'user_agent'
    ];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = false; // We don't need updated_at for this table
    
    protected $db;
    
    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    /**
     * Generate and store a new verification code for password reset
     */
    public function generateCode(int $userId): ?string
    {
        // Get user email
        $authModel = new \App\Models\StudentAuthModel();
        $student = $authModel->find($userId);
        
        if (!$student) {
            log_message('error', "Cannot generate code - student not found for user ID: {$userId}");
            return null;
        }
        
        return $this->generateVerificationCodeByEmail($student['email']);
    }

    /**
     * Generate verification code by email only (for password reset)
     */
    public function generateVerificationCodeByEmail(string $email): string
    {
        // Generate 6-digit verification code
        $code = sprintf('%06d', random_int(0, 999999));
        
        // Clean up any existing unused codes for this email
        $this->db->table($this->table)
                 ->where('email', $email)
                 ->where('is_used', 0)
                 ->delete();
        
        // Get client information for security
        $request = service('request');
        $ipAddress = $request->getIPAddress();
        $userAgent = $request->getUserAgent()->getAgentString();
        
        // Set expiration time to 10 minutes from now for password reset
        $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));
        
        // Insert new verification code
        $inserted = $this->db->table($this->table)->insert([
            'email' => $email,
            'code' => $code,
            'expires_at' => $expiresAt,
            'is_used' => 0,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        if (!$inserted) {
            throw new \RuntimeException('Unable to store the password reset code.');
        }
        
        return $code;
    }

    /**
     * Generate and store a new verification code
     */
    public function generateVerificationCode(int $userId, string $email): string
    {
        // Generate 6-digit verification code
        $code = sprintf('%06d', random_int(0, 999999));
        
        // Clean up any existing unused codes for this email
        $this->db->table($this->table)
                 ->where('email', $email)
                 ->where('is_used', 0)
                 ->delete();
        
        // Get client information for security
        $request = service('request');
        $ipAddress = $request->getIPAddress();
        $userAgent = $request->getUserAgent()->getAgentString();
        
        // Set expiration time to 5 minutes from now
        $expiresAt = date('Y-m-d H:i:s', strtotime('+5 minutes'));
        
        // Insert new verification code
        $inserted = $this->db->table($this->table)->insert([
            'email' => $email,
            'code' => $code,
            'expires_at' => $expiresAt,
            'is_used' => 0,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        if (!$inserted) {
            throw new \RuntimeException('Unable to store the verification code.');
        }
        
        return $code;
    }

    /**
     * Verify code by email (for password reset)
     */
    public function verifyCodeByEmail(string $email, string $code): bool
    {
        return $this->consumeVerificationCode($email, $code);
    }

    /**
     * Verify a code and mark it as used
     */
    public function verifyCode(int $userId, string $code): bool
    {
        $authModel = new \App\Models\StudentAuthModel();
        $student = $authModel->find($userId);
        
        if (!$student) {
            return false;
        }

        return $this->consumeVerificationCode((string) $student['email'], $code);
    }

    /**
     * Clean up expired verification codes
     */
    public function cleanupExpiredCodes(): int
    {
        $builder = $this->db->table($this->table);
        $builder->where('expires_at <', date('Y-m-d H:i:s'));
        $deleted = $builder->delete();
        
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
        try {
            $since = date('Y-m-d H:i:s', strtotime("-{$minutes} minutes"));
            
            return $this->db->table($this->table)
                           ->where('email', $email)
                           ->where('created_at >', $since)
                           ->countAllResults();
        } catch (\Exception $e) {
            log_message('error', 'Failed to get recent attempt count: ' . $e->getMessage());
            return 0; // Return 0 on error to avoid blocking
        }
    }

    /**
     * Check if email has exceeded verification attempts
     */
    public function isRateLimited(string $email, int $maxAttempts = 5, int $minutes = 60): bool
    {
        try {
            return $this->getRecentAttemptCount($email, $minutes) >= $maxAttempts;
        } catch (\Exception $e) {
            log_message('error', 'Rate limiting check failed: ' . $e->getMessage());
            return false; // Don't block on error
        }
    }

    /**
     * Mark all codes for an email as used (cleanup)
     */
    public function markAllUsed(string $email): bool
    {
        return $this->db->table($this->table)
                       ->where('email', $email)
                       ->where('is_used', 0)
                       ->update(['is_used' => 1]);
    }

    /**
     * Delete all verification codes for an email after successful login
     * This prevents database stacking up with unused codes
     */
    public function deleteAllCodesForEmail(string $email): bool
    {
        try {
            $deleted = $this->db->table($this->table)
                               ->where('email', $email)
                               ->delete();
            
            if ($deleted > 0) {
                log_message('info', 'Verification codes deleted after successful use.');
            }
            
            return true;
        } catch (\Exception $e) {
            log_message('error', 'Failed to delete verification codes.');
            return false;
        }
    }

    public function deleteCodeByEmailAndCode(string $email, string $code): bool
    {
        try {
            return $this->db->table($this->table)
                ->where('email', $email)
                ->where('code', $code)
                ->delete() !== false;
        } catch (\Throwable $e) {
            log_message('error', 'Failed to remove an undelivered verification code.');
            return false;
        }
    }

    /**
     * Delete all verification codes for a user ID after successful login
     */
    public function deleteAllCodesForUser(int $userId): bool
    {
        try {
            // Get user email
            $authModel = new \App\Models\StudentAuthModel();
            $student = $authModel->find($userId);
            
            if (!$student) {
                log_message('error', "Cannot delete codes - student not found for user ID: {$userId}");
                return false;
            }
            
            return $this->deleteAllCodesForEmail($student['email']);
        } catch (\Exception $e) {
            log_message('error', 'Failed to delete verification codes for user ID: ' . $userId . ' - ' . $e->getMessage());
            return false;
        }
    }

    private function consumeVerificationCode(string $email, string $code): bool
    {
        $record = $this->db->table($this->table)
            ->select('id')
            ->where('email', $email)
            ->where('code', $code)
            ->where('is_used', 0)
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getRowArray();

        if (!$record) {
            return false;
        }

        $this->db->table($this->table)
            ->where('id', $record['id'])
            ->where('is_used', 0)
            ->update(['is_used' => 1]);

        return $this->db->affectedRows() === 1;
    }
}
