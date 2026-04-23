<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;
use App\Services\ActivityLogger;

class TestActivityController extends BaseController
{
    protected $activityLogger;
    
    public function __construct()
    {
        $this->activityLogger = new ActivityLogger();
    }
    
    /**
     * Create sample activities for testing
     */
    public function createSampleActivities()
    {
        $studentId = session()->get('student_id');
        
        if (!$studentId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Not authenticated'
            ]);
        }
        
        try {
            // Sample activities
            $this->activityLogger->logLogin($studentId, 'google');
            
            $this->activityLogger->logSearch($studentId, 'laptop bags', 15);
            
            $this->activityLogger->logAddToCart($studentId, 1, 'MacBook Pro Laptop Bag', 1, 1299.99);
            
            $this->activityLogger->logProfileUpdate($studentId, ['name', 'phone']);
            
            $this->activityLogger->logPhotoUpload($studentId);
            
            $this->activityLogger->logUpdateCart($studentId, 1, 'MacBook Pro Laptop Bag', 1, 2);
            
            $this->activityLogger->logOrderPlaced($studentId, 'ORD-' . time(), 2599.98, 2);
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Sample activities created successfully'
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Test activity creation error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to create test activities: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Clear all activities for the current student
     */
    public function clearActivities()
    {
        $studentId = session()->get('student_id');
        
        if (!$studentId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Not authenticated'
            ]);
        }
        
        try {
            $activityModel = new \App\Models\StudentActivityModel();
            $db = \Config\Database::connect();
            
            $db->table('student_activities')
               ->where('student_id', $studentId)
               ->delete();
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'All activities cleared'
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Clear activities error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to clear activities: ' . $e->getMessage()
            ]);
        }
    }
}