<?php

namespace App\Models;

use CodeIgniter\Model;

class StudentAuthModel extends Model
{
    protected $table = 'students_auth';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'google_id',
        'email',
        'password',
        'auth_provider',
        'email_verified',
        'security_level',
        'last_login',
        'last_login_ip'
    ];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    /**
     * Find student by Google ID
     */
    public function findByGoogleId(string $googleId): ?array
    {
        return $this->where('google_id', $googleId)->first();
    }

    /**
     * Find student by email
     */
    public function findByEmail(string $email): ?array
    {
        return $this->where('email', $email)->first();
    }

    /**
     * Create new student authentication record
     */
    public function createStudent(array $data): int
    {
        $authData = [
            'google_id' => $data['google_id'] ?? null,
            'email' => $data['email'],
            'password' => $data['password'] ?? null,
            'auth_provider' => $data['auth_provider'] ?? 'google.com',
            'email_verified' => $data['email_verified'] ?? 0,
            'security_level' => $data['security_level'] ?? 1,
            'last_login' => $data['last_login'] ?? date('Y-m-d H:i:s'),
            'last_login_ip' => $data['last_login_ip'] ?? null
        ];

        return $this->insert($authData, true);
    }

    /**
     * Update last login information
     */
    public function updateLastLogin(int $studentId, string $ipAddress = null): bool
    {
        return $this->update($studentId, [
            'last_login' => date('Y-m-d H:i:s'),
            'last_login_ip' => $ipAddress
        ]);
    }

    /**
     * Check if email is from CSPC domain
     */
    public function isCspcEmail(string $email): bool
    {
        $email = strtolower(trim($email));
        return str_ends_with($email, '@cspc.edu.ph') || str_ends_with($email, '@my.cspc.edu.ph');
    }
}