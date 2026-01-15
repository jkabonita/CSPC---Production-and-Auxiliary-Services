<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\GSUModel;
use App\Models\CashierModel;
use App\Models\AdminModel;

class UserManagementController extends BaseController
{
    protected $gsuModel;
    protected $cashierModel;
    protected $adminModel;
    protected $session;

    public function __construct()
    {
        $this->gsuModel = new GSUModel();
        $this->cashierModel = new CashierModel();
        $this->adminModel = new AdminModel();
        $this->session = session();
    }

    /**
     * Update Cashier via AJAX modal
     */
    public function updateCashierModal()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Unauthorized access'
                ])->setStatusCode(401);
            }
            return $authCheck;
        }

        if (!$this->request->isAJAX()) {
            return redirect()->to(base_url('admin/users'));
        }

        $userId = $this->request->getPost('user_id');
        if (!$userId) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'User ID is required'
            ])->setStatusCode(400);
        }

        $user = $this->cashierModel->find($userId);
        if (!$user) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Cashier not found'
            ])->setStatusCode(404);
        }

        $validation = \Config\Services::validation();
        
        // Validation rules with proper ignore syntax for current user
        $rules = [
            'username' => [
                'rules' => 'required|min_length[3]|max_length[100]|regex_match[/^[a-zA-Z0-9_]+$/]|is_unique[cashiers.username,id,' . $userId . ']',
                'errors' => [
                    'is_unique' => 'This username is already taken.'
                ]
            ],
            'full_name' => 'required|min_length[2]|max_length[255]',
            'email' => [
                'rules' => 'required|valid_email|is_unique[cashiers.email,id,' . $userId . ']',
                'errors' => [
                    'is_unique' => 'This email is already registered.'
                ]
            ]
        ];

        // Only validate password if provided
        if ($this->request->getPost('password')) {
            $rules['password'] = 'min_length[8]';
            $rules['password_confirm'] = 'matches[password]';
        }

        $validation->setRules($rules);

        if (!$validation->withRequest($this->request)->run()) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Validation failed',
                'errors' => $validation->getErrors()
            ])->setStatusCode(400);
        }

        $data = [
            'username' => $this->request->getPost('username'),
            'full_name' => $this->request->getPost('full_name'),
            'email' => $this->request->getPost('email')
        ];

        // Update password if provided
        if ($this->request->getPost('password')) {
            $data['password_hash'] = $this->cashierModel->hashPassword($this->request->getPost('password'));
        }

        // Update cashier (skip model validation since we already validated above)
        $this->cashierModel->skipValidation(true);
        if ($this->cashierModel->update($userId, $data)) {
            log_message('info', '[USER-MANAGEMENT] Admin ID ' . $this->session->get('admin_id') . ' updated Cashier ID: ' . $userId);
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Cashier updated successfully!'
            ]);
        } else {
            $errors = $this->cashierModel->errors() ?? ['general' => 'Failed to update cashier'];
            return $this->response->setJSON([
                'success' => false,
                'error' => is_array($errors) ? implode(', ', $errors) : $errors
            ])->setStatusCode(500);
        }
    }

    /**
     * Check Admin authentication
     */
    private function checkAuth()
    {
        if (!$this->session->get('admin_logged_in')) {
            return redirect()->to(base_url('admin/login'));
        }

        $admin = $this->adminModel->find($this->session->get('admin_id'));
        if (!$admin) {
            $this->session->destroy();
            return redirect()->to(base_url('admin/login'))->with('error', 'Admin account not found.');
        }

        return null;
    }

    /**
     * Main user management dashboard
     */
    public function index()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        // Get GSU users and Cashiers
        $gsuUsers = $this->gsuModel->getGSUUsers();
        $cashiers = $this->cashierModel->findAll();

        $data = [
            'title' => 'User Management - PRODAXSYS',
            'page_title' => 'User Management',
            'gsu_users' => $gsuUsers,
            'cashiers' => $cashiers,
            'gsu_count' => count($gsuUsers),
            'cashier_count' => count($cashiers),
            'active_gsu' => count($gsuUsers),
            'active_cashiers' => count($cashiers)
        ];

        return view('admin/users/index', $data);
    }

    /**
     * Show create GSU user form
     */
    public function createGSU()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        $data = [
            'title' => 'Create GSU User',
            'page_title' => 'Create GSU User',
            'user_type' => 'gsu'
        ];

        return view('admin/users/create_gsu', $data);
    }

    /**
     * Store new GSU user
     */
    public function storeGSU()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Unauthorized access'
                ])->setStatusCode(401);
            }
            return $authCheck;
        }

        $validation = \Config\Services::validation();
        
        // For modal form - username, email, and password required
        $validation->setRules([
            'username' => 'required|min_length[3]|max_length[100]|regex_match[/^[a-zA-Z0-9_]+$/]',
            'email' => 'required|valid_email',
            'password' => 'required|min_length[8]',
            'password_confirm' => 'required|matches[password]',
            'access_level' => 'required|in_list[full,partial]'
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Validation failed',
                    'errors' => $validation->getErrors()
                ])->setStatusCode(400);
            }
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        $username = $this->request->getPost('username');
        $email = $this->request->getPost('email');
        $password = $this->request->getPost('password');
        
        // Auto-generate full name from username
        $fullName = ucwords(str_replace(['_', '-'], ' ', $username)) . ' (GSU)';

        $data = [
            'username' => $username,
            'password' => $password,
            'full_name' => $fullName,
            'email' => $email,
            'access_level' => $this->request->getPost('access_level')
        ];

        if ($this->gsuModel->createGSUUser($data)) {
            log_message('info', '[USER-MANAGEMENT] Admin ID ' . $this->session->get('admin_id') . ' created GSU user: ' . $data['username']);
            
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'GSU user created successfully!',
                    'data' => [
                        'username' => $username,
                        'full_name' => $fullName,
                        'email' => $email
                    ]
                ]);
            }
            
            return redirect()->to(base_url('admin/users'))->with('success', 'GSU user created successfully!');
        } else {
            $errors = $this->gsuModel->errors ?? ['general' => 'Failed to create GSU user'];
            
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => is_array($errors) ? implode(', ', $errors) : $errors
                ])->setStatusCode(500);
            }
            
            return redirect()->back()->withInput()->with('errors', $errors);
        }
    }

    /**
     * Show edit GSU user form
     */
    public function editGSU($userId)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        $user = $this->gsuModel->find($userId);
        if (!$user) {
            return redirect()->to(base_url('admin/users'))->with('error', 'GSU user not found');
        }

        $data = [
            'title' => 'Edit GSU User',
            'page_title' => 'Edit GSU User',
            'user' => $user,
            'user_type' => 'gsu'
        ];

        return view('admin/users/edit_gsu', $data);
    }

    /**
     * Update GSU user
     */
    public function updateGSU($userId)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        $user = $this->gsuModel->find($userId);
        if (!$user) {
            return redirect()->to(base_url('admin/users'))->with('error', 'GSU user not found');
        }

        $validation = \Config\Services::validation();
        
        $rules = [
            'username' => 'required|min_length[3]|max_length[100]',
            'full_name' => 'required|min_length[2]|max_length[255]',
            'email' => 'required|valid_email',
            'status' => 'required|in_list[active,inactive]'
        ];

        // Only validate password if provided
        if ($this->request->getPost('password')) {
            $rules['password'] = 'min_length[8]';
            $rules['password_confirm'] = 'matches[password]';
        }

        $validation->setRules($rules);

        if (!$validation->withRequest($this->request)->run()) {
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        // Check for unique constraints
        if ($this->gsuModel->isUsernameExists($this->request->getPost('username'), $userId)) {
            return redirect()->back()->withInput()->with('error', 'Username already exists');
        }

        if ($this->gsuModel->isEmailExists($this->request->getPost('email'), $userId)) {
            return redirect()->back()->withInput()->with('error', 'Email already exists');
        }

        $data = [
            'username' => $this->request->getPost('username'),
            'full_name' => $this->request->getPost('full_name'),
            'email' => $this->request->getPost('email'),
            'status' => $this->request->getPost('status')
        ];

        // Update password if provided
        if ($this->request->getPost('password')) {
            $data['password_hash'] = password_hash($this->request->getPost('password'), PASSWORD_DEFAULT);
        }

        if ($this->gsuModel->update($userId, $data)) {
            log_message('info', '[USER-MANAGEMENT] Admin ID ' . $this->session->get('admin_id') . ' updated GSU user ID: ' . $userId);
            return redirect()->to(base_url('admin/users'))->with('success', 'GSU user updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update GSU user');
        }
    }

    /**
     * Update GSU user via AJAX (for modal)
     */
    public function updateGSUModal()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Unauthorized access'
                ])->setStatusCode(401);
            }
            return $authCheck;
        }

        if (!$this->request->isAJAX()) {
            return redirect()->to(base_url('admin/users'));
        }

        $userId = $this->request->getPost('user_id');
        if (!$userId) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'User ID is required'
            ])->setStatusCode(400);
        }

        $user = $this->gsuModel->find($userId);
        if (!$user) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'GSU user not found'
            ])->setStatusCode(404);
        }

        $validation = \Config\Services::validation();
        
        $rules = [
            'username' => 'required|min_length[3]|max_length[100]|regex_match[/^[a-zA-Z0-9_]+$/]',
            'full_name' => 'required|min_length[2]|max_length[255]',
            'email' => 'required|valid_email',
            'access_level' => 'required|in_list[full,partial]'
        ];

        // Only validate password if provided
        if ($this->request->getPost('password')) {
            $rules['password'] = 'min_length[8]';
            $rules['password_confirm'] = 'matches[password]';
        }

        $validation->setRules($rules);

        if (!$validation->withRequest($this->request)->run()) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Validation failed',
                'errors' => $validation->getErrors()
            ])->setStatusCode(400);
        }

        // Check for unique constraints (excluding current user)
        if ($this->gsuModel->isUsernameExists($this->request->getPost('username'), $userId)) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Username already exists'
            ])->setStatusCode(400);
        }

        if ($this->gsuModel->isEmailExists($this->request->getPost('email'), $userId)) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Email already exists'
            ])->setStatusCode(400);
        }

        $data = [
            'username' => $this->request->getPost('username'),
            'full_name' => $this->request->getPost('full_name'),
            'email' => $this->request->getPost('email'),
            'access_level' => $this->request->getPost('access_level')
        ];

        // Update password if provided
        if ($this->request->getPost('password')) {
            $data['password_hash'] = password_hash($this->request->getPost('password'), PASSWORD_DEFAULT);
        }

        if ($this->gsuModel->update($userId, $data)) {
            log_message('info', '[USER-MANAGEMENT] Admin ID ' . $this->session->get('admin_id') . ' updated GSU user ID: ' . $userId);
            return $this->response->setJSON([
                'success' => true,
                'message' => 'GSU user updated successfully!',
                'data' => $data
            ]);
        } else {
            $errors = $this->gsuModel->errors() ?? ['general' => 'Failed to update GSU user'];
            return $this->response->setJSON([
                'success' => false,
                'error' => is_array($errors) ? implode(', ', $errors) : $errors
            ])->setStatusCode(500);
        }
    }

    /**
     * Show create Cashier form
     */
    public function createCashier()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        $data = [
            'title' => 'Create Cashier',
            'page_title' => 'Create Cashier',
            'user_type' => 'cashier'
        ];

        return view('admin/users/create_cashier', $data);
    }

    /**
     * Store new Cashier
     */
    public function storeCashier()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Unauthorized access'
                ])->setStatusCode(401);
            }
            return $authCheck;
        }

        $validation = \Config\Services::validation();
        
        // For modal form - username, email, and password required
        $validation->setRules([
            'username' => 'required|min_length[3]|max_length[100]|regex_match[/^[a-zA-Z0-9_]+$/]',
            'email' => 'required|valid_email',
            'password' => 'required|min_length[8]',
            'password_confirm' => 'required|matches[password]'
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Validation failed',
                    'errors' => $validation->getErrors()
                ])->setStatusCode(400);
            }
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        $username = $this->request->getPost('username');
        $email = $this->request->getPost('email');
        $password = $this->request->getPost('password');
        
        // Auto-generate full name from username
        $fullName = ucwords(str_replace(['_', '-'], ' ', $username)) . ' (Cashier)';
        
        // Generate employee ID automatically
        $employeeId = 'CASH' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);

        $data = [
            'username' => $username,
            'password_hash' => $this->cashierModel->hashPassword($password),
            'full_name' => $fullName,
            'email' => $email,
            'phone' => null,
            'created_by' => $this->session->get('admin_id')
        ];

        if ($this->cashierModel->insert($data)) {
            log_message('info', '[USER-MANAGEMENT] Admin ID ' . $this->session->get('admin_id') . ' created Cashier: ' . $data['username']);
            
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Cashier created successfully!',
                    'data' => [
                        'username' => $username,
                        'full_name' => $fullName,
                        'email' => $email,
                        'employee_id' => $employeeId
                    ]
                ]);
            }
            
            return redirect()->to(base_url('admin/users'))->with('success', 'Cashier created successfully!');
        } else {
            $errors = $this->cashierModel->errors() ?? ['general' => 'Failed to create cashier'];
            
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => is_array($errors) ? implode(', ', $errors) : $errors
                ])->setStatusCode(500);
            }
            
            return redirect()->back()->withInput()->with('errors', $errors);
        }
    }

    /**
     * Show edit Cashier form
     */
    public function editCashier($userId)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        $user = $this->cashierModel->find($userId);
        if (!$user) {
            return redirect()->to(base_url('admin/users'))->with('error', 'Cashier not found');
        }

        $data = [
            'title' => 'Edit Cashier',
            'page_title' => 'Edit Cashier',
            'user' => $user,
            'user_type' => 'cashier'
        ];

        return view('admin/users/edit_cashier', $data);
    }

    /**
     * Update Cashier
     */
    public function updateCashier($userId)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        $user = $this->cashierModel->find($userId);
        if (!$user) {
            return redirect()->to(base_url('admin/users'))->with('error', 'Cashier not found');
        }

        $validation = \Config\Services::validation();
        
        $rules = [
            'username' => 'required|min_length[3]|max_length[100]',
            'full_name' => 'required|min_length[2]|max_length[255]',
            'email' => 'required|valid_email',
            'phone' => 'permit_empty|max_length[20]',
            'employee_id' => 'permit_empty|max_length[50]',
            'shift_start' => 'permit_empty|valid_time',
            'shift_end' => 'permit_empty|valid_time',
            'status' => 'required|in_list[active,inactive,suspended]'
        ];

        // Only validate password if provided
        if ($this->request->getPost('password')) {
            $rules['password'] = 'min_length[6]';
            $rules['password_confirm'] = 'matches[password]';
        }

        $validation->setRules($rules);

        if (!$validation->withRequest($this->request)->run()) {
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        $data = [
            'username' => $this->request->getPost('username'),
            'full_name' => $this->request->getPost('full_name'),
            'email' => $this->request->getPost('email'),
            'phone' => $this->request->getPost('phone'),
            'employee_id' => $this->request->getPost('employee_id'),
            'shift_start' => $this->request->getPost('shift_start') ?: '08:00:00',
            'shift_end' => $this->request->getPost('shift_end') ?: '17:00:00',
            'status' => $this->request->getPost('status')
        ];

        // Update password if provided
        if ($this->request->getPost('password')) {
            $data['password_hash'] = $this->cashierModel->hashPassword($this->request->getPost('password'));
        }

        if ($this->cashierModel->update($userId, $data)) {
            log_message('info', '[USER-MANAGEMENT] Admin ID ' . $this->session->get('admin_id') . ' updated Cashier ID: ' . $userId);
            return redirect()->to(base_url('admin/users'))->with('success', 'Cashier updated successfully!');
        } else {
            $errors = $this->cashierModel->errors() ?? ['general' => 'Failed to update cashier'];
            return redirect()->back()->withInput()->with('errors', $errors);
        }
    }

    /**
     * Toggle user status (activate/deactivate)
     */
    public function toggleStatus()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Unauthorized access'
                ])->setStatusCode(401);
            }
            return $authCheck;
        }

        try {
            $userId = $this->request->getPost('user_id');
            $userType = $this->request->getPost('user_type');
            $newStatus = $this->request->getPost('status');

            if (!$userId || !$userType || !$newStatus) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Missing required parameters'
                ])->setStatusCode(400);
            }

            $updated = false;
            $userModel = '';

            if ($userType === 'gsu') {
                $updated = $this->gsuModel->update($userId, ['status' => $newStatus]);
                $userModel = 'GSU';
            } elseif ($userType === 'cashier') {
                $updated = $this->cashierModel->update($userId, ['status' => $newStatus]);
                $userModel = 'Cashier';
            } else {
                return $this->response->setJSON(['success' => false, 'error' => 'Invalid user type'])->setStatusCode(400);
            }

            if ($updated) {
                log_message('info', "[USER-MANAGEMENT] Admin ID " . $this->session->get('admin_id') . " changed {$userModel} user ID {$userId} status to {$newStatus}");
                return $this->response->setJSON([
                    'success' => true,
                    'message' => "{$userModel} user status updated successfully",
                    'new_status' => $newStatus
                ]);
            } else {
                return $this->response->setJSON(['success' => false, 'error' => 'Failed to update user status'])->setStatusCode(500);
            }

        } catch (\Exception $e) {
            log_message('error', '[USER-MANAGEMENT] Exception in toggleStatus: ' . $e->getMessage());
            return $this->response->setJSON(['success' => false, 'error' => 'Internal server error'])->setStatusCode(500);
        }
    }

    /**
     * Delete user (GSU or Cashier)
     */
    public function deleteUser()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Unauthorized access'
                ])->setStatusCode(401);
            }
            return $authCheck;
        }

        try {
            $userId = $this->request->getPost('user_id');
            $userType = $this->request->getPost('user_type');

            if (!$userId || !$userType) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Missing required parameters'
                ])->setStatusCode(400);
            }

            $deleted = false;
            $userModel = '';

            if ($userType === 'gsu') {
                $user = $this->gsuModel->find($userId);
                if ($user) {
                    $deleted = $this->gsuModel->delete($userId);
                    $userModel = 'GSU';
                }
            } elseif ($userType === 'cashier') {
                $user = $this->cashierModel->find($userId);
                if ($user) {
                    $deleted = $this->cashierModel->delete($userId);
                    $userModel = 'Cashier';
                }
            } else {
                return $this->response->setJSON(['success' => false, 'error' => 'Invalid user type'])->setStatusCode(400);
            }

            if (!isset($user)) {
                return $this->response->setJSON(['success' => false, 'error' => 'User not found'])->setStatusCode(404);
            }

            if ($deleted) {
                log_message('info', "[USER-MANAGEMENT] Admin ID " . $this->session->get('admin_id') . " deleted {$userModel} user ID {$userId}");
                return $this->response->setJSON([
                    'success' => true,
                    'message' => "{$userModel} user deleted successfully"
                ]);
            } else {
                return $this->response->setJSON(['success' => false, 'error' => 'Failed to delete user'])->setStatusCode(500);
            }

        } catch (\Exception $e) {
            log_message('error', '[USER-MANAGEMENT] Exception in deleteUser: ' . $e->getMessage());
            return $this->response->setJSON(['success' => false, 'error' => 'Internal server error'])->setStatusCode(500);
        }
    }

    /**
     * Get user statistics for dashboard
     */
    public function getStats()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        try {
            $gsuUsers = $this->gsuModel->getGSUUsers();
            $cashiers = $this->cashierModel->findAll();

            $stats = [
                'gsu_total' => count($gsuUsers),
                'gsu_active' => count($gsuUsers),
                'gsu_inactive' => 0,
                'cashier_total' => count($cashiers),
                'cashier_active' => count($cashiers),
                'cashier_inactive' => 0
            ];

            return $this->response->setJSON(['success' => true, 'stats' => $stats]);

        } catch (\Exception $e) {
            log_message('error', '[USER-MANAGEMENT] Exception in getStats: ' . $e->getMessage());
            return $this->response->setJSON(['success' => false, 'error' => 'Failed to load statistics'])->setStatusCode(500);
        }
    }
}