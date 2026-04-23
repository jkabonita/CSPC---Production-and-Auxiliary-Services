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
        $code = sprintf('%06d', mt_rand(100000, 999999));
        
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
        $this->db->table($this->table)->insert([
            'email' => $email,
            'code' => $code,
            'expires_at' => $expiresAt,
            'is_used' => 0,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        log_message('info', "Generated password reset code for email: {$email}, expires at: {$expiresAt}");
        
        return $code;
    }

    /**
     * Generate and store a new verification code
     */
    public function generateVerificationCode(int $userId, string $email): string
    {
        // Generate 6-digit verification code
        $code = sprintf('%06d', mt_rand(100000, 999999));
        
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
        $this->db->table($this->table)->insert([
            'email' => $email,
            'code' => $code,
            'expires_at' => $expiresAt,
            'is_used' => 0,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        log_message('info', "Generated verification code for email: {$email}, expires at: {$expiresAt}");
        
        return $code;
    }

    /**
     * Verify code by email (for password reset)
     */
    public function verifyCodeByEmail(string $email, string $code): bool
    {
        log_message('info', "[VERIFY START] Email: {$email}, Code: {$code}");
        
        // Check if code exists for this email (step by step)
        $step1 = $this->db->table($this->table)
                          ->where('email', $email)
                          ->get()
                          ->getResultArray();
        
        log_message('info', "[VERIFY STEP 1] All codes for email {$email}: " . json_encode($step1));
        
        $step2 = $this->db->table($this->table)
                          ->where('email', $email)
                          ->where('code', $code)
                          ->get()
                          ->getResultArray();
        
        log_message('info', "[VERIFY STEP 2] Codes matching email+code: " . json_encode($step2));
        
        $step3 = $this->db->table($this->table)
                          ->where('email', $email)
                          ->where('code', $code)
                          ->where('is_used', 0)
                          ->get()
                          ->getResultArray();
        
        log_message('info', "[VERIFY STEP 3] Codes matching email+code+unused: " . json_encode($step3));
        
        // Get current MySQL time for comparison
        $mysqlTime = $this->db->query('SELECT NOW() as now_time')->getRow();
        log_message('info', "[VERIFY STEP 4] MySQL NOW(): {$mysqlTime->now_time}");
        
        // Final query with all conditions
        $record = $this->db->table($this->table)
                           ->where('email', $email)
                           ->where('code', $code)
                           ->where('is_used', 0)
                           ->where('expires_at > NOW()')
                           ->get()
                           ->getRowArray();
        
        log_message('info', "[VERIFY STEP 5] Final matching record: " . json_encode($record));
        
        if ($record) {
            // Mark code as used
            $updateResult = $this->db->table($this->table)
                                     ->where('id', $record['id'])
                                     ->update(['is_used' => 1]);
            
            log_message('info', "[VERIFY SUCCESS] Code verified and marked as used. Update result: " . ($updateResult ? 'SUCCESS' : 'FAILED'));
            return true;
        }
        
        log_message('error', "[VERIFY FAIL] No matching record found for Email: {$email}, Code: {$code}");
        return false;
    }

    /**
     * Verify a code and mark it as used
     */
    public function verifyCode(int $userId, string $code): bool
    {
        log_message('info', "[VERIFY START] UserID: {$userId}, Code: {$code}");
        
        // Get the email directly from students_auth table to avoid composite model issues
        $authModel = new \App\Models\StudentAuthModel();
        $student = $authModel->find($userId);
        
        if (!$student) {
            log_message('error', "[VERIFY FAIL] Student not found for user ID: {$userId}");
            return false;
        }
        
        log_message('info', "[VERIFY STEP 1] Found student - UserID: {$userId}, Email: {$student['email']}");
        
        // Check if code exists for this email (step by step)
        $step1 = $this->db->table($this->table)
                          ->where('email', $student['email'])
                          ->get()
                          ->getResultArray();
        
        log_message('info', "[VERIFY STEP 2] All codes for email {$student['email']}: " . json_encode($step1));
        
        $step2 = $this->db->table($this->table)
                          ->where('email', $student['email'])
                          ->where('code', $code)
                          ->get()
                          ->getResultArray();
        
        log_message('info', "[VERIFY STEP 3] Codes matching email+code: " . json_encode($step2));
        
        $step3 = $this->db->table($this->table)
                          ->where('email', $student['email'])
                          ->where('code', $code)
                          ->where('is_used', 0)
                          ->get()
                          ->getResultArray();
        
        log_message('info', "[VERIFY STEP 4] Codes matching email+code+unused: " . json_encode($step3));
        
        // Get current MySQL time for comparison
        $mysqlTime = $this->db->query('SELECT NOW() as now_time')->getRow();
        log_message('info', "[VERIFY STEP 5] MySQL NOW(): {$mysqlTime->now_time}");
        
        // Final query with all conditions
        $record = $this->db->table($this->table)
                           ->where('email', $student['email'])
                           ->where('code', $code)
                           ->where('is_used', 0)
                           ->where('expires_at > NOW()')
                           ->get()
                           ->getRowArray();
        
        log_message('info', "[VERIFY STEP 6] Final matching record: " . json_encode($record));
        
        if ($record) {
            // Mark code as used
            $updateResult = $this->db->table($this->table)
                                     ->where('id', $record['id'])
                                     ->update(['is_used' => 1]);
            
            log_message('info', "[VERIFY SUCCESS] Code verified and marked as used. Update result: " . ($updateResult ? 'SUCCESS' : 'FAILED'));
            return true;
        }
        
        log_message('error', "[VERIFY FAIL] No matching record found for UserID: {$userId}, Code: {$code}, Email: {$student['email']}");
        return false;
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
     * Get latest verification code for email (for debugging)
     */
    public function getLatestCode(string $email): ?array
    {
        return $this->db->table($this->table)
                       ->where('email', $email)
                       ->where('is_used', 0)
                       ->where('expires_at >', date('Y-m-d H:i:s'))
                       ->orderBy('created_at', 'DESC')
                       ->get()
                       ->getRowArray();
    }

    /**
     * Debug method to test verification without using composite StudentModel
     */
    public function debugVerifyCode(int $userId, string $code): array
    {
        // Get the email directly from students_auth table to avoid composite model issues
        $authModel = new \App\Models\StudentAuthModel();
        $student = $authModel->find($userId);
        
        $result = [
            'user_id' => $userId,
            'code' => $code,
            'student_found' => !empty($student),
            'student_email' => $student['email'] ?? 'NOT_FOUND'
        ];
        
        if (!$student) {
            log_message('error', "Debug: Student not found for user ID: {$userId}");
            return array_merge($result, ['error' => 'Student not found']);
        }
        
        log_message('info', "Debug: Verifying code '{$code}' for user ID: {$userId}, email: {$student['email']}");
        
        // Get all codes for this email
        $allCodes = $this->db->table($this->table)
                            ->where('email', $student['email'])
                            ->orderBy('created_at', 'DESC')
                            ->get()
                            ->getResultArray();
        
        $result['all_codes'] = $allCodes;
        
        // Check for exact match
        $record = $this->db->table($this->table)
                           ->where('email', $student['email'])
                           ->where('code', $code)
                           ->where('is_used', 0)
                           ->where('expires_at > NOW()')
                           ->get()
                           ->getRowArray();
        
        $result['matching_record'] = $record;
        $result['verification_success'] = !empty($record);
        
        return $result;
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
                log_message('info', "Deleted {$deleted} verification codes for email: {$email} after successful login");
            }
            
            return true;
        } catch (\Exception $e) {
            log_message('error', 'Failed to delete verification codes for email: ' . $email . ' - ' . $e->getMessage());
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
}