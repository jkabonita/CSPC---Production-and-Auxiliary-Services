<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Password Reset Tokens Model
 * Manages password reset tokens for Admin, Cashier, and GSU users
 */
class PasswordResetTokenModel extends Model
{
    protected $table = 'password_reset_tokens';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'user_type',
        'user_id',
        'email',
        'token',
        'token_hash',
        'expires_at',
        'used_at',
        'ip_address',
        'user_agent',
        'created_at'
    ];

    // Dates
    protected $useTimestamps = false; // Manually handle created_at to avoid updated_at issues
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    /**
     * Generate a secure password reset token
     * @param string $userType Type of user (admin, cashier, gsu)
     * @param int $userId User ID
     * @param string $email User email
     * @param string $ipAddress IP address
     * @param string $userAgent User agent
     * @return array|null Token data or null on failure
     */
    public function createResetToken(string $userType, int $userId, string $email, string $ipAddress = null, string $userAgent = null): ?array
    {
        // Generate random 6-digit verification code
        $token = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        
        // Hash the token for storage
        $tokenHash = password_hash($token, PASSWORD_DEFAULT);
        
        // Set expiration (5 minutes from now)
        $expiresAt = date('Y-m-d H:i:s', strtotime('+5 minutes'));
        
        // Delete any existing unused tokens for this user
        $this->where('user_type', $userType)
             ->where('user_id', $userId)
             ->where('used_at IS NULL')
             ->delete();
        
        // Insert new token
        $data = [
            'user_type' => $userType,
            'user_id' => $userId,
            'email' => $email,
            'token' => $token, // Store plain token for email (will be removed after sending)
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        if ($this->insert($data)) {
            return [
                'id' => $this->getInsertID(),
                'token' => $token,
                'token_hash' => $tokenHash,
                'expires_at' => $expiresAt
            ];
        }
        
        return null;
    }

    /**
     * Validate a reset token
     * @param string $token Plain text token
     * @param string $userType Type of user
     * @return array|null Token record if valid, null otherwise
     */
    public function validateToken(string $token, string $userType): ?array
    {
        // Find all non-expired, unused tokens for this user type
        $tokens = $this->where('user_type', $userType)
                       ->where('expires_at >', date('Y-m-d H:i:s'))
                       ->where('used_at IS NULL')
                       ->findAll();
        
        // Check each token hash
        foreach ($tokens as $record) {
            if (password_verify($token, $record['token_hash'])) {
                return $record;
            }
        }
        
        return null;
    }

    /**
     * Mark a token as used
     * @param int $tokenId Token ID
     * @return bool Success status
     */
    public function markTokenAsUsed(int $tokenId): bool
    {
        return $this->update($tokenId, [
            'used_at' => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * Clean up expired tokens (older than 24 hours)
     * @return int Number of deleted records
     */
    public function cleanupExpiredTokens(): int
    {
        $this->where('expires_at <', date('Y-m-d H:i:s', strtotime('-24 hours')))
             ->delete();
        
        return $this->db->affectedRows();
    }

    /**
     * Get active token for a user
     * @param string $userType Type of user
     * @param int $userId User ID
     * @return array|null Active token record or null
     */
    public function getActiveToken(string $userType, int $userId): ?array
    {
        return $this->where('user_type', $userType)
                    ->where('user_id', $userId)
                    ->where('expires_at >', date('Y-m-d H:i:s'))
                    ->where('used_at IS NULL')
                    ->first();
    }

    /**
     * Revoke all tokens for a user
     * @param string $userType Type of user
     * @param int $userId User ID
     * @return bool Success status
     */
    public function revokeUserTokens(string $userType, int $userId): bool
    {
        return $this->where('user_type', $userType)
                    ->where('user_id', $userId)
                    ->where('used_at IS NULL')
                    ->delete();
    }

    /**
     * Check if user has recently requested a reset (rate limiting)
     * @param string $userType Type of user
     * @param int $userId User ID
     * @param int $minutes Time window in minutes (default: 5)
     * @return bool True if recent request exists
     */
    public function hasRecentRequest(string $userType, int $userId, int $minutes = 5): bool
    {
        $recentTime = date('Y-m-d H:i:s', strtotime("-{$minutes} minutes"));
        
        $count = $this->where('user_type', $userType)
                      ->where('user_id', $userId)
                      ->where('created_at >', $recentTime)
                      ->countAllResults();
        
        return $count > 0;
    }
}
