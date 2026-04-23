<?php

namespace App\Models;

use CodeIgniter\Model;

class GSUModel extends Model
{
    protected $table = 'admins';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'username', 
        'password_hash', 
        'full_name', 
        'email', 
        'access_level',
        'last_login', 
        'login_count'
    ];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    // Validation rules specific to GSU users
    protected $validationRules = [
        'username' => 'required|min_length[3]|max_length[100]',
        'password_hash' => 'required',
        'full_name' => 'required|min_length[2]|max_length[255]',
        'email' => 'required|valid_email'
    ];

    protected $validationMessages = [
        'username' => [
            'required' => 'Username is required',
            'min_length' => 'Username must be at least 3 characters long',
            'max_length' => 'Username cannot exceed 100 characters'
        ],
        'email' => [
            'required' => 'Email is required',
            'valid_email' => 'Please enter a valid email address'
        ],
        'full_name' => [
            'required' => 'Full name is required',
            'min_length' => 'Full name must be at least 2 characters long'
        ]
    ];

    /**
     * Get all GSU users (admins with GSU identifiers)
     * Identified by: username starting with 'gsu' OR full_name containing '(GSU)'
     */
    public function getGSUUsers()
    {
        return $this->groupStart()
                    ->like('username', 'gsu', 'after')
                    ->orLike('full_name', '(GSU)')
                    ->groupEnd()
                    ->findAll();
    }

    /**
     * Create a new GSU user
     */
    public function createGSUUser(array $data): bool
    {
        // Hash password if provided
        if (isset($data['password'])) {
            $data['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
            unset($data['password']);
        }
        
        // Status field removed from database schema

        // Validate unique constraints manually since we're using admins table
        if ($this->isUsernameExists($data['username'])) {
            $this->errors = ['username' => 'This username already exists'];
            return false;
        }

        if ($this->isEmailExists($data['email'])) {
            $this->errors = ['email' => 'This email address is already registered'];
            return false;
        }

        return $this->insert($data) !== false;
    }

    /**
     * Update GSU user password
     */
    public function updatePassword(int $userId, string $newPassword): bool
    {
        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        return $this->update($userId, ['password_hash' => $passwordHash]);
    }

    /**
     * Check if username exists
     */
    public function isUsernameExists(string $username, int $excludeId = null): bool
    {
        $builder = $this->where('username', $username);
        if ($excludeId) {
            $builder->where('id !=', $excludeId);
        }
        return $builder->countAllResults() > 0;
    }

    /**
     * Check if email exists
     */
    public function isEmailExists(string $email, int $excludeId = null): bool
    {
        $builder = $this->where('email', $email);
        if ($excludeId) {
            $builder->where('id !=', $excludeId);
        }
        return $builder->countAllResults() > 0;
    }

    /**
     * Validate GSU login credentials
     */
    public function validateLogin(string $identifier, string $password): ?array
    {
        $user = $this->where('email', $identifier)
                     ->orWhere('username', $identifier)
                     ->first();

        if ($user && password_verify($password, $user['password_hash'])) {
            // Update last login
            $this->update($user['id'], [
                'last_login' => date('Y-m-d H:i:s'),
                'login_count' => ($user['login_count'] ?? 0) + 1
            ]);
            return $user;
        }

        return null;
    }

    /**
     * Get active GSU users (now returns all GSU users since status column removed)
     */
    public function getActiveGSUUsers()
    {
        return $this->getGSUUsers();
    }

    /**
     * Soft delete GSU user (status column removed - method disabled)
     */
    public function softDelete(int $userId): bool
    {
        log_message('warning', 'GSUModel::softDelete() called but status column no longer exists');
        return false;
    }

    /**
     * Restore GSU user (status column removed - method disabled)
     */
    public function restore(int $userId): bool
    {
        log_message('warning', 'GSUModel::restore() called but status column no longer exists');
        return false;
    }
}