<?php

namespace App\Models;

use CodeIgniter\Model;

class StudentActivityModel extends Model
{
    protected $table = 'student_activities';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'student_id',
        'activity_type',
        'activity_description',
        'activity_data',
        'ip_address',
        'user_agent',
        'created_at'
    ];
    
    protected $useTimestamps = false;
    protected $createdField = 'created_at';
    
    protected $validationRules = [
        'student_id' => 'required|integer',
        'activity_type' => 'required|string|max_length[50]',
        'activity_description' => 'required|string'
    ];

    /**
     * Log user activity
     */
    public function logActivity($studentId, $activityType, $description, $data = null)
    {
        $activityData = [
            'student_id' => $studentId,
            'activity_type' => $activityType,
            'activity_description' => $description,
            'activity_data' => $data ? json_encode($data) : null,
            'ip_address' => service('request')->getIPAddress(),
            'user_agent' => service('request')->getUserAgent()->getAgentString(),
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        return $this->insert($activityData);
    }
    
    /**
     * Get recent activities for a student
     */
    public function getRecentActivities($studentId, $limit = 20)
    {
        return $this->where('student_id', $studentId)
                   ->orderBy('created_at', 'DESC')
                   ->limit($limit)
                   ->findAll();
    }
    
    /**
     * Get activities by type
     */
    public function getActivitiesByType($studentId, $activityType, $limit = 10)
    {
        return $this->where('student_id', $studentId)
                   ->where('activity_type', $activityType)
                   ->orderBy('created_at', 'DESC')
                   ->limit($limit)
                   ->findAll();
    }
    
    /**
     * Get activity statistics
     */
    public function getActivityStats($studentId, $days = 30)
    {
        $startDate = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        
        return $this->select('activity_type, COUNT(*) as count')
                   ->where('student_id', $studentId)
                   ->where('created_at >=', $startDate)
                   ->groupBy('activity_type')
                   ->findAll();
    }
}