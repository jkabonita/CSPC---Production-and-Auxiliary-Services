<?php

// FIXED VERSION - Created 2025-10-07 02:03 to bypass opcache issue

namespace App\Models;

use CodeIgniter\Model;

class NotificationModelFixed extends Model
{
    protected $table = 'notifications';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'student_id',
        'admin_id',
        'related_id',
        'type',
        'title',
        'message',
        'data',
        'action_url',
        'action_text',
        'is_read',
        'read_at'  // created_at is auto-handled by useTimestamps
    ];
    
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = null; // No auto-update for notifications
    
    protected $validationRules = [
        'student_id' => 'permit_empty|integer',
        'admin_id' => 'permit_empty|integer',
        'related_id' => 'permit_empty|integer',
        'type' => 'required|in_list[vehicle_pass_update,stock_alert,order_update,system,promotion,pre_order]',
        'title' => 'required|max_length[255]',
        'message' => 'required|max_length[1000]',
        'data' => 'permit_empty',
        'action_url' => 'permit_empty|max_length[255]',
        'action_text' => 'permit_empty|max_length[100]',
        'is_read' => 'permit_empty|in_list[0,1]'
    ];
    
    protected $validationMessages = [
        'student_id' => [
            'integer' => 'Student ID must be a valid integer'
        ],
        'admin_id' => [
            'integer' => 'Admin ID must be a valid integer'
        ],
        'type' => [
            'required' => 'Notification type is required',
            'in_list' => 'Invalid notification type'
        ],
        'title' => [
            'required' => 'Notification title is required',
            'max_length' => 'Title cannot exceed 255 characters'
        ],
        'message' => [
            'required' => 'Notification message is required',
            'max_length' => 'Message cannot exceed 1000 characters'
        ]
    ];
    
    protected $skipValidation = false;
}
