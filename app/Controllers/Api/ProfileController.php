<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\StudentProfileModel;
use App\Models\StudentAuthModel;

class ProfileController extends BaseController
{
    protected $studentProfileModel;
    protected $studentAuthModel;

    public function __construct()
    {
        $this->studentProfileModel = new StudentProfileModel();
        $this->studentAuthModel = new StudentAuthModel();
    }

    /**
     * Update student profile
     */
    public function update()
    {
        try {
            // Check if user is logged in
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Unauthorized access'
                ])->setStatusCode(401);
            }

            // Get JSON input
            $json = $this->request->getJSON(true);
            
            if (!$json) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Invalid request data'
                ]);
            }

            // Get student profile
            $profile = $this->studentProfileModel->findByStudentId($studentId);
            
            if (!$profile) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Profile not found'
                ]);
            }

            // Prepare update data
            $updateData = [];

            // Full name
            if (isset($json['full_name']) && !empty($json['full_name'])) {
                $updateData['name'] = trim($json['full_name']);
            }

            // Phone
            if (isset($json['phone'])) {
                $updateData['phone'] = !empty($json['phone']) ? trim($json['phone']) : null;
            }

            // Date of birth
            if (isset($json['date_of_birth']) && !empty($json['date_of_birth'])) {
                // Convert MM/DD/YYYY to YYYY-MM-DD for MySQL
                $dob = $json['date_of_birth'];
                if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $dob, $matches)) {
                    $updateData['date_of_birth'] = $matches[3] . '-' . $matches[1] . '-' . $matches[2];
                }
            }

            // Student ID number (only for CSPC students)
            if (isset($json['student_id_number'])) {
                $updateData['student_id_number'] = !empty($json['student_id_number']) ? trim($json['student_id_number']) : null;
            }

            // College (from department dropdown - we'll map it)
            if (isset($json['department']) && !empty($json['department'])) {
                $updateData['college'] = trim($json['department']);
            }

            // Program (if provided)
            if (isset($json['program'])) {
                $updateData['program'] = !empty($json['program']) ? trim($json['program']) : null;
            }

            // Address
            if (isset($json['address'])) {
                $updateData['address'] = !empty($json['address']) ? trim($json['address']) : null;
            }

            // Bio
            if (isset($json['bio'])) {
                $updateData['bio'] = !empty($json['bio']) ? trim($json['bio']) : null;
            }

            // Update the profile
            if (!empty($updateData)) {
                $updated = $this->studentProfileModel->updateProfile($studentId, $updateData);
                
                if ($updated) {
                    // Get the updated profile
                    $updatedProfile = $this->studentProfileModel->findByStudentId($studentId);
                    
                    return $this->response->setJSON([
                        'success' => true,
                        'message' => 'Profile updated successfully',
                        'profile' => [
                            'name' => $updatedProfile['name'],
                            'phone' => $updatedProfile['phone'],
                            'date_of_birth' => $updatedProfile['date_of_birth'],
                            'student_id_number' => $updatedProfile['student_id_number'],
                            'college' => $updatedProfile['college'],
                            'program' => $updatedProfile['program'],
                            'address' => $updatedProfile['address'],
                            'bio' => $updatedProfile['bio']
                        ]
                    ]);
                } else {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'No changes were made or update failed'
                    ]);
                }
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'No valid data to update'
                ]);
            }

        } catch (\Exception $e) {
            log_message('error', 'Profile update error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred while updating profile: ' . $e->getMessage()
            ]);
        }
    }
}
