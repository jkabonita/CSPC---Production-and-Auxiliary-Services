<?php

namespace App\Controllers;

class DebugPhotoController extends BaseController
{
    public function checkSession()
    {
        return $this->response->setJSON([
            'session_data' => [
                'student_id' => session()->get('student_id'),
                'student_name' => session()->get('student_name'),
                'student_email' => session()->get('student_email'),
                'student_photo' => session()->get('student_photo'),
                'student_photo_url' => session()->get('student_photo_url'),
                'student_google_photo' => session()->get('student_google_photo'),
            ],
            'photo_dir_exists' => is_dir(WRITEPATH . 'uploads/profile_photos/'),
            'photo_dir_contents' => is_dir(WRITEPATH . 'uploads/profile_photos/') 
                ? scandir(WRITEPATH . 'uploads/profile_photos/') 
                : 'Directory does not exist',
            'writepath' => WRITEPATH
        ]);
    }
    
    public function checkStudent()
    {
        $studentId = session()->get('student_id');
        if (!$studentId) {
            return $this->response->setJSON(['error' => 'Not logged in']);
        }
        
        $studentModel = new \App\Models\StudentModel();
        $student = $studentModel->find($studentId);
        
        return $this->response->setJSON([
            'student_data' => [
                'id' => $student['id'] ?? null,
                'name' => $student['name'] ?? null,
                'email' => $student['email'] ?? null,
                'photo' => $student['photo'] ?? null,
                'google_photo' => $student['google_photo'] ?? null,
                'google_id' => $student['google_id'] ?? null,
                'google_photo_synced' => $student['google_photo_synced'] ?? null,
            ]
        ]);
    }
}
