<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;

class MessagesController extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /**
     * Get unread messages count for the current student
     * Used by the header badge
     */
    public function unreadCount()
    {
        // Check if student is logged in
        if (!session()->get('student_logged_in')) {
            return $this->response->setJSON([
                'success' => false,
                'count' => 0
            ]);
        }

        $studentId = session()->get('student_id');

        try {
            $count = $this->db->table('student_messages')
                ->where('student_id', $studentId)
                ->where('sender_type', 'admin')
                ->where('is_read', 0)
                ->countAllResults();

            return $this->response->setJSON([
                'success' => true,
                'count' => (int)$count
            ]);
        } catch (\Exception $e) {
            log_message('error', '[MessagesAPI] Error getting unread count: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'count' => 0,
                'error' => 'Failed to get unread count'
            ]);
        }
    }
}
