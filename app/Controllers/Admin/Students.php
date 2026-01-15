<?php

namespace App\Controllers\Admin;

use App\Controllers\Admin\AdminBaseController;
use App\Models\StudentModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class Students extends AdminBaseController
{
    protected $studentModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        // Initialize parent controller
        parent::initController($request, $response, $logger);
        
        // Initialize model and helpers
        $this->studentModel = new StudentModel();
        helper('photo');
    }

    /**
     * Check if student ID number is already taken
     */
    public function checkStudentIdNumber()
    {
        // Initialize admin authentication
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['success' => false, 'error' => 'Authentication required'])->setStatusCode(401);
        }

        $studentIdNumber = $this->request->getGet('student_id_number');
        $currentStudentId = $this->request->getGet('current_student_id'); // ID of student being edited (to exclude from check)
        
        if (empty($studentIdNumber)) {
            return $this->response->setJSON([
                'success' => true,
                'available' => true
            ]);
        }

        try {
            $db = \Config\Database::connect();
            
            // Query to find if this student_id_number exists, including profile photo
            $builder = $db->table('student_profiles sp');
            $builder->select('sp.student_id, sp.name, sa.email, sp.profile_photo, sp.photo, sp.google_photo, sa.google_id');
            $builder->join('students_auth sa', 'sa.id = sp.student_id', 'left');
            $builder->where('sp.student_id_number', $studentIdNumber);
            
            // Exclude current student if editing
            if ($currentStudentId) {
                $builder->where('sp.student_id !=', $currentStudentId);
            }
            
            $existing = $builder->get()->getRowArray();
            
            if ($existing) {
                // Get proper photo URL using the helper
                $photoUrl = getStudentPhotoSafe($existing);
                
                return $this->response->setJSON([
                    'success' => true,
                    'available' => false,
                    'taken_by' => [
                        'name' => $existing['name'] ?? 'Unknown',
                        'email' => $existing['email'] ?? 'Unknown',
                        'photo' => $photoUrl
                    ]
                ]);
            }
            
            return $this->response->setJSON([
                'success' => true,
                'available' => true
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[ADMIN-STUDENTS] Exception checking student ID number: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to check student ID number'
            ])->setStatusCode(500);
        }
    }

    /**
     * Students management page
     */
    public function index()
    {
        // Initialize admin authentication
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $authResult; // This will be a redirect response
        }
        
        $data = [
            'title' => 'Student Management'
        ];

        return $this->renderAdmin('admin/students/index', $data);
    }

    /**
     * Get students/members data for DataTable - OPTIMIZED
     */
    public function getData()
    {
        // Initialize admin authentication
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['error' => 'Authentication required'])->setStatusCode(401);
        }
        
        try {
            // Handle both POST and GET requests
            $request = $this->request->getMethod() === 'POST' ? $this->request->getJSON(true) : $this->request->getGet();
            $request = $request ?: [];
            
            $page = $request['page'] ?? 1;
            $dateFrom = $request['date_from'] ?? '';
            $dateTo = $request['date_to'] ?? '';
            $search = $request['search'] ?? '';

            $db = \Config\Database::connect();
            
            // OPTIMIZED: Use subqueries for order statistics instead of expensive LEFT JOIN with GROUP BY
            $builder = $db->table('students_auth sa');
            $builder->select('
                sa.id,
                sp.student_id_number as student_id,
                sp.name,
                sa.email,
                sp.phone,
                sp.program as course,
                sp.college as year_level,
                sp.date_of_birth,
                sp.address,
                sp.profile_photo,
                sp.photo,
                sp.google_photo,
                sa.google_id,
                sa.created_at,
                sa.last_login,
                COALESCE(order_stats.completed_orders, 0) as completed_orders,
                COALESCE(order_stats.pending_orders, 0) as pending_orders,
                COALESCE(order_stats.total_orders, 0) as total_orders,
                COALESCE(order_stats.total_spent, 0) as total_spent,
                COALESCE(order_stats.avg_order_value, 0) as avg_order_value
            ');
            
            $builder->join('student_profiles sp', 'sp.student_id = sa.id', 'left');
            
            // OPTIMIZED: Subquery for order statistics - calculated once per student
            $builder->join(
                '(SELECT 
                    student_id,
                    COUNT(CASE WHEN status IN ("completed", "ready") THEN 1 END) as completed_orders,
                    COUNT(CASE WHEN status = "pending" THEN 1 END) as pending_orders,
                    COUNT(*) as total_orders,
                    SUM(CASE WHEN status = "completed" AND or_number IS NOT NULL AND payment_completed_at IS NOT NULL THEN total_amount ELSE 0 END) as total_spent,
                    AVG(CASE WHEN status IN ("completed", "ready") THEN total_amount END) as avg_order_value
                FROM orders
                GROUP BY student_id) as order_stats',
                'order_stats.student_id = sa.id',
                'left'
            );

            // Apply filters
            if (!empty($dateFrom)) {
                $builder->where('DATE(sa.created_at) >=', $dateFrom);
            }

            if (!empty($dateTo)) {
                $builder->where('DATE(sa.created_at) <=', $dateTo);
            }

            if (!empty($search)) {
                $builder->groupStart()
                    ->like('sp.name', $search)
                    ->orLike('sp.student_id_number', $search)
                    ->orLike('sa.email', $search)
                    ->orLike('sp.program', $search)
                    ->groupEnd();
            }

            // Get total count for pagination - OPTIMIZED: No complex aggregations
            $totalQuery = clone $builder;
            $total = $totalQuery->countAllResults(false);

            // Apply pagination
            $limit = 10;
            $offset = ($page - 1) * $limit;
            $builder->orderBy('sa.created_at', 'DESC');
            $builder->limit($limit, $offset);

            $students = $builder->get()->getResultArray();

            // Clean up data and add proper photo URLs to each student
            foreach ($students as &$student) {
                // Clean up "None" values from database - replace with empty strings
                foreach ($student as $key => &$value) {
                    if ($value === 'None' || $value === 'none' || $value === 'null' || $value === 'NULL') {
                        $value = '';
                    }
                }
                unset($value); // Clean up reference
                
                // Use fast avatar generation instead of caching Google photos (prevents timeout)
                // Photo caching should be done via background job, not during API calls
                $student['photo_url'] = getStudentPhotoSafe($student);
            }
            unset($student); // Clean up reference

            $pagination = [
                'current_page' => $page,
                'total_pages' => ceil($total / $limit),
                'total' => $total,
                'from' => $offset + 1,
                'to' => min($offset + $limit, $total)
            ];

            return $this->response->setJSON([
                'success' => true,
                'students' => $students,
                'members' => $students, // Alias for backward compatibility
                'pagination' => $pagination
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[ADMIN-STUDENTS] Exception in getData: ' . $e->getMessage() . ' | File: ' . $e->getFile() . ' | Line: ' . $e->getLine());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to load members: ' . $e->getMessage(),
                'students' => [],
                'members' => [],
                'pagination' => [
                    'current_page' => 1,
                    'total_pages' => 0,
                    'total' => 0,
                    'from' => 0,
                    'to' => 0
                ]
            ])->setStatusCode(500);
        }
    }

    /**
     * Get student statistics - OPTIMIZED
     */
    public function getStats()
    {
        // Enable CORS for this endpoint
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-TOKEN');
        
        // Initialize admin authentication
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        try {
            $db = \Config\Database::connect();

            // OPTIMIZED: Single query to get all stats at once
            $statsQuery = $db->query("
                SELECT 
                    (SELECT COUNT(*) FROM students_auth) as total_students,
                    (SELECT COUNT(*) FROM students_auth WHERE last_login >= DATE_SUB(NOW(), INTERVAL 30 DAY)) as active_students,
                    (SELECT COUNT(*) FROM students_auth WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) as new_students_month,
                    (SELECT COUNT(*) FROM orders) as total_orders
            ");
            
            $stats = $statsQuery->getRow();

            return $this->response->setJSON([
                'success' => true,
                'total_students' => $stats->total_students ?? 0,
                'active_students' => $stats->active_students ?? 0,
                'new_students_month' => $stats->new_students_month ?? 0,
                'total_orders' => $stats->total_orders ?? 0
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Student stats error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage(),
                'total_students' => 0,
                'active_students' => 0,
                'new_students_month' => 0,
                'total_orders' => 0
            ]);
        }
    }

    /**
     * View single student details
     */
    public function view($studentId)
    {
        // Initialize admin authentication
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        try {
            $db = \Config\Database::connect();

            // Get student details with order statistics - Updated for new structure
            $student = $db->query("
                SELECT 
                    sa.*,
                    sp.name,
                    sp.student_id_number,
                    sp.phone,
                    sp.date_of_birth,
                    sp.address,
                    sp.bio,
                    sp.program,
                    sp.college,
                    sp.profile_photo,
                    sp.photo,
                    sp.google_photo,
                    sp.google_photo_synced,
                    COUNT(DISTINCT o.id) as total_orders,
                    COUNT(DISTINCT CASE WHEN o.status = 'pending' THEN o.id END) as pending_orders,
                    COUNT(DISTINCT CASE WHEN o.status = 'completed' THEN o.id END) as completed_orders,
                    COALESCE(SUM(CASE WHEN o.status IN ('completed') AND o.or_number IS NOT NULL AND o.payment_completed_at IS NOT NULL THEN o.total_amount END), 0) as total_spent,
                    COALESCE(AVG(CASE WHEN o.status IN ('completed', 'ready') THEN o.total_amount END), 0) as avg_order_value,
                    MAX(o.created_at) as last_order_date
                FROM students_auth sa
                LEFT JOIN student_profiles sp ON sp.student_id = sa.id
                LEFT JOIN orders o ON sa.id = o.student_id
                WHERE sa.id = ?
                GROUP BY sa.id
            ", [$studentId])->getRowArray();

            if (!$student) {
                return $this->response->setJSON(['success' => false, 'message' => 'Student not found']);
            }

            // Clean up "None" values from database - replace with empty strings
            foreach ($student as $key => &$value) {
                if ($value === 'None' || $value === 'none' || $value === 'null' || $value === 'NULL') {
                    $value = '';
                }
            }
            unset($value); // Clean up reference

            // Add proper photo URL - use safe method to avoid external calls that could fail
            try {
                $student['photo_url'] = function_exists('getStudentPhotoSafe') 
                    ? getStudentPhotoSafe($student) 
                    : 'https://ui-avatars.com/api/?name=' . urlencode($student['name'] ?? 'Student') . '&background=random&size=150';
            } catch (\Exception $photoEx) {
                log_message('error', '[ADMIN-STUDENTS] Photo URL generation failed: ' . $photoEx->getMessage());
                $student['photo_url'] = 'https://ui-avatars.com/api/?name=' . urlencode($student['name'] ?? 'Student') . '&background=random&size=150';
            }

            // Get recent orders with product details
            $recentOrders = $db->query("
                SELECT 
                    o.id,
                    o.order_number,
                    o.total_amount,
                    o.status,
                    o.created_at,
                    GROUP_CONCAT(
                        CONCAT(p.name, ' (x', oi.quantity, ')')
                        ORDER BY oi.id
                        SEPARATOR ', '
                    ) as products
                FROM orders o
                LEFT JOIN order_items oi ON o.id = oi.order_id
                LEFT JOIN products p ON oi.product_id = p.id
                WHERE o.student_id = ?
                GROUP BY o.id
                ORDER BY o.created_at DESC
                LIMIT 5
            ", [$studentId])->getResultArray();

            $student['recent_orders'] = $recentOrders;

            // Get vehicle pass applications - using only columns that exist in the table
            $vehiclePassQuery = $db->query("
                SELECT 
                    id,
                    application_number,
                    sticker_number,
                    vehicle_make,
                    vehicle_model,
                    vehicle_year,
                    vehicle_color,
                    plate_number,
                    status,
                    qr_expires_at as valid_until,
                    created_at,
                    approved_at
                FROM vehicle_passes
                WHERE student_id = ?
                ORDER BY created_at DESC
                LIMIT 5
            ", [$studentId]);
            
            // Handle query failure gracefully
            $vehiclePasses = $vehiclePassQuery ? $vehiclePassQuery->getResultArray() : [];

            $student['vehicle_passes'] = $vehiclePasses;

            // Generate HTML for modal
            try {
                $html = view('admin/students/view_modal', ['student' => $student]);
            } catch (\Exception $viewEx) {
                log_message('error', '[ADMIN-STUDENTS] View rendering failed: ' . $viewEx->getMessage());
                // Return raw data if view fails
                return $this->response->setJSON([
                    'success' => true,
                    'html' => '<div class="alert alert-warning">View template error. Raw data: <pre>' . htmlspecialchars(json_encode($student, JSON_PRETTY_PRINT)) . '</pre></div>',
                    'debug' => 'View rendering failed: ' . $viewEx->getMessage()
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'html' => $html
            ]);

        } catch (\Exception $e) {
            log_message('error', '[ADMIN-STUDENTS] Exception in view method: ' . $e->getMessage() . ' | File: ' . $e->getFile() . ' | Line: ' . $e->getLine());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to load student details: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Update student status - METHOD REMOVED
     * Status functionality has been removed from the system
     */
    public function updateStatus()
    {
        return $this->response->setJSON([
            'success' => false,
            'message' => 'Status functionality has been removed'
        ]);
    }

    /**
     * Export students to CSV
     */
    public function export()
    {
        // Initialize admin authentication
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return redirect()->to('/admin/auth/login');
        }

        $status = $this->request->getGet('status') ?? '';
        $dateFrom = $this->request->getGet('date_from') ?? '';
        $dateTo = $this->request->getGet('date_to') ?? '';
        $search = $this->request->getGet('search') ?? '';

        $db = \Config\Database::connect();
        // Updated to use new normalized structure
        $builder = $db->table('students_auth sa');
        $builder->select('
            sp.student_id_number as student_id,
            sp.name,
            sa.email,
            sp.phone as phone,
            sp.program as course,
            sp.college as year_level,
            sa.created_at,
            sa.last_login,
            COUNT(DISTINCT CASE WHEN o.status IN ("completed", "ready") THEN o.id END) as completed_orders,
            COUNT(DISTINCT CASE WHEN o.status = "pending" THEN o.id END) as pending_orders,
            COUNT(DISTINCT o.id) as total_orders,
            COALESCE(SUM(CASE WHEN o.status IN ("completed") AND o.or_number IS NOT NULL AND o.payment_completed_at IS NOT NULL THEN o.total_amount END), 0) as total_spent
        ');
        $builder->join('student_profiles sp', 'sp.student_id = sa.id', 'left');
        $builder->join('orders o', 'sa.id = o.student_id', 'left');
        $builder->groupBy('sa.id');

        // Apply same filters as getData
        if (!empty($dateFrom)) $builder->where('DATE(sa.created_at) >=', $dateFrom);
        if (!empty($dateTo)) $builder->where('DATE(sa.created_at) <=', $dateTo);
        if (!empty($search)) {
            $builder->groupStart()
                ->like('sp.name', $search)
                ->orLike('sp.student_id_number', $search)
                ->orLike('sa.email', $search)
                ->groupEnd();
        }

        $students = $builder->orderBy('sa.created_at', 'DESC')->get()->getResultArray();

        // Clean up data before export
        foreach ($students as &$student) {
            // Clean up "None" values from database - replace with empty strings
            foreach ($student as $key => &$value) {
                if ($value === 'None' || $value === 'none' || $value === 'null' || $value === 'NULL') {
                    $value = '';
                }
            }
            unset($value); // Clean up reference
        }
        unset($student); // Clean up reference

        // Generate CSV
        $filename = 'students_export_' . date('Y-m-d_H-i-s') . '.csv';
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        // CSV headers
        fputcsv($output, [
            'Student ID',
            'Name',
            'Email',
            'Phone',
            'Course',
           
            'Total Orders',
            'Completed Orders',
            'Pending Orders',
            'Total Spent',
            'Last Login',
            'Registration Date'
        ]);
        
        // CSV data
        foreach ($students as $student) {
            fputcsv($output, [
                $student['student_id'] ?: '',
                $student['name'] ?: '',
                $student['email'] ?: '',
                $student['phone'] ?: '',
                $student['course'] ?: '',
                $student['year_level'] ?: '',
                $student['total_orders'],
                $student['completed_orders'],
                $student['pending_orders'],
                '₱' . number_format($student['total_spent'], 2),
                $student['last_login'] ? date('M j, Y g:i A', strtotime($student['last_login'])) : 'Never',
                date('M j, Y', strtotime($student['created_at']))
            ]);
        }
        
        fclose($output);
        exit;
    }

    /**
     * Get student data for editing
     */
    public function getStudentData($studentId)
    {
        // Initialize admin authentication
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['success' => false, 'error' => 'Authentication required'])->setStatusCode(401);
        }

        try {
            $db = \Config\Database::connect();
            
            // Query student data from both auth and profile tables
            $builder = $db->table('students_auth sa');
            $builder->select('
                sa.id,
                sa.email,
                sa.google_id,
                sp.name,
                sp.phone,
                sp.student_id_number,
                sp.date_of_birth,
                sp.college,
                sp.address,
                sp.bio
            ');
            $builder->join('student_profiles sp', 'sp.student_id = sa.id', 'left');
            $builder->where('sa.id', $studentId);
            
            $student = $builder->get()->getRowArray();
            
            if (!$student) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Student not found'
                ])->setStatusCode(404);
            }

            // Clean up "None" values
            foreach ($student as $key => &$value) {
                if ($value === 'None' || $value === 'none' || $value === 'null' || $value === 'NULL') {
                    $value = '';
                }
            }
            unset($value);

            return $this->response->setJSON([
                'success' => true,
                'student' => $student
            ]);

        } catch (\Exception $e) {
            log_message('error', '[ADMIN-STUDENTS] Exception getting student data: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to get student data: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Update student information
     */
    public function updateStudent($studentId)
    {
        // Debug logging
        log_message('debug', '[ADMIN-STUDENTS] updateStudent called for ID: ' . $studentId);
        log_message('debug', '[ADMIN-STUDENTS] Is AJAX: ' . ($this->request->isAJAX() ? 'YES' : 'NO'));
        log_message('debug', '[ADMIN-STUDENTS] X-Requested-With: ' . ($this->request->getHeaderLine('X-Requested-With') ?: 'NOT SET'));
        log_message('debug', '[ADMIN-STUDENTS] Content-Type: ' . ($this->request->getHeaderLine('Content-Type') ?: 'NOT SET'));
        
        // Initialize admin authentication
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'error' => 'Authentication required'])->setStatusCode(401);
            }
            return $authResult;
        }

        $validation = \Config\Services::validation();
        
        // Validation rules for student editing (email excluded as it's read-only)
        $validation->setRules([
            'name' => 'required|min_length[2]|max_length[255]',
            'phone' => 'permit_empty|max_length[20]',
            'student_id_number' => 'permit_empty|max_length[20]',
            'date_of_birth' => 'permit_empty|valid_date',
            'college' => 'permit_empty|max_length[100]',
            'address' => 'permit_empty|max_length[500]',
            'bio' => 'permit_empty|max_length[1000]'
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            if ($this->request->isAJAX()) {
                $response = [
                    'success' => false,
                    'error' => 'Validation failed',
                    'errors' => $validation->getErrors()
                ];
                header('Content-Type: application/json');
                http_response_code(400);
                echo json_encode($response);
                exit;
            }
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        try {
            $db = \Config\Database::connect();
            
            // Check if student exists
            $studentExists = $db->table('students_auth')->where('id', $studentId)->countAllResults() > 0;
            
            if (!$studentExists) {
                if ($this->request->isAJAX()) {
                    $response = [
                        'success' => false,
                        'error' => 'Student not found'
                    ];
                    header('Content-Type: application/json');
                    http_response_code(404);
                    echo json_encode($response);
                    exit;
                }
                return redirect()->back()->with('error', 'Student not found');
            }

            // Check for duplicate student_id_number
            $newStudentIdNumber = $this->request->getPost('student_id_number');
            if (!empty($newStudentIdNumber)) {
                $builder = $db->table('student_profiles sp');
                $builder->select('sp.student_id, sp.name, sa.email');
                $builder->join('students_auth sa', 'sa.id = sp.student_id', 'left');
                $builder->where('sp.student_id_number', $newStudentIdNumber);
                $builder->where('sp.student_id !=', $studentId);
                
                $duplicate = $builder->get()->getRowArray();
                
                if ($duplicate) {
                    $errorMessage = "Student ID number '{$newStudentIdNumber}' is already assigned to {$duplicate['name']} ({$duplicate['email']})";
                    
                    if ($this->request->isAJAX()) {
                        $response = [
                            'success' => false,
                            'error' => $errorMessage,
                            'field' => 'student_id_number',
                            'taken_by' => [
                                'name' => $duplicate['name'],
                                'email' => $duplicate['email']
                            ]
                        ];
                        header('Content-Type: application/json');
                        http_response_code(422);
                        echo json_encode($response);
                        exit;
                    }
                    return redirect()->back()->withInput()->with('error', $errorMessage);
                }
            }

            $db->transStart();

            // Note: Email is NOT updated as it's tied to authentication
            // Only update other auth table fields if needed in the future
            // For now, we skip auth table update entirely since email shouldn't change

            // Update profile table
            $profileData = [
                'name' => $this->request->getPost('name'),
                'phone' => $this->request->getPost('phone'),
                'student_id_number' => $this->request->getPost('student_id_number'),
                'date_of_birth' => $this->request->getPost('date_of_birth'),
                'college' => $this->request->getPost('college'),
                'address' => $this->request->getPost('address'),
                'bio' => $this->request->getPost('bio'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            // Check if profile exists, if not create it
            $existingProfile = $db->table('student_profiles')->where('student_id', $studentId)->get()->getRow();
            if ($existingProfile) {
                $db->table('student_profiles')->where('student_id', $studentId)->update($profileData);
            } else {
                $profileData['student_id'] = $studentId;
                $profileData['created_at'] = date('Y-m-d H:i:s');
                $db->table('student_profiles')->insert($profileData);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                if ($this->request->isAJAX()) {
                    $response = [
                        'success' => false,
                        'error' => 'Failed to update student information'
                    ];
                    header('Content-Type: application/json');
                    http_response_code(500);
                    echo json_encode($response);
                    exit;
                }
                return redirect()->back()->with('error', 'Failed to update student information');
            }

            log_message('info', '[ADMIN-STUDENTS] Admin ID ' . session()->get('admin_id') . ' updated student ID ' . $studentId);

            if ($this->request->isAJAX()) {
                log_message('debug', '[ADMIN-STUDENTS] Sending JSON success response');
                
                $response = [
                    'success' => true,
                    'message' => 'Student information updated successfully'
                ];
                
                // Send JSON response and exit immediately to prevent debug toolbar injection
                header('Content-Type: application/json');
                echo json_encode($response);
                
                log_message('debug', '[ADMIN-STUDENTS] JSON response sent, exiting...');
                exit;
            }
            
            return redirect()->to(base_url('admin/students'))->with('success', 'Student information updated successfully');

        } catch (\Exception $e) {
            log_message('error', '[ADMIN-STUDENTS] Exception updating student: ' . $e->getMessage());
            
            if ($this->request->isAJAX()) {
                $response = [
                    'success' => false,
                    'error' => 'Failed to update student information: ' . $e->getMessage()
                ];
                header('Content-Type: application/json');
                http_response_code(500);
                echo json_encode($response);
                exit;
            }
            
            return redirect()->back()->with('error', 'Failed to update student information');
        }
    }
}