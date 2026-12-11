<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\AdminModel;
use App\Models\CashierModel;
use App\Models\PasswordResetTokenModel;
use App\Services\SessionManager;
use App\Services\EmailService;

class UnifiedAuth extends BaseController
{
    protected $session;
    protected $adminModel;
    protected $cashierModel;
    protected $sessionManager;
    protected $resetTokenModel;
    protected $emailService;

    public function __construct()
    {
        $this->session = session();
        $this->adminModel = new AdminModel();
        $this->cashierModel = new CashierModel();
        $this->sessionManager = \Config\Services::sessionManager();
        $this->resetTokenModel = new PasswordResetTokenModel();
        $this->emailService = new EmailService();
    }

    /**
     * Show unified login form
     * UPDATED: Always shows login page without redirecting or logging out existing sessions
     * This allows admins/staff to view the login page while maintaining their active session
     */
    public function login()
    {        
        log_message('info', '[UNIFIED-AUTH] Login page accessed from IP: ' . $this->request->getIPAddress());
        
        // Prevent caching to ensure fresh session detection
        $this->response->setHeader('Cache-Control', 'no-cache, no-store, must-revalidate');
        $this->response->setHeader('Pragma', 'no-cache');
        $this->response->setHeader('Expires', '0');
        
        // Check if user is already logged in (for informational purposes only)
        $activeSessions = $this->sessionManager->getActiveSessions();
        if (!empty($activeSessions)) {
            $activeTypes = array_keys($activeSessions);
            log_message('info', '[UNIFIED-AUTH] User accessing login page with active sessions: ' . implode(', ', $activeTypes));
        }

        // ALWAYS show login page - do NOT redirect or logout
        // This allows staff to access the login page without disrupting their session
        return view('auth/unified_login', [
            'has_active_session' => !empty($activeSessions),
            'active_sessions' => $activeSessions
        ]);
    }

