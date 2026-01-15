<?php

namespace App\Controllers\GSUAdmin;

use App\Controllers\BaseController;
use App\Models\AdminModel;
use App\Services\SessionManager;

class Auth extends BaseController
{
    protected $adminModel;
    protected $session;
    protected $sessionManager;

    public function __construct()
    {
        $this->adminModel = new AdminModel();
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
        
        $loginMethod = $this->request->getPost('login_method');
        
        if ($loginMethod === 'email_verification') {
            // Handle email verification method
            $validation->setRules([
                'login' => 'required|valid_email'
            ]);
            
            if (!$validation->withRequest($this->request)->run()) {
                return redirect()->back()->withInput()->with('errors', $validation->getErrors());
            }
            
            $email = $this->request->getPost('login');
            
            // Check if admin exists with this email
            $admin = $this->adminModel->where('email', $email)->first();
            
            if (!$admin) {
                return redirect()->back()->withInput()->with('error', 'No account found with this email address.');
            }
            
            // Status check removed - column no longer exists in database
            
            // Generate and send verification code
            $verificationCode = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            
            // Store code in session with expiration
            session()->set([
                'temp_admin_email' => $email,
                'temp_verification_code' => $verificationCode,
                'temp_code_expires' => time() + 600 // 10 minutes
            ]);
            
            // Send verification email
            $emailService = new \App\Services\EmailService();
            $emailSent = $emailService->sendVerificationCode($email, $admin['full_name'], $verificationCode);
            
            if ($emailSent) {
                return redirect()->to(base_url('gsu/verify-code'))->with('success', 'Verification code sent to your email address.');
            } else {
                return redirect()->back()->withInput()->with('error', 'Failed to send verification code. Please try again.');
            }
            
        } else {
            // Handle standard username/email + password method
            $validation->setRules([
                'login' => 'required|min_length[3]',
                'password' => 'required|min_length[3]'
            ]);

            if (!$validation->withRequest($this->request)->run()) {
                return redirect()->back()->withInput()->with('errors', $validation->getErrors());
            }

            $login = $this->request->getPost('login');
            $password = $this->request->getPost('password');

            // Check if admin exists with username or email
            $admin = $this->adminModel->where('username', $login)
                                      ->orWhere('email', $login)
                                      ->first();
            
            if (!$admin) {
                return redirect()->back()->withInput()->with('error', 'Invalid username/email or password.');
            }

            // SECURITY: Only allow GSU users to login here
            // GSU users are identified by username starting with 'gsu' or email containing 'gsu' or full_name containing '(GSU)'
            $isGSUUser = (
                stripos($admin['username'], 'gsu') === 0 || 
                stripos($admin['email'], 'gsu') !== false || 
                stripos($admin['full_name'], '(GSU)') !== false
            );
            
            if (!$isGSUUser) {
                log_message('warning', '[GSU-AUTH] Non-GSU user attempted GSU login: ' . $login);
                
                // Check if this might be a cashier or admin account
                $isCashier = stripos($admin['full_name'], '(Cashier)') !== false;
                $isAdmin = !$isCashier && !$isGSUUser;
                
                $errorMessage = 'Invalid credentials. This is the GSU portal. ';
                if ($isCashier) {
                    $errorMessage .= 'Cashier accounts should login at <a href="' . base_url('cashier/login') . '" class="font-semibold underline">Cashier Login</a>.';
                } elseif ($isAdmin) {
                    $errorMessage .= 'Admin accounts should login at <a href="' . base_url('admin/login') . '" class="font-semibold underline">Admin Login</a>.';
                } else {
                    $errorMessage .= 'Only GSU users can access this portal.';
                }
                
                return redirect()->back()->withInput()->with('error', $errorMessage);
            }

            // Verify password
            if (!password_verify($password, $admin['password_hash'])) {
                return redirect()->back()->withInput()->with('error', 'Invalid username/email or password.');
            }

            // Status check removed - column no longer exists in database

            // Update last login timestamp
            $this->adminModel->update($admin['id'], [
                'last_login' => date('Y-m-d H:i:s'),
                'login_count' => ($admin['login_count'] ?? 0) + 1
            ]);

            // Prepare GSU admin session data
            $sessionData = [
                'logged_in' => true,
                'id' => $admin['id'],
                'email' => $admin['email'],
                'name' => $admin['full_name'],
                'access_level' => $admin['access_level'] ?? 'full', // Add access level to session
                'role' => 'gsu_admin'
            ];

            // Set GSU admin session using SessionManager
            $this->sessionManager->setUserSession('gsu_admin', $sessionData);

            // Log the login attempt
            log_message('info', 'GSU Admin login successful: ' . $admin['username']);

            return redirect()->to(base_url('gsu/dashboard'))->with('success', 'Welcome back, ' . $admin['full_name'] . '!');
        }
    }

