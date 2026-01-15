<?php

namespace App\Models;

use CodeIgniter\Model;

class AdminModel extends Model
{
    protected $table = 'admins';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'username', 
        'password_hash', 
        'full_name', 
        'email', 
        'last_login', 
        'login_count'
    ];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    /**
     * Override find to map password_hash to password for compatibility
     */
    public function find($id = null)
    {
        $result = parent::find($id);
        if ($result && is_array($result)) {
            $result['password'] = $result['password_hash'];
            $result['name'] = $result['full_name'];
        }
        return $result;
    }

    /**
     * Override first to map password_hash to password for compatibility
     */
    public function first()
    {
        $result = parent::first();
        if ($result && is_array($result)) {
            $result['password'] = $result['password_hash'];
            $result['name'] = $result['full_name'];
        }
        return $result;
    }

    /**
     * Validate admin login credentials using email or username
     */
    public function validateLogin(string $identifier, string $password): ?array
    {
        $admin = $this->where('email', $identifier)
                      ->orWhere('username', $identifier)
                      ->first();

        if ($admin) {
            log_message('info', '[ADMIN-AUTH] Login attempt for: ' . $identifier);
            
            if (password_verify($password, $admin['password_hash'])) {
                log_message('info', '[ADMIN-AUTH] Password verification successful for: ' . $identifier);
                // Update last login time
                $this->update($admin['id'], [
                    'last_login' => date('Y-m-d H:i:s'),
                    'login_count' => ($admin['login_count'] ?? 0) + 1
                ]);
                return $admin;
            } else {
                log_message('warning', '[ADMIN-AUTH] Password verification failed for: ' . $identifier);
            }
        } else {
            log_message('warning', '[ADMIN-AUTH] No admin found with identifier: ' . $identifier);
        }

        return null;
    }

    /**
     * Create a new admin user
     */
    public function createAdmin(array $data): bool
    {
        if (isset($data['password'])) {
            $data['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
            unset($data['password']);
        }
        
        if (isset($data['name'])) {
            $data['full_name'] = $data['name'];
            unset($data['name']);
        }

        return $this->insert($data) !== false;
    }

    /**
     * Update admin password
     */
    public function updatePassword(int $adminId, string $newPassword): bool
    {
        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        return $this->update($adminId, ['password_hash' => $passwordHash]);
    }
}