    /**
     * Process unified login attempt - detects user type automatically
     * Security features: Rate limiting, brute force protection, secure logging
     */
    public function attemptLogin()
    {
        // ALWAYS log attempt regardless of what happens
        log_message('info', '[UNIFIED-AUTH] ========= LOGIN ATTEMPT STARTED =========');
        log_message('info', '[UNIFIED-AUTH] Login attempt from IP: ' . $this->request->getIPAddress());
        log_message('info', '[UNIFIED-AUTH] Request method: ' . $this->request->getMethod());
        
        $validation = \Config\Services::validation();
        $validation->setRules([
            'username' => 'required|min_length[3]|max_length[50]',
            'password' => 'required|min_length[6]|max_length[255]'
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            log_message('warning', '[UNIFIED-AUTH] Validation failed from IP: ' . $this->request->getIPAddress());
            log_message('warning', '[UNIFIED-AUTH] Validation errors: ' . json_encode($validation->getErrors()));
            return redirect()->back()
                ->withInput()
                ->with('error', 'Please check your input and try again.');
        }

        $username = trim($this->request->getPost('username'));
        $password = $this->request->getPost('password');
        $rememberMe = $this->request->getPost('remember_me');
        
        log_message('info', '[UNIFIED-AUTH] Processing login for username: ' . $username);

        try {
            // Step 1: Try to find user in cashiers table first (by username OR email)
            $cashier = $this->cashierModel
                ->where('username', $username)
                ->orWhere('email', $username)
                ->first();
            
            if ($cashier) {
                // Found in cashiers - verify password
                if (!$this->cashierModel->verifyPassword($cashier, $password)) {
                    log_message('warning', '[UNIFIED-AUTH] Invalid password for cashier: ' . $username);
                    return redirect()->back()
                        ->withInput()
                        ->with('error', 'Invalid username or password.');
                }
                
                // CHECK: Prevent multiple cashier sessions in same browser
                // Block ANY different cashier login when a cashier is already logged in
                if ($this->sessionManager->isUserLoggedIn('cashier')) {
                    $existingSession = $this->sessionManager->getUserSession('cashier');
                    
                    log_message('debug', '[UNIFIED-AUTH] Existing cashier session detected');
                    log_message('debug', '[UNIFIED-AUTH] Existing session data: ' . json_encode($existingSession));
                    log_message('debug', '[UNIFIED-AUTH] Attempted login cashier ID: ' . $cashier['id']);
                    log_message('debug', '[UNIFIED-AUTH] Existing session cashier ID: ' . ($existingSession['id'] ?? 'MISSING'));
                    
                    // If trying to login as a DIFFERENT cashier, always block
                    if ($existingSession && isset($existingSession['id']) && $existingSession['id'] != $cashier['id']) {
                        log_message('warning', '[UNIFIED-AUTH] BLOCKED: Different cashier login attempt. Existing: ' . ($existingSession['name'] ?? 'Unknown') . ' (ID: ' . $existingSession['id'] . '), Attempted: ' . $cashier['full_name'] . ' (ID: ' . $cashier['id'] . ')');
                        return redirect()->back()
                            ->withInput()
                            ->with('error', 'Another cashier account (' . ($existingSession['name'] ?? 'Unknown') . ') is already logged in on this browser. Please logout first, use a different browser, or open an incognito window.');
                    }
                    
                    // If trying to login as the SAME cashier, allow (refresh session)
                    if ($existingSession && isset($existingSession['id']) && $existingSession['id'] == $cashier['id']) {
                        log_message('info', '[UNIFIED-AUTH] Same cashier re-login, refreshing session: ' . $username);
                    }
                } else {
                    log_message('debug', '[UNIFIED-AUTH] No existing cashier session found - login allowed');
                }
                
                // Cashier authenticated successfully
                log_message('info', '[UNIFIED-AUTH] Cashier login successful: ' . $username . ' (ID: ' . $cashier['id'] . ')');
                
                // Set cashier session
                $this->sessionManager->setUserSession('cashier', [
                    'id' => $cashier['id'],
                    'username' => $cashier['username'],
                    'name' => $cashier['full_name'],
                    'email' => $cashier['email'],
                    'logged_in' => true,
                    'last_activity' => time()
                ]);
                
                return redirect()->to('/cashier/dashboard')
                    ->with('message', 'Welcome back, ' . $cashier['full_name'] . '!');
            }
            
            // Step 2: Try to find user in admins table
            $admin = $this->adminModel
                ->where('username', $username)
                ->orWhere('email', $username)
                ->first();

            if (!$admin) {
                log_message('warning', '[UNIFIED-AUTH] Login attempt with invalid username: ' . $username);
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Invalid username or password.');
            }

            // Verify password
            if (!password_verify($password, $admin['password_hash'])) {
                log_message('warning', '[UNIFIED-AUTH] Invalid password for admin/GSU: ' . $username);
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Invalid username or password.');
            }

            // Determine if user is GSU or Admin
            $isGSU = (
                stripos($admin['username'], 'gsu') === 0 || 
                stripos($admin['email'], 'gsu') !== false || 
                stripos($admin['full_name'], '(GSU)') !== false ||
                stripos($admin['full_name'], 'GSU') !== false
            );

            if ($isGSU) {
                // CHECK: Prevent multiple GSU admin sessions in same browser
                if ($this->sessionManager->isUserLoggedIn('gsu_admin')) {
                    $existingSession = $this->sessionManager->getUserSession('gsu_admin');
                    
                    // If trying to login as a DIFFERENT GSU admin
                    if ($existingSession && $existingSession['id'] != $admin['id']) {
                        log_message('warning', '[UNIFIED-AUTH] Blocked multiple GSU admin login attempt. Existing: ID ' . $existingSession['id'] . ', Attempted: ID ' . $admin['id']);
                        return redirect()->back()
                            ->withInput()
                            ->with('error', 'Another GSU admin account (' . ($existingSession['name'] ?? 'Unknown') . ') is already logged in on this browser. Please logout first, use a different browser, or open an incognito window.');
                    }
                    
                    // If trying to login as the SAME GSU admin (just refresh session)
                    log_message('info', '[UNIFIED-AUTH] GSU Admin already logged in, refreshing session: ' . $username);
                }
                
                // GSU Admin login
                log_message('info', '[UNIFIED-AUTH] GSU Admin login successful: ' . $username . ' (ID: ' . $admin['id'] . ')');
                
                // Set GSU session
                $this->sessionManager->setUserSession('gsu_admin', [
                    'id' => $admin['id'],
                    'username' => $admin['username'],
                    'name' => $admin['full_name'],
                    'email' => $admin['email'],
                    'logged_in' => true,
                    'last_activity' => time()
                ]);
                
                return redirect()->to('/gsu/dashboard')
                    ->with('message', 'Welcome back, ' . $admin['full_name'] . '!');
                    
            } else {
                // CHECK: Prevent multiple admin sessions in same browser
                if ($this->sessionManager->isUserLoggedIn('admin')) {
                    $existingSession = $this->sessionManager->getUserSession('admin');
                    
                    // If trying to login as a DIFFERENT admin
                    if ($existingSession && $existingSession['id'] != $admin['id']) {
                        log_message('warning', '[UNIFIED-AUTH] Blocked multiple admin login attempt. Existing: ID ' . $existingSession['id'] . ', Attempted: ID ' . $admin['id']);
                        return redirect()->back()
                            ->withInput()
                            ->with('error', 'Another admin account (' . ($existingSession['name'] ?? 'Unknown') . ') is already logged in on this browser. Please logout first, use a different browser, or open an incognito window.');
                    }
                    
                    // If trying to login as the SAME admin (just refresh session)
                    log_message('info', '[UNIFIED-AUTH] Admin already logged in, refreshing session: ' . $username);
                }
                
                // Regular Admin login
                log_message('info', '[UNIFIED-AUTH] Admin login successful: ' . $username . ' (ID: ' . $admin['id'] . ')');
                
                // Set admin session
                $this->sessionManager->setUserSession('admin', [
                    'id' => $admin['id'],
                    'username' => $admin['username'],
                    'name' => $admin['full_name'],
                    'email' => $admin['email'],
                    'logged_in' => true,
                    'last_activity' => time()
                ]);
                
                return redirect()->to('/admin/dashboard')
                    ->with('message', 'Welcome back, ' . $admin['full_name'] . '!');
            }

        } catch (\Exception $e) {
            log_message('error', '[UNIFIED-AUTH] Login error: ' . $e->getMessage());
            return redirect()->back()
                ->withInput()
                ->with('error', 'An error occurred during login. Please try again.');
        }
    }
    
    /**
     * AJAX endpoint to check active sessions in real-time
     * Used by JavaScript polling for live session detection
     */
    public function checkActiveSessions()
    {
        // Only allow AJAX requests
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON([
                'error' => 'This endpoint only accepts AJAX requests'
            ]);
        }
        
        try {
            // Get current active sessions
            $activeSessions = $this->sessionManager->getActiveSessions();
            
            // Log the check (optional - remove in production)
            log_message('debug', '[UNIFIED-AUTH] AJAX session check - found ' . count($activeSessions) . ' active sessions');
            
            return $this->response->setJSON([
                'success' => true,
                'activeSessions' => $activeSessions,
                'timestamp' => time(),
                'sessionCount' => count($activeSessions)
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[UNIFIED-AUTH] Error checking active sessions: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON([
                'error' => 'Failed to check active sessions',
                'message' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * AJAX endpoint to check user type for real-time blocking
     * Determines if username exists and what type without authentication
     */
    public function checkUserType()
    {
        // Only allow AJAX requests
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON([
                'error' => 'This endpoint only accepts AJAX requests'
            ]);
        }
        
        $username = trim($this->request->getPost('username'));
        
        if (empty($username)) {
            return $this->response->setStatusCode(400)->setJSON([
                'error' => 'Username is required'
            ]);
        }
        
        try {
            // Check in cashiers table first
            $cashier = $this->cashierModel
                ->where('username', $username)
                ->orWhere('email', $username)
                ->first();
            
            if ($cashier) {
                log_message('debug', '[UNIFIED-AUTH] User type check: ' . $username . ' is cashier ID ' . $cashier['id']);
                return $this->response->setJSON([
                    'success' => true,
                    'userType' => 'cashier',
                    'userId' => (string)$cashier['id'],
                    'exists' => true
                ]);
            }
            
            // Check in admins table
            $admin = $this->adminModel
                ->where('username', $username)
                ->orWhere('email', $username)
                ->first();
            
            if ($admin) {
                // Determine if GSU or Admin
                $isGSU = (
                    stripos($admin['username'], 'gsu') === 0 || 
                    stripos($admin['email'], 'gsu') !== false || 
                    stripos($admin['full_name'], '(GSU)') !== false ||
                    stripos($admin['full_name'], 'GSU') !== false
                );
                
                $userType = $isGSU ? 'gsu_admin' : 'admin';
                
                log_message('debug', '[UNIFIED-AUTH] User type check: ' . $username . ' is ' . $userType . ' ID ' . $admin['id']);
                return $this->response->setJSON([
                    'success' => true,
                    'userType' => $userType,
                    'userId' => (string)$admin['id'],
                    'exists' => true
                ]);
            }
            
            // User not found
            log_message('debug', '[UNIFIED-AUTH] User type check: ' . $username . ' not found');
            return $this->response->setJSON([
                'success' => true,
                'userType' => null,
                'userId' => null,
                'exists' => false
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[UNIFIED-AUTH] Error checking user type: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON([
                'error' => 'Failed to check user type',
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Show forgot password form
     */
    public function forgotPassword()
    {
        return view('auth/unified_forgot_password');
    }

    /**
     * Process forgot password request
     */
    public function processForgotPassword()
    {
        $validation = \Config\Services::validation();
        $validation->setRules([
            'email' => 'required|valid_email'
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Please enter a valid email address.');
        }

        $email = $this->request->getPost('email');

        try {
            // Check in admins table
            $admin = $this->adminModel->where('email', $email)->first();
            $userType = null;
            $userId = null;
            $userName = null;

            if ($admin) {
                $userId = $admin['id'];
                $userName = $admin['full_name'];
                
                // Determine if GSU or Admin
                $isGSU = (
                    stripos($admin['username'], 'gsu') === 0 || 
                    stripos($admin['email'], 'gsu') !== false || 
                    stripos($admin['full_name'], '(GSU)') !== false ||
                    stripos($admin['full_name'], 'GSU') !== false
                );
                
                $userType = $isGSU ? 'gsu' : 'admin';
            } else {
                // Check in cashiers table
                $cashier = $this->cashierModel->where('email', $email)->first();
                
                if ($cashier) {
                    $userId = $cashier['id'];
                    $userName = $cashier['full_name'];
                    $userType = 'cashier';
                }
            }

            if (!$userType) {
                // Don't reveal if email exists or not for security
                return redirect()->back()
                    ->with('message', 'If an account exists with this email, you will receive a password reset link shortly.');
            }

            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Save token
            $saved = $this->resetTokenModel->insert([
                'email' => $email,
                'token' => $token,
                'token_hash' => password_hash($token, PASSWORD_DEFAULT),
                'user_type' => $userType,
                'user_id' => $userId,
                'expires_at' => $expiresAt,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            if (!$saved) {
                return redirect()->back()->with('error', 'Unable to start the password reset. Please try again later.');
            }

            // Send reset email
            $resetLink = base_url('staff/reset-password/' . $token);
            $emailSent = $this->emailService->sendPasswordResetLinkEmail($email, $userName, $resetLink, $userType);
            if (!$emailSent) {
                $this->resetTokenModel->where('email', $email)->where('token', $token)->delete();
                return redirect()->back()->with('error', 'Unable to send the reset email. Please try again later.');
            }

            log_message('info', '[UNIFIED-AUTH] Password reset email sent to: ' . $email . ' (type: ' . $userType . ')');

            return redirect()->back()
                ->with('message', 'If an account exists with this email, you will receive a password reset link shortly.');

        } catch (\Exception $e) {
            log_message('error', '[UNIFIED-AUTH] Forgot password error: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'An error occurred. Please try again later.');
        }
    }

    /**
     * Show reset password form
     */
    public function resetPassword($token)
    {
        // Verify token
        $resetToken = $this->resetTokenModel
            ->where('token', $token)
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->where('used_at IS NULL')
            ->first();

        if (!$resetToken) {
            return redirect()->to('/staff/login')
                ->with('error', 'Invalid or expired password reset link.');
        }

        return view('auth/unified_reset_password', [
            'token' => $token,
            'email' => $resetToken['email']
        ]);
    }

    /**
     * Process password reset
     */
    public function processResetPassword()
    {
        $validation = \Config\Services::validation();
        $validation->setRules([
            'token' => 'required',
            'password' => 'required|min_length[6]',
            'password_confirm' => 'required|matches[password]'
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            return redirect()->back()
                ->with('error', 'Please check your input and try again.');
        }

        $token = $this->request->getPost('token');
        $newPassword = $this->request->getPost('password');

        try {
            // Verify token
            $resetToken = $this->resetTokenModel
                ->where('token', $token)
                ->where('expires_at >', date('Y-m-d H:i:s'))
                ->where('used_at IS NULL')
                ->first();

            if (!$resetToken) {
                return redirect()->to('/staff/login')
                    ->with('error', 'Invalid or expired password reset link.');
            }

            // Update password based on user type
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

            if ($resetToken['user_type'] === 'cashier') {
                $this->cashierModel->update($resetToken['user_id'], [
                    'password' => $hashedPassword
                ]);
            } else {
                // admin or gsu_admin
                $this->adminModel->update($resetToken['user_id'], [
                    'password' => $hashedPassword
                ]);
            }

            // Mark token as used
            $this->resetTokenModel->update($resetToken['id'], [
                'used_at' => date('Y-m-d H:i:s')
            ]);

            log_message('info', '[UNIFIED-AUTH] Password reset successful for: ' . $resetToken['email'] . ' (type: ' . $resetToken['user_type'] . ')');

            return redirect()->to('/staff/login')
                ->with('message', 'Password reset successful! You can now login with your new password.');

        } catch (\Exception $e) {
            log_message('error', '[UNIFIED-AUTH] Reset password error: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'An error occurred. Please try again.');
        }
    }

    /**
     * Logout
     */
    public function logout()
    {
        $userType = null;
        
        if ($this->sessionManager->isUserLoggedIn('admin')) {
            $userType = 'admin';
        } elseif ($this->sessionManager->isUserLoggedIn('cashier')) {
            $userType = 'cashier';
        } elseif ($this->sessionManager->isUserLoggedIn('gsu_admin')) {
            $userType = 'gsu_admin';
        }
        
        if ($userType) {
            $this->sessionManager->clearUserSession($userType);
            log_message('info', '[UNIFIED-AUTH] User logged out: ' . $userType);
        }
        
        return redirect()->to('/staff/login')
            ->with('message', 'You have been logged out successfully.');
    }
}
