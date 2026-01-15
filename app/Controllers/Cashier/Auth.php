<?php

namespace App\Controllers\Cashier;

use App\Controllers\BaseController;
use App\Models\AdminModel;
use App\Models\CashierModel;
use App\Services\SessionManager;

class Auth extends BaseController
{
    protected $adminModel;
    protected $cashierModel;
    protected $session;
    protected $sessionManager;

    public function __construct()
    {
        $this->adminModel = new AdminModel();
        $this->cashierModel = new CashierModel();
        $this->session = session();
        $this->sessionManager = new SessionManager();
    }

    public function login()
    {
        // Redirect to unified staff login
        return redirect()->to('/staff/login')
            ->with('message', 'Please use the unified staff login portal.');
    }

    public function attemptLogin()
    {
        $validation = \Config\Services::validation();
        
        $validation->setRules([
            'username' => 'required|min_length[3]',
            'password' => 'required|min_length[3]'
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        $username = $this->request->getPost('username');
        $password = $this->request->getPost('password');
        
        // Debug logging
        log_message('info', '[CASHIER-AUTH] Login attempt for username: ' . $username);

        // Try to authenticate using CashierModel first
        $cashier = $this->cashierModel->findByUsername($username);
        
        if (!$cashier) {
            // User not found in cashiers table - check if they might be in admins table
            $admin = $this->adminModel->where('username', $username)->first();
            
            if ($admin) {
                // Account exists but in wrong table
                $isGSU = (
                    stripos($admin['username'], 'gsu') === 0 || 
                    stripos($admin['email'], 'gsu') !== false || 
                    stripos($admin['full_name'], '(GSU)') !== false
                );
                
                log_message('warning', '[CASHIER-AUTH] User attempted cashier login but account is in admins table: ' . $username);
                
                if ($isGSU) {
                    return redirect()->back()->withInput()->with('error', 
                        'Invalid credentials. This is the Cashier portal. GSU accounts should login at <a href="' . base_url('gsu/login') . '" class="font-semibold underline">GSU Login</a>.');
                } else {
                    return redirect()->back()->withInput()->with('error', 
                        'Invalid credentials. This is the Cashier portal. Admin accounts should login at <a href="' . base_url('admin/login') . '" class="font-semibold underline">Admin Login</a>.');
                }
            }
            
            // User not found anywhere
            log_message('warning', '[CASHIER-AUTH] Username not found: ' . $username);
            return redirect()->back()->withInput()->with('error', 'Invalid username or password.');
        }
        
        // Cashier found - verify password
        if (!$this->cashierModel->verifyPassword($cashier, $password)) {
            log_message('warning', '[CASHIER-AUTH] Invalid password for username: ' . $username);
            return redirect()->back()->withInput()->with('error', 'Invalid username or password.');
        }
        
        // Authentication successful
        log_message('info', '[CASHIER-AUTH] Login successful for: ' . $username);

            // Update last login
            $this->cashierModel->updateLastLogin($cashier['id'], $this->request->getIPAddress());

            // Prepare cashier session data
            $sessionData = [
                'logged_in' => true,
                'id' => $cashier['id'],
                'email' => $cashier['email'],
                'name' => $cashier['full_name'],
                'username' => $cashier['username'],
                'role' => 'cashier',
                'shift_start' => $cashier['shift_start'] ?? date('H:i:s')
            ];

            // Set cashier session using SessionManager
            $this->sessionManager->setUserSession('cashier', $sessionData);

            return redirect()->to(base_url('cashier/dashboard'))->with('success', 'Welcome back, ' . $cashier['full_name'] . '!');
    }

    public function ajaxLogin()
    {
        // Ensure this is an AJAX request
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'message' => 'Invalid request method'
            ]);
        }

        // Get JSON input
        $input = $this->request->getJSON(true);
        
