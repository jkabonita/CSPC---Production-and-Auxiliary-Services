<?php

namespace App\Models;

use CodeIgniter\Model;

class StudentProfileModel extends Model
{
    protected $table = 'student_profiles';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'student_id',
        'name',
        'student_id_number',
        'student_id_card_image',
        'student_id_card_uploaded_at',
        'student_id_verification_method',
        'student_id_office_pending_at',
        'phone',
        'date_of_birth',
        'address',
        'bio',
        'program',
        'college',
        'profile_photo',
        'photo',
        'google_photo',
        'google_photo_synced',
        'total_spent'
    ];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    /**
     * Find profile by student ID
     */
    public function findByStudentId(int $studentId): ?array
    {
        return $this->where('student_id', $studentId)->first();
    }

    /**
     * Find by student ID number (CSPC ID)
     */
    public function findByStudentIdNumber(string $studentIdNumber): ?array
    {
        return $this->where('student_id_number', $studentIdNumber)->first();
    }

    /**
     * Create profile for student
     */
    public function createProfile(int $studentId, array $data): int
    {
        $profileData = [
            'student_id' => $studentId,
            'name' => $data['name'] ?? null,
            'student_id_number' => $data['student_id_number'] ?? null,
            'student_id_card_image' => $data['student_id_card_image'] ?? null,
            'student_id_card_uploaded_at' => $data['student_id_card_uploaded_at'] ?? null,
            'student_id_verification_method' => $data['student_id_verification_method'] ?? null,
            'student_id_office_pending_at' => $data['student_id_office_pending_at'] ?? null,
            'phone' => $data['phone'] ?? null,
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'address' => $data['address'] ?? null,
            'bio' => $data['bio'] ?? null,
            'program' => $data['program'] ?? null,
            'college' => $data['college'] ?? null,
            'profile_photo' => $data['profile_photo'] ?? null,
            'photo' => $data['photo'] ?? null,
            'google_photo' => $data['google_photo'] ?? null,
            'google_photo_synced' => $data['google_photo_synced'] ?? 0
        ];

        return $this->insert($profileData, true);
    }

    /**
     * Update profile information
     */
    public function updateProfile(int $studentId, array $data): bool
    {
        $profile = $this->findByStudentId($studentId);
        
        if (!$profile) {
            // Create profile if it doesn't exist
            $this->createProfile($studentId, $data);
            return true;
        }

        return $this->update($profile['id'], $data);
    }

    /**
     * Get complete student information (join with auth table)
     */
    public function getCompleteProfile(int $studentId): ?array
    {
        return $this->select('student_profiles.*, students_auth.email, students_auth.status, students_auth.last_login')
                    ->join('students_auth', 'students_auth.id = student_profiles.student_id')
                    ->where('student_profiles.student_id', $studentId)
                    ->first();
    }

    /**
     * Search students by name or student ID
     */
    public function searchStudents(string $searchTerm): array
    {
        return $this->select('student_profiles.*, students_auth.email, students_auth.status')
                    ->join('students_auth', 'students_auth.id = student_profiles.student_id')
                    ->groupStart()
                        ->like('student_profiles.name', $searchTerm)
                        ->orLike('student_profiles.student_id_number', $searchTerm)
                        ->orLike('students_auth.email', $searchTerm)
                    ->groupEnd()
                    ->findAll();
    }

    /**
     * Update photo information
     */
    public function updatePhotos(int $studentId, array $data): bool
    {
        $profile = $this->findByStudentId($studentId);
        
        if (!$profile) {
            return false;
        }

        $photoData = [];
        if (isset($data['profile_photo'])) $photoData['profile_photo'] = $data['profile_photo'];
        if (isset($data['photo'])) $photoData['photo'] = $data['photo'];
        if (isset($data['google_photo'])) $photoData['google_photo'] = $data['google_photo'];
        if (isset($data['google_photo_synced'])) $photoData['google_photo_synced'] = $data['google_photo_synced'];

        return $this->update($profile['id'], $photoData);
    }

    /**
     * Get photo URL for student (with fallback logic)
     */
    public function getPhotoUrl(int $studentId): ?string
    {
        $profile = $this->findByStudentId($studentId);
        
        if (!$profile) {
            return null;
        }

        // Priority: local photo > google photo > profile photo
        if (!empty($profile['photo'])) {
            return base_url('profile-photo/' . $profile['photo']);
        }
        
        if (!empty($profile['google_photo'])) {
            return $profile['google_photo'];
        }
        
        if (!empty($profile['profile_photo'])) {
            return base_url('profile-photo/' . $profile['profile_photo']);
        }

        return null;
    }

    /**
     * Sync with Google photo
     */
    public function syncGooglePhoto(int $studentId, string $googlePhotoUrl, string $localFilename = null): bool
    {
        $data = [
            'google_photo' => $googlePhotoUrl,
            'google_photo_synced' => 1
        ];

        if ($localFilename) {
            $data['photo'] = $localFilename;
        }

        return $this->updatePhotos($studentId, $data);
    }
}