    public function logout()
    {
        // Get GSU admin session data before logout
        $gsuAdminSession = $this->sessionManager->getUserSession('gsu_admin');
        $gsuAdminEmail = $gsuAdminSession['email'] ?? null;
        
        // Log the logout
        if ($gsuAdminEmail) {
            log_message('info', 'GSU Admin logout: ' . $gsuAdminEmail);
        }

        // Logout GSU admin session using SessionManager
        $this->sessionManager->logoutUserType('gsu_admin');

        $this->session->setFlashdata('success', 'You have been logged out successfully.');
        return redirect()->to(base_url('gsu/login'));
    }

    /**
     * Check if current user is logged in as GSU admin
     */
    public function isLoggedIn(): bool
    {
        return $this->sessionManager->isUserLoggedIn('gsu_admin');
    }

    /**
     * Get current GSU admin data
     */
    public function getCurrentGSUAdmin(): ?array
    {
        return $this->sessionManager->getUserSession('gsu_admin');
    }

    /**
     * Show forgot password form
     */
    public function forgotPassword()
    {
        return view('auth/gsu_admin/forgot_password');
    }

    /**
     * Process forgot password request
     */
    public function sendResetLink()
    {
        helper('email');
        $resetTokenModel = new \App\Models\PasswordResetTokenModel();
        $emailService = new \App\Services\AdminEmailService();
        
        log_message('info', '[GSU-RESET] sendResetLink method called');
        
        // Rate limiting by IP address
        $ipAddress = $this->request->getIPAddress();
        $rateLimitKey = 'gsu_forgot_password_' . md5($ipAddress);
        $cache = \Config\Services::cache();
        
        $attempts = $cache->get($rateLimitKey) ?? 0;
        if ($attempts >= 3) {
            log_message('warning', '[GSU-RESET] Too many password reset requests from IP: ' . $ipAddress);
            return redirect()->to('/gsu/forgot-password')
                ->with('error', 'Too many reset requests. Please wait 3 minutes before trying again.');
        }
        
        // Validate input
        $validation = \Config\Services::validation();
        $validation->setRules([
            'email' => [
                'rules' => 'required|valid_email|max_length[255]',
                'errors' => [
                    'required' => 'Email address is required.',
                    'valid_email' => 'Please enter a valid email address.',
                    'max_length' => 'Email address is too long.'
                ]
            ]
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            $errors = $validation->getErrors();
            log_message('warning', '[GSU-RESET] Validation failed: ' . json_encode($errors));
            return redirect()->to('/gsu/forgot-password')
                ->withInput()
                ->with('error', implode(' ', $errors));
        }

        $email = strtolower(trim($this->request->getPost('email')));
        log_message('info', '[GSU-RESET] Processing reset request for email: ' . $email);
        
        // Increment rate limit counter
        $cache->save($rateLimitKey, $attempts + 1, 180); // 3 minutes

        try {
            // Find GSU admin by email
            log_message('info', '[GSU-RESET] Searching for GSU admin with email: ' . $email);
            $admin = $this->adminModel->where('email', $email)->first();

            // SECURITY: Verify email exists before showing generic message
            if (!$admin) {
                log_message('warning', '[GSU-RESET] Password reset attempted for non-existent email: ' . $email);
                return redirect()->to('/gsu/forgot-password')
                    ->withInput()
                    ->with('error', 'No GSU account found with this email address.');
            }

            // Verify this is a GSU user
            $isGSUUser = (
                stripos($admin['username'], 'gsu') === 0 || 
                stripos($admin['email'], 'gsu') !== false || 
                stripos($admin['full_name'], '(GSU)') !== false
            );
            
            if (!$isGSUUser) {
                log_message('warning', '[GSU-RESET] Non-GSU user attempted GSU password reset: ' . $email);
                return redirect()->to('/gsu/forgot-password')
                    ->withInput()
                    ->with('error', 'This email is not registered as a GSU account.');
            }
            
            // SECURITY: Check for recent reset requests (prevent spam)
            if ($resetTokenModel->hasRecentRequest('gsu', $admin['id'], 2)) {
                log_message('warning', '[GSU-RESET] Too many reset requests for user: ' . $email);
                return redirect()->to('/gsu/forgot-password')
                    ->with('error', 'A reset code was recently sent. Please check your email or wait 2 minutes.');
            }

            log_message('info', '[GSU-RESET] GSU Admin found - ID: ' . $admin['id'] . ', Name: ' . ($admin['full_name'] ?? 'N/A'));

            // Generate reset code (6 digits)
            $userAgent = $this->request->getUserAgent()->getAgentString();
            log_message('info', '[GSU-RESET] Generating reset code - IP: ' . $ipAddress);
            
            $tokenData = $resetTokenModel->createResetToken(
                'gsu',  // Changed from 'gsu_admin' to match enum
                $admin['id'],
                $email,
                $ipAddress,
                $userAgent
            );

            if (!$tokenData) {
                log_message('error', '[GSU-RESET] Failed to create reset code for: ' . $email);
                return redirect()->to('/gsu/forgot-password')
                    ->with('error', 'Failed to generate verification code. Please try again.');
            }

            log_message('info', '[GSU-RESET] Verification code created successfully: ' . substr($tokenData['token'], 0, 3) . '***');

            // Send email with verification code only (no link)
            log_message('info', '[GSU-RESET] Attempting to send verification code email to: ' . $email);
            $emailSent = $emailService->sendPasswordResetEmail(
                $email,
                $admin['full_name'] ?? 'GSU Admin',
                $tokenData['token']
            );

            if ($emailSent) {
                log_message('info', '[GSU-RESET] Password reset email sent successfully to: ' . $email);
                
                // Clear rate limiting on successful send
                $cache->delete($rateLimitKey);
                
                // Store email in regular session (not flashdata) for resend functionality
                $this->session->set('reset_email', $email);
                $this->session->set('reset_email_time', time());
                
                return redirect()->to('/gsu/reset-password')
                    ->with('success', 'Verification code has been sent to ' . $email . '. Please check your inbox.');
            } else {
                log_message('error', '[GSU-RESET] Failed to send reset email to: ' . $email);
                return redirect()->to('/gsu/forgot-password')
                    ->with('error', 'Failed to send reset email. Please contact support.');
            }

        } catch (\Exception $e) {
            log_message('error', '[GSU-RESET] Exception in sendResetLink: ' . $e->getMessage());
            log_message('error', '[GSU-RESET] Stack trace: ' . $e->getTraceAsString());
            return redirect()->to('/gsu/forgot-password')
                ->with('error', 'An error occurred. Please try again later.');
        }
    }

    /**
     * Show reset password form with verification code input
     */
    public function resetPassword()
    {
        // Check if password reset was completed (prevent back button)
        if ($this->session->getFlashdata('password_reset_complete')) {
            return redirect()->to('/gsu/login')
                ->with('info', 'Password reset already completed. Please login with your new password.');
        }
        
        // Email should be in regular session, not flashdata
        $email = $this->session->get('reset_email');
        
        // Session timeout check (10 minutes)
        $emailTime = $this->session->get('reset_email_time');
        if (!$email || !$emailTime || (time() - $emailTime) > 600) {
            log_message('warning', '[GSU-RESET] Session expired or no email in session');
            return redirect()->to('/gsu/forgot-password')
                ->with('error', 'Session expired. Please request a new verification code.');
        }
        
        return view('auth/gsu_admin/reset_password', ['email' => $email]);
    }

    /**
     * Handle direct access to verify-reset-code (GET) - Always redirect to forgot-password
     */
    public function redirectToForgotPassword()
    {
        log_message('warning', '[GSU-RESET] Direct access attempt to verify-reset-code blocked');
        return redirect()->to('/gsu/forgot-password')
            ->with('error', 'Please enter your email address to receive a verification code.');
    }

    /**
     * Verify the reset code and show new password form
     */
    public function verifyResetCode()
    {
        // SECURITY: Only allow POST requests for code verification
        if ($this->request->getMethod() !== 'post') {
            log_message('warning', '[GSU-RESET] Invalid request method for verify-reset-code: ' . $this->request->getMethod());
            return redirect()->to('/gsu/forgot-password')
                ->with('error', 'Invalid request. Please enter your email to receive a verification code.');
        }
        
        // SECURITY: Prevent direct access - must have email in session from sendResetLink()
        $sessionEmail = $this->session->get('reset_email');
        $emailTime = $this->session->get('reset_email_time');
        
        if (!$sessionEmail || !$emailTime) {
            log_message('warning', '[GSU-RESET] Direct access to verify-reset-code attempted without session');
            return redirect()->to('/gsu/forgot-password')
                ->with('error', 'Session expired. Please enter your email to receive a verification code.');
        }
        
        // SECURITY: Check session timeout (10 minutes)
        if ((time() - $emailTime) > 600) {
            log_message('warning', '[GSU-RESET] Session timeout in verify-reset-code');
            $this->session->remove('reset_email');
            $this->session->remove('reset_email_time');
            return redirect()->to('/gsu/forgot-password')
                ->with('error', 'Session expired. Please enter your email to receive a verification code.');
        }
        
        $resetTokenModel = new \App\Models\PasswordResetTokenModel();
        
        // Rate limiting - check for too many attempts
        $ipAddress = $this->request->getIPAddress();
        $rateLimitKey = 'gsu_reset_attempts_' . md5($ipAddress);
        $cache = \Config\Services::cache();
        
        $attempts = $cache->get($rateLimitKey) ?? 0;
        if ($attempts >= 5) {
            log_message('warning', '[GSU-RESET] Too many verification attempts from IP: ' . $ipAddress);
            return redirect()->to('/gsu/reset-password')
                ->with('error', 'Too many attempts. Please wait 3 minutes before trying again.');
        }
        
        // Validate input
        $validation = \Config\Services::validation();
        $validation->setRules([
            'verification_code' => [
                'rules' => 'required|exact_length[6]|numeric',
                'errors' => [
                    'required' => 'Verification code is required.',
                    'exact_length' => 'Verification code must be exactly 6 digits.',
                    'numeric' => 'Verification code must contain only numbers.'
                ]
            ]
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            $errors = $validation->getErrors();
            log_message('warning', '[GSU-RESET] Validation failed: ' . json_encode($errors));
            return redirect()->to('/gsu/reset-password')
                ->withInput()
                ->with('error', implode(' ', $errors));
        }

        $verificationCode = trim($this->request->getPost('verification_code'));
        
        // Input sanitization
        if (!ctype_digit($verificationCode)) {
            log_message('warning', '[GSU-RESET] Non-numeric verification code attempted from IP: ' . $ipAddress);
            $cache->save($rateLimitKey, $attempts + 1, 180); // 3 minutes
            return redirect()->to('/gsu/reset-password')
                ->withInput()
                ->with('error', 'Invalid verification code format.');
        }

        try {
            // Validate verification code with correct user_type
            $tokenRecord = $resetTokenModel->validateToken($verificationCode, 'gsu');

            if (!$tokenRecord) {
                // Increment failed attempts
                $cache->save($rateLimitKey, $attempts + 1, 180); // 3 minutes
                
                log_message('warning', '[GSU-RESET] Invalid or expired verification code: ' . substr($verificationCode, 0, 3) . '*** from IP: ' . $ipAddress);
                return redirect()->to('/gsu/reset-password')
                    ->withInput()
                    ->with('error', 'Invalid or expired verification code. Please request a new code.');
            }
            
            // Additional security: Verify this token belongs to a GSU admin
            $admin = $this->adminModel->find($tokenRecord['user_id']);
            if (!$admin) {
                log_message('error', '[GSU-RESET] Token references non-existent user ID: ' . $tokenRecord['user_id']);
                return redirect()->to('/gsu/reset-password')
                    ->with('error', 'Invalid reset token. Please request a new code.');
            }
            
            // Verify this is actually a GSU user
            $isGSUUser = (
                stripos($admin['username'], 'gsu') === 0 || 
                stripos($admin['email'], 'gsu') !== false || 
                stripos($admin['full_name'], '(GSU)') !== false
            );
            
            if (!$isGSUUser) {
                log_message('warning', '[GSU-RESET] Token validated but user is not GSU: ' . $admin['username']);
                return redirect()->to('/gsu/reset-password')
                    ->with('error', 'Invalid reset token. Please request a new code.');
            }

            log_message('info', '[GSU-RESET] Verification code validated for GSU admin ID: ' . $tokenRecord['user_id'] . ' (Email: ' . $tokenRecord['email'] . ')');

            // Clear rate limiting on successful verification
            $cache->delete($rateLimitKey);
            
            // Store token ID in session for password update with additional security
            $this->session->setTempdata('reset_token_id', $tokenRecord['id'], 300); // 5 minutes
            $this->session->setTempdata('reset_user_id', $tokenRecord['user_id'], 300);
            $this->session->setTempdata('reset_email', $tokenRecord['email'], 300);
            $this->session->setTempdata('reset_user_type', 'gsu', 300);
            $this->session->setTempdata('reset_verified_at', time(), 300);

            return view('auth/gsu_admin/set_new_password', [
                'email' => $tokenRecord['email'],
                'verified' => true
            ]);

        } catch (\Exception $e) {
            log_message('error', '[GSU-RESET] Exception in verifyResetCode: ' . $e->getMessage());
            log_message('error', '[GSU-RESET] Stack trace: ' . $e->getTraceAsString());
            return redirect()->back()
                ->with('error', 'An error occurred. Please try again.');
        }
    }

    /**
     * Resend verification code (uses email from session)
     */
    public function resendResetCode()
    {
        log_message('info', '[GSU-RESET] resendResetCode method called');
        
        // Check if email exists in session (regular session, not flashdata)
        $email = $this->session->get('reset_email');
        $emailTime = $this->session->get('reset_email_time');
        
        // Session timeout check (10 minutes)
        if (!$email || !$emailTime || (time() - $emailTime) > 600) {
            log_message('warning', '[GSU-RESET] Session expired or no email in session for resend');
            return redirect()->to('/gsu/forgot-password')
                ->with('error', 'Session expired. Please enter your email again.');
        }
        
        log_message('info', '[GSU-RESET] Resending code to email from session: ' . $email);
        
        // Rate limiting by IP address (more restrictive for resends)
        $ipAddress = $this->request->getIPAddress();
        $rateLimitKey = 'gsu_resend_code_' . md5($ipAddress);
        $cache = \Config\Services::cache();
        
        $attempts = $cache->get($rateLimitKey) ?? 0;
        if ($attempts >= 3) {
            log_message('warning', '[GSU-RESET] Too many resend requests from IP: ' . $ipAddress);
            return redirect()->to('/gsu/reset-password')
                ->with('error', 'Too many resend requests. Please wait 3 minutes before trying again.');
        }
        
        // Increment rate limit counter
        $cache->save($rateLimitKey, $attempts + 1, 180); // 3 minutes
        
        try {
            // Verify user exists
            $adminModel = new \App\Models\AdminModel();
            $admin = $adminModel->where('email', $email)->first();
            
            if (!$admin) {
                log_message('warning', '[GSU-RESET] GSU admin not found during resend: ' . $email);
                // Generic error to prevent email enumeration
                $this->session->remove('reset_email');
                $this->session->remove('reset_email_time');
                return redirect()->to('/gsu/forgot-password')
                    ->with('error', 'Session expired. Please enter your email again.');
            }
            
            // Create new reset token
            $passwordResetModel = new \App\Models\PasswordResetTokenModel();
            $userAgent = $this->request->getUserAgent()->getAgentString();
            
            $tokenData = $passwordResetModel->createResetToken(
                'gsu',
                $admin['id'],
                $email,
                $ipAddress,
                $userAgent
            );
            
            if (!$tokenData) {
                log_message('error', '[GSU-RESET] Failed to create reset code during resend for: ' . $email);
                return redirect()->to('/gsu/reset-password')
                    ->with('error', 'Failed to generate verification code. Please try again.');
            }
            
            log_message('info', '[GSU-RESET] New verification code created: ' . substr($tokenData['token'], 0, 3) . '***');
            
            // Send email with new verification code
            $emailService = new \App\Services\AdminEmailService();
            $emailSent = $emailService->sendPasswordResetEmail(
                $email,
                $admin['full_name'] ?? 'GSU Admin',
                $tokenData['token']
            );
            
            if ($emailSent) {
                log_message('info', '[GSU-RESET] Resend email sent successfully to: ' . $email);
                
                // Clear rate limiting on successful resend
                $cache->delete($rateLimitKey);
                
                // Update session timestamp
                $this->session->set('reset_email_time', time());
                
                return redirect()->to('/gsu/reset-password')
                    ->with('success', 'A new verification code has been sent to ' . $email . '. Please check your inbox.');
            } else {
                log_message('error', '[GSU-RESET] Failed to send resend email to: ' . $email);
                return redirect()->to('/gsu/reset-password')
                    ->with('error', 'Failed to send email. Please try again or contact support.');
            }
            
        } catch (\Exception $e) {
            log_message('error', '[GSU-RESET] Exception in resendResetCode: ' . $e->getMessage());
            log_message('error', '[GSU-RESET] Stack trace: ' . $e->getTraceAsString());
            return redirect()->to('/gsu/reset-password')
                ->with('error', 'An error occurred. Please try again.');
        }
    }
    
    /**
     * Clear rate limiting cache (debug/testing utility)
     */
    public function clearResetCache()
    {
        $ipAddress = $this->request->getIPAddress();
        $cache = \Config\Services::cache();
        
        // Clear all GSU reset-related cache keys for this IP
        $keys = [
            'gsu_forgot_password_' . md5($ipAddress),
            'gsu_reset_attempts_' . md5($ipAddress),
            'gsu_resend_code_' . md5($ipAddress)
        ];
        
        foreach ($keys as $key) {
            $cache->delete($key);
        }
        
        log_message('info', '[GSU-RESET] Cache cleared for IP: ' . $ipAddress);
        
        return redirect()->to('/gsu/forgot-password')
            ->with('success', 'Rate limiting cache cleared. You can try again now.');
    }
    
    /**
     * Process password reset
     */
    public function updatePassword()
    {
        $resetTokenModel = new \App\Models\PasswordResetTokenModel();
        
        // SECURITY: Verify session data exists and hasn't expired
        $tokenId = $this->session->getTempdata('reset_token_id');
        $userId = $this->session->getTempdata('reset_user_id');
        $resetEmail = $this->session->getTempdata('reset_email');
        $resetUserType = $this->session->getTempdata('reset_user_type');
        $verifiedAt = $this->session->getTempdata('reset_verified_at');

        if (!$tokenId || !$userId || !$resetEmail || !$resetUserType || !$verifiedAt) {
            log_message('warning', '[GSU-RESET] Password update attempted without valid session data');
            return redirect()->to('/gsu/reset-password')
                ->with('error', 'Session expired or invalid. Please verify your code again.');
        }
        
        // SECURITY: Ensure user_type matches GSU
        if ($resetUserType !== 'gsu') {
            log_message('warning', '[GSU-RESET] Password update attempted with wrong user_type: ' . $resetUserType);
            $this->session->removeTempdata('reset_token_id');
            $this->session->removeTempdata('reset_user_id');
            $this->session->removeTempdata('reset_email');
            $this->session->removeTempdata('reset_user_type');
            $this->session->removeTempdata('reset_verified_at');
            return redirect()->to('/gsu/reset-password')
                ->with('error', 'Invalid reset session. Please start over.');
        }
        
        // SECURITY: Check if verification is recent (within 5 minutes)
        if (time() - $verifiedAt > 300) {
            log_message('warning', '[GSU-RESET] Password update attempted after verification timeout for user ID: ' . $userId);
            $this->session->removeTempdata('reset_token_id');
            $this->session->removeTempdata('reset_user_id');
            $this->session->removeTempdata('reset_email');
            $this->session->removeTempdata('reset_user_type');
            $this->session->removeTempdata('reset_verified_at');
            return redirect()->to('/gsu/reset-password')
                ->with('error', 'Verification expired. Please verify your code again.');
        }
        
        // Validate password input
        $validation = \Config\Services::validation();
        $validation->setRules([
            'password' => [
                'rules' => 'required|min_length[8]|max_length[255]',
                'errors' => [
                    'required' => 'Password is required.',
                    'min_length' => 'Password must be at least 8 characters long.',
                    'max_length' => 'Password is too long.'
                ]
            ],
            'password_confirm' => [
                'rules' => 'required|matches[password]',
                'errors' => [
                    'required' => 'Password confirmation is required.',
                    'matches' => 'Passwords do not match.'
                ]
            ]
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            $errors = $validation->getErrors();
            log_message('warning', '[GSU-RESET] Password validation failed: ' . json_encode($errors));
            return redirect()->back()
                ->withInput()
                ->with('error', implode(' ', $errors));
        }

        $password = $this->request->getPost('password');

        try {
            // SECURITY: Double-check token is still valid and not used
            $tokenRecord = $resetTokenModel->find($tokenId);
            
            if (!$tokenRecord) {
                log_message('error', '[GSU-RESET] Token not found: ' . $tokenId);
                $this->session->removeTempdata('reset_token_id');
                $this->session->removeTempdata('reset_user_id');
                $this->session->removeTempdata('reset_email');
                $this->session->removeTempdata('reset_user_type');
                $this->session->removeTempdata('reset_verified_at');
                return redirect()->to('/gsu/reset-password')
                    ->with('error', 'Invalid reset token. Please start over.');
            }
            
            if ($tokenRecord['used_at'] !== null) {
                log_message('warning', '[GSU-RESET] Attempted to reuse already-used token ID: ' . $tokenId);
                $this->session->removeTempdata('reset_token_id');
                $this->session->removeTempdata('reset_user_id');
                $this->session->removeTempdata('reset_email');
                $this->session->removeTempdata('reset_user_type');
                $this->session->removeTempdata('reset_verified_at');
                return redirect()->to('/gsu/reset-password')
                    ->with('error', 'This reset code has already been used. Please request a new code.');
            }
            
            if (strtotime($tokenRecord['expires_at']) < time()) {
                log_message('warning', '[GSU-RESET] Attempted to use expired token ID: ' . $tokenId);
                $this->session->removeTempdata('reset_token_id');
                $this->session->removeTempdata('reset_user_id');
                $this->session->removeTempdata('reset_email');
                $this->session->removeTempdata('reset_user_type');
                $this->session->removeTempdata('reset_verified_at');
                return redirect()->to('/gsu/reset-password')
                    ->with('error', 'This reset code has expired. Please request a new code.');
            }
            
            if ($tokenRecord['user_id'] != $userId || $tokenRecord['email'] != $resetEmail) {
                log_message('error', '[GSU-RESET] Token mismatch - Token user: ' . $tokenRecord['user_id'] . ', Session user: ' . $userId);
                $this->session->removeTempdata('reset_token_id');
                $this->session->removeTempdata('reset_user_id');
                $this->session->removeTempdata('reset_email');
                $this->session->removeTempdata('reset_user_type');
                $this->session->removeTempdata('reset_verified_at');
                return redirect()->to('/gsu/reset-password')
                    ->with('error', 'Invalid reset session. Please start over.');
            }
            
            // SECURITY: Verify user exists and is a GSU admin
            $admin = $this->adminModel->find($userId);
            
            if (!$admin) {
                log_message('error', '[GSU-RESET] User not found for password reset: ' . $userId);
                $this->session->removeTempdata('reset_token_id');
                $this->session->removeTempdata('reset_user_id');
                $this->session->removeTempdata('reset_email');
                $this->session->removeTempdata('reset_user_type');
                $this->session->removeTempdata('reset_verified_at');
                return redirect()->to('/gsu/reset-password')
                    ->with('error', 'User account not found.');
            }
            
            $isGSUUser = (
                stripos($admin['username'], 'gsu') === 0 || 
                stripos($admin['email'], 'gsu') !== false || 
                stripos($admin['full_name'], '(GSU)') !== false
            );
            
            if (!$isGSUUser) {
                log_message('warning', '[GSU-RESET] Password reset attempted for non-GSU user: ' . $admin['username']);
                $this->session->removeTempdata('reset_token_id');
                $this->session->removeTempdata('reset_user_id');
                $this->session->removeTempdata('reset_email');
                $this->session->removeTempdata('reset_user_type');
                $this->session->removeTempdata('reset_verified_at');
                return redirect()->to('/gsu/reset-password')
                    ->with('error', 'Invalid account type.');
            }

            // Update password with secure hash
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            $updated = $this->adminModel->update($userId, [
                'password_hash' => $hashedPassword
            ]);

            if ($updated) {
                // Mark token as used
                $resetTokenModel->markTokenAsUsed($tokenId);

                // Clear ALL session data related to reset (tempdata one by one)
                $this->session->removeTempdata('reset_token_id');
                $this->session->removeTempdata('reset_user_id');
                $this->session->removeTempdata('reset_email');
                $this->session->removeTempdata('reset_user_type');
                $this->session->removeTempdata('reset_verified_at');
                
                // Clear regular session data
                $this->session->remove('reset_email');
                $this->session->remove('reset_email_time');
                
                // Set flag to prevent back button
                $this->session->setFlashdata('password_reset_complete', true);

                log_message('info', '[GSU-RESET] Password successfully reset for GSU admin ID: ' . $userId . ' (Email: ' . $resetEmail . ')');

                return redirect()->to('/gsu/login')
                    ->with('success', 'Password reset successfully! You can now login with your new password.');
            } else {
                log_message('error', '[GSU-RESET] Database update failed for user ID: ' . $userId);
                return redirect()->back()
                    ->with('error', 'Failed to update password. Please try again.');
            }

        } catch (\Exception $e) {
            log_message('error', '[GSU-RESET] Exception in updatePassword: ' . $e->getMessage());
            log_message('error', '[GSU-RESET] Stack trace: ' . $e->getTraceAsString());
            return redirect()->back()
                ->with('error', 'An error occurred. Please try again.');
        }
    }
}