        if (!$input) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid JSON data'
            ]);
        }

        // Rate limiting check (server-side)
        $clientIP = $this->request->getIPAddress();
        $rateLimitKey = 'cashier_login_attempts_' . md5($clientIP);
        $cache = \Config\Services::cache();
        
        $attempts = $cache->get($rateLimitKey) ?? 0;
        if ($attempts >= 5) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Too many login attempts. Please try again later.',
                'rate_limited' => true
            ]);
        }

        // Enhanced validation
        $validation = \Config\Services::validation();
        $csrfEnabled = config('Security')->csrfProtection ?? false;
        
        $rules = [
            'username' => 'required|min_length[3]|max_length[50]|alpha_numeric_punct',
            'password' => 'required|min_length[3]|max_length[255]',
            'login_timestamp' => 'required|numeric'
        ];
        
        if ($csrfEnabled) {
            $rules['csrf_token'] = 'required';
        }
        
        $validation->setRules($rules);

        if (!$validation->run($input)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validation failed: ' . implode(', ', $validation->getErrors()),
                'csrf_token' => csrf_hash() // Refresh CSRF token
            ]);
        }

        // Verify CSRF token (only if CSRF is enabled)
        $csrfEnabled = config('Security')->csrfProtection ?? false;
        if ($csrfEnabled && !hash_equals(csrf_hash(), $input['csrf_token'])) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Security token mismatch. Please refresh and try again.',
                'csrf_token' => csrf_hash()
            ]);
        }

        // Check timestamp (prevent replay attacks)
        $loginTimestamp = (int)$input['login_timestamp'];
        $currentTime = time();
        if (abs($currentTime - $loginTimestamp) > 1800) { // 30 minutes tolerance
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Request expired. Please refresh and try again.',
                'csrf_token' => csrf_hash()
            ]);
        }

        $username = trim($input['username']);
        $password = $input['password'];

        // Log the attempt
        log_message('info', 'Cashier AJAX login attempt: ' . $username . ' from IP: ' . $clientIP);

        try {
            // Try to authenticate using CashierModel first
            $cashier = $this->cashierModel->findByUsername($username);
            
            if ($cashier && $this->cashierModel->verifyPassword($cashier, $password)) {
                // Update last login
                $this->cashierModel->updateLastLogin($cashier['id'], $clientIP);

                // Prepare cashier session data
                $sessionData = [
                    'logged_in' => true,
                    'id' => $cashier['id'],
                    'email' => $cashier['email'],
                    'name' => $cashier['full_name'],
                    'username' => $cashier['username'],
                    'role' => 'cashier',
                    'shift_start' => $cashier['shift_start'] ?? date('H:i:s'),
                    'login_time' => date('Y-m-d H:i:s'),
                    'ip_address' => $clientIP,
                    'user_agent' => $this->request->getUserAgent()->getAgentString()
                ];

                // Set cashier session using SessionManager
                $this->sessionManager->setUserSession('cashier', $sessionData);

                // Clear failed attempts
                $cache->delete($rateLimitKey);

                // Log successful login
                log_message('info', 'Cashier AJAX login successful: ' . $username);

                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Welcome back, ' . $cashier['full_name'] . '!',
                    'redirect_url' => base_url('cashier/dashboard'),
                    'user' => [
                        'name' => $cashier['full_name'],
                        'role' => 'cashier'
                    ]
                ]);
            }

            // If cashier not found or password incorrect, try admin fallback
            $admin = $this->adminModel->where('username', $username)->first();
            
            if ($admin && password_verify($password, $admin['password_hash'])) {
                // Check if admin has cashier permissions
                if (!isset($admin['role']) || ($admin['role'] !== 'cashier' && $admin['role'] !== 'admin')) {
                    $this->incrementLoginAttempts($cache, $rateLimitKey, $attempts);
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'You do not have cashier permissions.',
                        'csrf_token' => csrf_hash()
                    ]);
                }

                // Prepare admin session data for cashier role
                $sessionData = [
                    'logged_in' => true,
                    'id' => $admin['id'],
                    'email' => $admin['email'],
                    'name' => $admin['full_name'],
                    'username' => $admin['username'],
                    'role' => 'cashier',
                    'shift_start' => date('H:i:s'),
                    'login_time' => date('Y-m-d H:i:s'),
                    'ip_address' => $clientIP,
                    'user_agent' => $this->request->getUserAgent()->getAgentString()
                ];

                // Set cashier session using SessionManager
                $this->sessionManager->setUserSession('cashier', $sessionData);

                // Clear failed attempts
                $cache->delete($rateLimitKey);

                // Log successful login
                log_message('info', 'Admin AJAX login as cashier successful: ' . $admin['email']);

                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Welcome back, ' . $admin['full_name'] . '!',
                    'redirect_url' => base_url('cashier/dashboard'),
                    'user' => [
                        'name' => $admin['full_name'],
                        'role' => 'cashier'
                    ]
                ]);
            }

            // Login failed - increment attempts
            $this->incrementLoginAttempts($cache, $rateLimitKey, $attempts);
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid username or password.',
                'csrf_token' => csrf_hash()
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Cashier AJAX login error: ' . $e->getMessage());
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred during login. Please try again.',
                'csrf_token' => csrf_hash()
            ]);
        }
    }

    /**
     * Helper method to increment login attempts with rate limiting
     */
    private function incrementLoginAttempts($cache, $rateLimitKey, $currentAttempts)
    {
        $newAttempts = $currentAttempts + 1;
        $cache->save($rateLimitKey, $newAttempts, 20); // 20 second lockout
        
        log_message('warning', 'Failed cashier login attempt ' . $newAttempts . '/5 from IP: ' . $this->request->getIPAddress());
    }

    public function logout()
    {
        // Get cashier session data before logout
        $cashierSession = $this->sessionManager->getUserSession('cashier');
        $cashierEmail = $cashierSession['email'] ?? null;
        
        // Log the logout
        if ($cashierEmail) {
            log_message('info', 'Cashier logout: ' . $cashierEmail);
        }

        // Logout cashier session using SessionManager
        $this->sessionManager->logoutUserType('cashier');

        $this->session->setFlashdata('success', 'You have been logged out successfully.');
        return redirect()->to(base_url('cashier/login'));
    }

    /**
     * Check if current user is logged in as cashier
     */
    public function isLoggedIn(): bool
    {
        return $this->sessionManager->isUserLoggedIn('cashier');
    }

    /**
     * Get current cashier data
     */
    public function getCurrentCashier(): ?array
    {
        return $this->sessionManager->getUserSession('cashier');
    }
} 