<?php

namespace App\Controllers\Admin;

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
        helper(['form', 'url', 'photo']);
    }

    /**
     * Display all student conversations
     */
    public function index()
    {
        // Check if admin is logged in
        if (!$this->session->get('admin_logged_in')) {
            return redirect()->to(base_url('admin/login'));
        }

        // Get all students who have sent messages or have been messaged
        $query = "
            SELECT DISTINCT
                sa.id as student_id,
                sa.email,
                sp.name,
                sp.profile_photo,
                sp.google_photo,
                sp.photo,
                (SELECT COUNT(*) FROM student_messages 
                 WHERE student_id = sa.id 
                 AND sender_type = 'student' 
                 AND is_read = 0) as unread_count,
                (SELECT message FROM student_messages 
                 WHERE student_id = sa.id 
                 ORDER BY created_at DESC LIMIT 1) as last_message,
                (SELECT created_at FROM student_messages 
                 WHERE student_id = sa.id 
                 ORDER BY created_at DESC LIMIT 1) as last_message_time
            FROM students_auth sa
            LEFT JOIN student_profiles sp ON sa.id = sp.student_id
            WHERE EXISTS (
                SELECT 1 FROM student_messages 
                WHERE student_id = sa.id
            )
            ORDER BY last_message_time DESC
        ";

        $conversations = $this->db->query($query)->getResultArray();

        // Get total unread messages count
        $totalUnread = $this->db->table('student_messages')
            ->where('sender_type', 'student')
            ->where('is_read', 0)
            ->countAllResults();

        $data = [
            'title' => 'Student Messages',
            'conversations' => $conversations,
            'totalUnread' => $totalUnread
        ];

        return view('admin/messages/index', $data);
    }

    /**
     * Get conversations data for real-time updates (AJAX)
     */
    public function conversationsData()
    {
        // Check if admin is logged in
        if (!$this->session->get('admin_logged_in')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized'
            ]);
        }

        // Get all students who have sent messages or have been messaged
        $query = "
            SELECT DISTINCT
                sa.id as student_id,
                sa.email,
                sp.name,
                sp.profile_photo,
                sp.google_photo,
                sp.photo,
                (SELECT COUNT(*) FROM student_messages 
                 WHERE student_id = sa.id 
                 AND sender_type = 'student' 
                 AND is_read = 0) as unread_count,
                (SELECT message FROM student_messages 
                 WHERE student_id = sa.id 
                 ORDER BY created_at DESC LIMIT 1) as last_message,
                (SELECT created_at FROM student_messages 
                 WHERE student_id = sa.id 
                 ORDER BY created_at DESC LIMIT 1) as last_message_time
            FROM students_auth sa
            LEFT JOIN student_profiles sp ON sa.id = sp.student_id
            WHERE EXISTS (
                SELECT 1 FROM student_messages 
                WHERE student_id = sa.id
            )
            ORDER BY last_message_time DESC
        ";

        $conversations = $this->db->query($query)->getResultArray();

        // Get total unread messages count
        $totalUnread = $this->db->table('student_messages')
            ->where('sender_type', 'student')
            ->where('is_read', 0)
            ->countAllResults();

        return $this->response->setJSON([
            'success' => true,
            'data' => $conversations,
            'total_unread' => $totalUnread
        ]);
    }

    /**
     * View conversation with a specific student
     */
    public function conversation($studentId)
    {
        // Check if admin is logged in
        if (!$this->session->get('admin_logged_in')) {
            return redirect()->to(base_url('admin/login'));
        }

        // Get student info with photo fields
        $student = $this->db->table('students_auth sa')
            ->select('sa.id, sa.email, sp.name, sp.photo, sp.google_photo, sp.google_photo_synced')
            ->join('student_profiles sp', 'sa.id = sp.student_id', 'left')
            ->where('sa.id', $studentId)
            ->get()
            ->getRowArray();

        if (!$student) {
            return redirect()->to(base_url('admin/messages'))->with('error', 'Student not found');
        }

        // Get all messages for this student
        $messages = $this->db->table('student_messages')
            ->where('student_id', $studentId)
            ->orderBy('created_at', 'ASC')
            ->get()
            ->getResultArray();

        // Mark messages from student as read
        $this->db->table('student_messages')
            ->where('student_id', $studentId)
            ->where('sender_type', 'student')
            ->where('is_read', 0)
            ->update(['is_read' => 1]);

        $data = [
            'title' => 'Chat with ' . $student['name'],
            'student' => $student,
            'messages' => $messages,
            'adminId' => $this->session->get('admin_id')
        ];

        return view('admin/messages/conversation', $data);
    }

    /**
     * Send message to student (AJAX)
     */
    public function sendMessage()
    {
        // Check if admin is logged in
        if (!$this->session->get('admin_logged_in')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized'
            ])->setStatusCode(401);
        }

        $studentId = $this->request->getPost('student_id');
        $message = trim($this->request->getPost('message'));

        // Validate input
        if (empty($studentId) || empty($message)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Student ID and message are required'
            ]);
        }

        // Verify student exists
        $studentExists = $this->db->table('students_auth')
            ->where('id', $studentId)
            ->countAllResults() > 0;

        if (!$studentExists) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Student not found'
            ]);
        }

        // Insert message
        $data = [
            'student_id' => $studentId,
            'sender_type' => 'admin',
            'sender_id' => $this->session->get('admin_id'),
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
     * Get new messages for a conversation (AJAX polling)
     */
    public function getNewMessages($studentId, $lastMessageId = 0)
    {
        // Check if admin is logged in
        if (!$this->session->get('admin_logged_in')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized'
            ])->setStatusCode(401);
        }

        $messages = $this->db->table('student_messages')
            ->where('student_id', $studentId)
            ->where('id >', $lastMessageId)
            ->orderBy('created_at', 'ASC')
            ->get()
            ->getResultArray();

        // Mark new messages from student as read
        if (!empty($messages)) {
            $this->db->table('student_messages')
                ->where('student_id', $studentId)
                ->where('sender_type', 'student')
                ->where('is_read', 0)
                ->where('id >', $lastMessageId)
                ->update(['is_read' => 1]);
        }

        // Check if student is typing
        $typingFile = WRITEPATH . 'cache/typing_student_' . $studentId;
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
        // Check if admin is logged in
        if (!$this->session->get('admin_logged_in')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized'
            ])->setStatusCode(401);
        }

        $studentId = $this->request->getPost('student_id');
        $typing = (bool) $this->request->getPost('typing');

        if (empty($studentId)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Student ID required'
            ]);
        }

        $typingFile = WRITEPATH . 'cache/typing_admin_' . $studentId;
        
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
        // Check if admin is logged in
        if (!$this->session->get('admin_logged_in')) {
            return $this->response->setJSON([
                'success' => false,
                'count' => 0
            ]);
        }

        $count = $this->db->table('student_messages')
            ->where('sender_type', 'student')
            ->where('is_read', 0)
            ->countAllResults();

        return $this->response->setJSON([
            'success' => true,
            'count' => $count
        ]);
    }

    /**
     * Get comprehensive student information (AJAX)
     */
    public function getStudentInfo($studentId)
    {
        // Check if admin is logged in
        if (!$this->session->get('admin_logged_in')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized'
            ]);
        }

        // Get student basic info
        $student = $this->db->table('students_auth sa')
            ->select('sa.*, sp.*, sa.id as student_id')
            ->join('student_profiles sp', 'sa.id = sp.student_id', 'left')
            ->where('sa.id', $studentId)
            ->get()
            ->getRowArray();

        if (!$student) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Student not found'
            ]);
        }

        // Get orders statistics
        $ordersStats = $this->db->table('orders')
            ->select('
                COUNT(*) as total_orders,
                SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed_orders,
                SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending_orders,
                SUM(CASE WHEN status = "cancelled" THEN 1 ELSE 0 END) as cancelled_orders,
                SUM(CASE WHEN status = "completed" AND or_number IS NOT NULL AND payment_completed_at IS NOT NULL THEN total_amount ELSE 0 END) as total_spent
            ')
            ->where('student_id', $studentId)
            ->get()
            ->getRowArray();

        // Get recent orders
        $recentOrders = $this->db->table('orders o')
            ->select('o.order_number, o.status, o.total_amount, o.created_at, o.updated_at, o.id as order_id')
            ->where('o.student_id', $studentId)
            ->orderBy('o.created_at', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();
        
        // Get order items for each order
        foreach ($recentOrders as &$order) {
            $order['items'] = $this->db->table('order_items oi')
                ->select('p.name as product_name, oi.quantity, oi.price')
                ->join('products p', 'p.id = oi.product_id')
                ->where('oi.order_id', $order['order_id'])
                ->get()
                ->getResultArray();
        }

        // Get vehicle passes statistics
        $vehiclePassStats = $this->db->table('vehicle_passes')
            ->select('
                COUNT(*) as total_applications,
                SUM(CASE WHEN status = "approved" THEN 1 ELSE 0 END) as approved_passes,
                SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending_passes,
                SUM(CASE WHEN status = "rejected" THEN 1 ELSE 0 END) as rejected_passes,
                SUM(CASE WHEN status = "active" THEN 1 ELSE 0 END) as active_passes,
                SUM(CASE WHEN status = "expired" THEN 1 ELSE 0 END) as expired_passes
            ')
            ->where('student_id', $studentId)
            ->get()
            ->getRowArray();

        // Get recent vehicle passes
        $recentVehiclePasses = $this->db->table('vehicle_passes')
            ->select('application_number, status, vehicle_make, vehicle_model, plate_number, sticker_number, created_at')
            ->where('student_id', $studentId)
            ->orderBy('created_at', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        // Get message statistics
        $messageStats = $this->db->table('student_messages')
            ->select('
                COUNT(*) as total_messages,
                SUM(CASE WHEN sender_type = "student" THEN 1 ELSE 0 END) as sent_messages,
                SUM(CASE WHEN sender_type = "admin" THEN 1 ELSE 0 END) as received_messages
            ')
            ->where('student_id', $studentId)
            ->get()
            ->getRowArray();

        return $this->response->setJSON([
            'success' => true,
            'student' => $student,
            'orders' => [
                'stats' => $ordersStats,
                'recent' => $recentOrders
            ],
            'vehicle_passes' => [
                'stats' => $vehiclePassStats,
                'recent' => $recentVehiclePasses
            ],
            'messages' => $messageStats
        ]);
    }
}
