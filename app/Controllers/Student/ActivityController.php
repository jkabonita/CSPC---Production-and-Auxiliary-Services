<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;
use App\Services\ActivityLogger;

class ActivityController extends BaseController
{
    protected $activityLogger;
    
    public function __construct()
    {
        $this->activityLogger = new ActivityLogger();
    }
    
    /**
     * Test endpoint to verify routing is working
     */
    public function test()
    {
        return $this->response->setJSON([
            'success' => true,
            'message' => 'Activity controller is working',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * Get recent activities for the current student
     */
    public function getActivities()
    {
        // Get current student from session
        $studentId = session()->get('student_id');
        
        if (!$studentId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Not authenticated'
            ]);
        }
        
        // Get limit from request (default 20)
        $limit = $this->request->getGet('limit') ?? 20;
        $limit = min((int)$limit, 50); // Max 50 activities
        
        try {
            $activities = $this->activityLogger->getFormattedActivities($studentId, $limit);
            
            return $this->response->setJSON([
                'success' => true,
                'activities' => $activities,
                'count' => count($activities)
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Activity fetch error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to fetch activities'
            ]);
        }
    }
    
    /**
     * Get activity statistics for the current student
     */
    public function getStats()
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
            $stats = $activityModel->getActivityStats($studentId);
            
            return $this->response->setJSON([
                'success' => true,
                'stats' => $stats
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Activity stats error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to fetch statistics'
            ]);
        }
    }
}