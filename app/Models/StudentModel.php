<?php

namespace App\Models;

use CodeIgniter\Model;

class StudentModel extends Model
{
    protected $studentAuth;
    protected $studentProfile;
    
    public function __construct()
    {
        parent::__construct();
        $this->studentAuth = new StudentAuthModel();
        $this->studentProfile = new StudentProfileModel();
    }

    /**
     * Find complete student data by ID
     */
    public function find($id = null, $single = true)
    {
        if ($id === null) {
            return null;
        }

        // Get auth data
        $auth = $this->studentAuth->find($id);
        if (!$auth) {
            return null;
        }

        // Get profile data
        $profile = $this->studentProfile->findByStudentId($id);

        // Merge all data for backward compatibility with safe defaults
        $student = array_merge($auth, $profile ?? []);
        
        // Ensure essential fields exist with safe defaults
        if (!isset($student['name'])) {
            $student['name'] = '';
        }
        if (!isset($student['photo'])) {
            $student['photo'] = null;
        }
        
        // Remove duplicate 'id' from profile if exists
        if (isset($student['id']) && isset($profile['id'])) {
            unset($student['id']); // Keep auth id as main id
            $student['id'] = $auth['id'];
            $student['profile_id'] = $profile['id'];
        }
        
        return $student;
    }

    /**
     * Find student by Google ID (for authentication)
     */
    public function findByGoogleId(string $googleId): ?array
    {
        $auth = $this->studentAuth->findByGoogleId($googleId);
        if (!$auth) {
            return null;
        }

        return $this->find($auth['id']);
    }

    /**
     * Find student by email
     */
    public function findByEmail(string $email): ?array
    {
        $auth = $this->studentAuth->findByEmail($email);
        if (!$auth) {
            return null;
        }

        return $this->find($auth['id']);
    }

    /**
     * Create new student with normalized data
     */
    public function insert($data = null, bool $returnID = false)
    {
        if ($data === null) {
            return false;
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            // Create auth record first
            $authId = $this->studentAuth->createStudent($data);
            
            // Create profile record if name is provided
            if (isset($data['name'])) {
                $this->studentProfile->createProfile($authId, $data);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return false;
            }

            return $returnID ? $authId : true;
        } catch (\Exception $e) {
            $db->transRollback();
            log_message('error', 'Student creation failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update student data across normalized tables
     */
    public function update($id = null, $data = null): bool
    {
        if ($id === null || $data === null) {
            return false;
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            // Define which fields belong to which table
            $authFields = [
                'google_id', 'email', 'password', 'auth_provider', 'email_verified', 
                'security_level', 'last_login', 'last_login_ip'
            ];
            
            $profileFields = [
                'name', 'student_id_number', 'phone', 'date_of_birth', 'address', 'bio', 
                'program', 'college', 'department', 'profile_photo', 'photo', 'google_photo', 
                'google_photo_synced'
            ];
            
            // Separate data by table
            $authData = array_intersect_key($data, array_flip($authFields));
            $profileData = array_intersect_key($data, array_flip($profileFields));

            // Update auth data
            if (!empty($authData)) {
                $this->studentAuth->update($id, $authData);
            }

            // Update profile data
            if (!empty($profileData)) {
                $this->studentProfile->updateProfile($id, $profileData);
            }

            $db->transComplete();
            return $db->transStatus() !== false;
        } catch (\Exception $e) {
            $db->transRollback();
            log_message('error', 'Student update failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Find student by field (for backward compatibility)
     */
    public function where($field, $value = null)
    {
        // Return a chainable query builder-like object
        return new class($this->studentAuth, $this->studentProfile, $field, $value) {
            private $studentAuth;
            private $studentProfile;
            private $field;
            private $value;
            
            public function __construct($studentAuth, $studentProfile, $field, $value) {
                $this->studentAuth = $studentAuth;
                $this->studentProfile = $studentProfile;
                $this->field = $field;
                $this->value = $value;
            }
            
            public function first() {
                if ($this->field === 'google_id' || $this->field === 'email') {
                    $auth = $this->studentAuth->where($this->field, $this->value)->first();
                    if (!$auth) return null;
                    
                    $profile = $this->studentProfile->findByStudentId($auth['id']);
                    return array_merge($auth, $profile ?? []);
                }
                
                if ($this->field === 'student_id_number') {
                    $profile = $this->studentProfile->where($this->field, $this->value)->first();
                    if (!$profile) return null;
                    
                    $auth = $this->studentAuth->find($profile['student_id']);
                    return array_merge($auth ?? [], $profile);
                }
                
                // Default to auth table
                $auth = $this->studentAuth->where($this->field, $this->value)->first();
                if (!$auth) return null;
                
                $profile = $this->studentProfile->findByStudentId($auth['id']);
                return array_merge($auth, $profile ?? []);
            }
        };
    }

    /**
     * Get all students with pagination (for admin)
     */
    public function findAll(?int $limit = null, int $offset = 0): array
    {
        $authStudents = $this->studentAuth->findAll($limit, $offset);
        $results = [];

        foreach ($authStudents as $auth) {
            $results[] = $this->find($auth['id']);
        }

        return $results;
    }

    /**
     * Count all students
     */
    public function countAllResults(bool $reset = true, bool $test = false): int
    {
        return $this->studentAuth->countAllResults($reset, $test);
    }

    /**
     * Search students (for admin)
     */
    public function searchStudents(string $searchTerm): array
    {
        return $this->studentProfile->searchStudents($searchTerm);
    }

    /**
     * Check if email is CSPC domain
     */
    public function isCspcEmail(string $email): bool
    {
        return $this->studentAuth->isCspcEmail($email);
    }

    /**
     * Get error messages (for compatibility)
     */
    public function errors(bool $forceDB = false)
    {
        // Return combined errors from both models
        return array_merge(
            $this->studentAuth->errors($forceDB) ?? [],
            $this->studentProfile->errors($forceDB) ?? []
        );
    }
}