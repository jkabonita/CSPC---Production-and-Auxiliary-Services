<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class MessagesController extends BaseController
{
    protected $db;
    protected $session;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->session = \Config\Services::session();
        helper(['form', 'url']);
    }

    /**
     * Display student's messages with admin
     */
    public function index()
    {
        // Check if student is logged in
        if (!$this->session->get('student_logged_in')) {
            return redirect()->to(base_url('student/login'));
        }

        $studentId = $this->session->get('student_id');

        // Get all messages for this student
        $messages = $this->db->table('student_messages')
            ->where('student_id', $studentId)
            ->orderBy('created_at', 'ASC')
            ->get()
            ->getResultArray();

        // Mark messages from admin as read
        $this->db->table('student_messages')
            ->where('student_id', $studentId)
            ->where('sender_type', 'admin')
            ->where('is_read', 0)
            ->update(['is_read' => 1]);

        // Get unread count
        $unreadCount = $this->db->table('student_messages')
            ->where('student_id', $studentId)
            ->where('sender_type', 'admin')
            ->where('is_read', 0)
            ->countAllResults();

        $data = [
            'title' => 'Messages',
            'messages' => $messages,
            'unreadCount' => $unreadCount
        ];

        return view('student/messages/index', $data);
    }

    /**
     * Send message to admin (AJAX)
     */
    public function sendMessage()
    {
        // Check if student is logged in
        if (!$this->session->get('student_logged_in')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized'
            ])->setStatusCode(401);
        }

        $studentId = $this->session->get('student_id');
        $message = trim($this->request->getPost('message'));

        // Validate input
        if (empty($message)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Message cannot be empty'
            ]);
        }

        // Insert message
        $data = [
            'student_id' => $studentId,
            'sender_type' => 'student',
            'sender_id' => $studentId,
            'message' => $message,
            'is_read' => 0,
            'created_at' => date('Y-m-d H:i:s')
        ];

        $inserted = $this->db->table('student_messages')->insert($data);

        if ($inserted) {
            $messageId = $this->db->insertID();
            
            // Get the inserted message with timestamp
            $insertedMessage = $this->db->table('student_messages')
                ->where('id', $messageId)
                ->get()
                ->getRowArray();

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Message sent successfully',
                'data' => $insertedMessage
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to send message'
            ]);
        }
    }

    /**
     * Get new messages (AJAX polling)
     */
    public function getNewMessages($lastMessageId = 0)
    {
        // Check if student is logged in
        if (!$this->session->get('student_logged_in')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized'
            ])->setStatusCode(401);
        }

        $studentId = $this->session->get('student_id');

        $messages = $this->db->table('student_messages')
            ->where('student_id', $studentId)
            ->where('id >', $lastMessageId)
            ->orderBy('created_at', 'ASC')
            ->get()
            ->getResultArray();

        // Mark new messages from admin as read
        if (!empty($messages)) {
            $this->db->table('student_messages')
                ->where('student_id', $studentId)
                ->where('sender_type', 'admin')
                ->where('is_read', 0)
                ->where('id >', $lastMessageId)
                ->update(['is_read' => 1]);
        }

        // Check if admin is typing
        $typingFile = WRITEPATH . 'cache/typing_admin_' . $studentId;
        $isTyping = file_exists($typingFile) && (time() - filemtime($typingFile)) < 3;

        return $this->response->setJSON([
            'success' => true,
            'messages' => $messages,
            'is_typing' => $isTyping
        ]);
    }

    /**
     * Set typing status (AJAX)
     */
    public function setTypingStatus()
    {
        // Check if student is logged in
        if (!$this->session->get('student_logged_in')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized'
            ])->setStatusCode(401);
        }

        $studentId = $this->session->get('student_id');
        $typing = (bool) $this->request->getPost('typing');

        $typingFile = WRITEPATH . 'cache/typing_student_' . $studentId;
        
        // Ensure cache directory exists
        if (!is_dir(WRITEPATH . 'cache')) {
            mkdir(WRITEPATH . 'cache', 0755, true);
        }

        if ($typing) {
            // Create typing status file
            file_put_contents($typingFile, time());
        } else {
            // Remove typing status file
            if (file_exists($typingFile)) {
                unlink($typingFile);
            }
        }

        return $this->response->setJSON([
            'success' => true
        ]);
    }

    /**
     * Get unread message count (AJAX)
     */
    public function getUnreadCount()
    {
        // Check if student is logged in
        if (!$this->session->get('student_logged_in')) {
            return $this->response->setJSON([
                'success' => false,
                'count' => 0
            ]);
        }

        $studentId = $this->session->get('student_id');

        $count = $this->db->table('student_messages')
            ->where('student_id', $studentId)
            ->where('sender_type', 'admin')
            ->where('is_read', 0)
            ->countAllResults();

        return $this->response->setJSON([
            'success' => true,
            'count' => $count
        ]);
    }

    /**
     * Check if admin is online (AJAX)
     * Admin is considered online if they have an active session (logged in within last 5 minutes)
     */
    public function getAdminStatus()
    {
        // Check if student is logged in
        if (!$this->session->get('student_logged_in')) {
            return $this->response->setJSON([
                'success' => false,
                'online' => false
            ])->setStatusCode(401);
        }

        // Check for any admin online status file
        $cacheDir = WRITEPATH . 'cache';
        $isOnline = false;
        $lastActivity = null;

        // Ensure cache directory exists
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }

        // Check all admin activity files
        $files = glob($cacheDir . '/admin_online_*');
        foreach ($files as $file) {
            // Check if file was modified in last 5 minutes (300 seconds)
            if (file_exists($file) && (time() - filemtime($file)) < 300) {
                $isOnline = true;
                $lastActivity = filemtime($file);
                break;
            }
        }

        return $this->response->setJSON([
            'success' => true,
            'online' => $isOnline,
            'last_activity' => $lastActivity ? date('Y-m-d H:i:s', $lastActivity) : null
        ]);
    }
}
