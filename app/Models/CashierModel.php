<?php

namespace App\Models;

use CodeIgniter\Model;

class CashierModel extends Model
{
    protected $table = 'cashiers';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'username', 'password_hash', 'full_name', 'email', 'phone', 
        'last_login', 'last_login_ip', 'login_count', 'created_by'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $deletedField = 'deleted_at';

    // Validation
    protected $validationRules = [
        'username' => 'required|min_length[3]|max_length[100]|is_unique[cashiers.username]',
        'password_hash' => 'required',
        'full_name' => 'required|min_length[2]|max_length[255]',
        'email' => 'required|valid_email|is_unique[cashiers.email]',
        'phone' => 'permit_empty|max_length[20]'
    ];

    protected $validationMessages = [
        'username' => [
            'is_unique' => 'This username is already taken.'
        ],
        'email' => [
            'is_unique' => 'This email is already registered.'
        ]
    ];

    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert = [];
    protected $afterInsert = [];
    protected $beforeUpdate = [];
    protected $afterUpdate = [];
    protected $beforeFind = [];
    protected $afterFind = [];
    protected $beforeDelete = [];
    protected $afterDelete = [];

    /**
     * Find cashier by username
     */
    public function findByUsername($username)
    {
        return $this->where('username', $username)->first();
    }

    /**
     * Find cashier by email
     */
    public function findByEmail($email)
    {
        return $this->where('email', $email)->first();
    }

    /**
     * Get active cashiers
     */
    public function getActiveCashiers()
    {
        return $this->findAll();
    }

    /**
     * Update last login information
     */
    public function updateLastLogin($cashierId, $ipAddress = null)
    {
        $data = [
            'last_login' => date('Y-m-d H:i:s'),
            'login_count' => $this->db->table($this->table)->select('login_count')->where('id', $cashierId)->get()->getRow()->login_count + 1
        ];

        if ($ipAddress) {
            $data['last_login_ip'] = $ipAddress;
        }

        return $this->update($cashierId, $data);
    }

    /**
     * Verify password
     */
    public function verifyPassword($cashier, $password)
    {
        if (!$cashier || !isset($cashier['password_hash'])) {
            return false;
        }

        return password_verify($password, $cashier['password_hash']);
    }

    /**
     * Hash password
     */
    public function hashPassword($password)
    {
        return password_hash($password, PASSWORD_BCRYPT);
    }
}