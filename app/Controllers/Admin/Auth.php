<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AdminModel;
use App\Models\CashierModel;
use App\Models\PasswordResetTokenModel;
use App\Services\SessionManager;
use App\Services\AdminEmailService;

class Auth extends BaseController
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
        $this->sessionManager = \Config\Services::sessionManager(); // Use singleton service
        $this->resetTokenModel = new PasswordResetTokenModel();
        $this->emailService = new AdminEmailService();
    }

    /**
     * Show admin login form - REDIRECTS TO UNIFIED LOGIN
     */
    public function login()
    {
        // Redirect to unified staff login
        return redirect()->to('/staff/login')
            ->with('message', 'Please use the unified staff login portal.');
    }

    /**
     * Process admin login attempt - NO SESSION CLEARING
     */
    public function attemptLogin()
    {
        $validation = \Config\Services::validation();
        $validation->setRules([
            'username' => 'required|min_length[3]|max_length[50]',
            'password' => 'required|min_length[6]|max_length[255]'
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Please check your input and try again.');
        }

        $username = $this->request->getPost('username');
        $password = $this->request->getPost('password');
        $rememberMe = $this->request->getPost('remember_me');

        try {
            // Find admin by username or email
            $admin = $this->adminModel
                ->where('username', $username)
                ->orWhere('email', $username)
                ->first();

            if (!$admin) {
                // Check if user exists in cashiers table
                $cashier = $this->cashierModel->findByUsername($username);
                
                if ($cashier) {
                    log_message('warning', '[ADMIN-AUTH] Cashier attempted admin login: ' . $username);
                    return redirect()->back()
                        ->withInput()
                        ->with('error', 'Invalid credentials. This is the Admin portal. Cashier accounts should login at <a href="' . base_url('cashier/login') . '" class="font-semibold underline">Cashier Login</a>.');
                }
                
                log_message('warning', '[ADMIN-AUTH] Login attempt with invalid username: ' . $username);
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Invalid username or password.');
            }

            // SECURITY: Prevent GSU users from logging in as admin
            // GSU users are identified by username starting with 'gsu' or email containing 'gsu' or full_name containing '(GSU)'
            $isGSUUser = (
                stripos($admin['username'], 'gsu') === 0 || 
                stripos($admin['email'], 'gsu') !== false || 
                stripos($admin['full_name'], '(GSU)') !== false
            );
            
            if ($isGSUUser) {
                log_message('warning', '[ADMIN-AUTH] GSU user attempted admin login: ' . $username);
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Invalid credentials. This is the Admin portal. GSU accounts should login at <a href="' . base_url('gsu/login') . '" class="font-semibold underline">GSU Login</a>.');
            }

            // Verify password
            if (!password_verify($password, $admin['password'])) {
                log_message('warning', '[ADMIN-AUTH] Invalid password for admin: ' . $username);
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Invalid username or password.');
            }

            // Status check removed - column no longer exists in database

            // Update last login
            $this->adminModel->update($admin['id'], [
                'last_login' => date('Y-m-d H:i:s'),
                'login_count' => ($admin['login_count'] ?? 0) + 1
            ]);

            // Prepare session data
            $sessionData = [
                'logged_in' => true,
                'id' => $admin['id'],
                'username' => $admin['username'],
                'name' => $admin['name'],
                'email' => $admin['email'],
                'role' => $admin['role'] ?? 'admin',
                'login_time' => time()
            ];

            // FIXED: Set admin session WITHOUT clearing other sessions
            // This allows multiple user types to remain logged in simultaneously
            $this->sessionManager->setUserSession('admin', $sessionData);

            // Handle remember me functionality
            if ($rememberMe) {
                // Set a longer session timeout (30 days)
                $this->session->markAsTempdata('admin_logged_in', 30 * 24 * 60 * 60);
            }

            log_message('info', '[ADMIN-AUTH] Admin login successful: ' . $username);

            return redirect()->to('/admin/dashboard')
                ->with('message', 'Welcome back, ' . $admin['name'] . '!');

        } catch (\Exception $e) {
            log_message('error', '[ADMIN-AUTH] Login error: ' . $e->getMessage());
            return redirect()->back()
                ->withInput()
                ->with('error', 'An error occurred during login. Please try again.');
        }
    }

    /**
     * Admin logout - UPDATED: Only logout admin, preserve other sessions
     */
    public function logout()
    {
        $adminSession = $this->sessionManager->getUserSession('admin');
        $adminName = $adminSession['name'] ?? 'Admin';
        
        // FIXED: Only logout admin session, DO NOT clear other sessions
        // This preserves student/cashier/GSU sessions when admin logs out
        $this->sessionManager->logoutUserType('admin');

        log_message('info', '[ADMIN-AUTH] Admin logout (other sessions preserved): ' . $adminName);

        return redirect()->to('/admin/login')
            ->with('message', 'Admin logged out successfully. Other sessions remain active.');
    }
    
    /**
     * Legacy logout route for compatibility
     */
    public function auth_logout()
    {
        return $this->logout();
    }
    
    /**
     * DISABLED: Clear other session types to prevent conflicts
     * This method is now disabled to preserve multi-user session functionality
     */
    private function clearOtherSessionsPrivate(): array
    {
        // SESSION CLEARING DISABLED: This was causing session conflicts
        // Users can now maintain multiple active sessions for different user types
        
        log_message('info', '[ADMIN-AUTH] Session clearing disabled - preserving all other active sessions');
        
        // Return empty array to indicate no sessions were cleared
        return [];
        
        // ORIGINAL CODE (commented out to preserve sessions):
        /*
        $activeSessions = $this->sessionManager->getActiveSessions();
        $loggedOut = [];
        
        foreach ($activeSessions as $sessionType => $sessionData) {
            if ($sessionType !== 'admin') {
                $this->sessionManager->logoutUserType($sessionType);
                $loggedOut[] = $sessionType;
            }
        }
        
        return $loggedOut;
        */
    }

    /**
     * Clear other session types via AJAX - UPDATED: Now informational only
     */
    public function clearOtherSessions()
    {
        if (!$this->sessionManager->isUserLoggedIn('admin')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized access'
            ]);
        }
        
        try {
            // Get active sessions for display purposes only
            $activeSessions = $this->sessionManager->getActiveSessions();
            $otherSessions = [];
            
            foreach ($activeSessions as $sessionType => $sessionData) {
                if ($sessionType !== 'admin') {
                    $otherSessions[] = $sessionType;
                }
            }
            
            return $this->response->setJSON([
                'success' => true,
                'message' => empty($otherSessions) ? 
                    'No other sessions found' : 
                    'Found active sessions: ' . implode(', ', $otherSessions) . ' (session clearing is disabled)',
                'active_sessions' => $otherSessions,
                'note' => 'Multi-user session support enabled - sessions are preserved'
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Admin Auth - clearOtherSessions error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to retrieve session information'
            ]);
        }
    }

    /**
     * Show forgot password form
     */
    public function forgotPassword()
    {
        return view('admin/auth/forgot_password');
    }

    /**
     * Process forgot password request
     */
    public function sendResetLink()
    {
        log_message('info', '[ADMIN-RESET] sendResetLink method called');
        
        $validation = \Config\Services::validation();
        $validation->setRules([
            'email' => 'required|valid_email'
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            log_message('warning', '[ADMIN-RESET] Validation failed: ' . json_encode($validation->getErrors()));
            return redirect()->to('/admin/forgot-password')
                ->withInput()
                ->with('error', 'Please enter a valid email address.');
        }

        $email = $this->request->getPost('email');
        log_message('info', '[ADMIN-RESET] Processing reset request for email: ' . $email);

        try {
            // Find admin by email
            log_message('info', '[ADMIN-RESET] Searching for admin with email: ' . $email);
            $admin = $this->adminModel->where('email', $email)->first();

            // SECURITY: Always show success message even if email doesn't exist (prevents user enumeration)
            if (!$admin) {
                log_message('warning', '[ADMIN-RESET] Password reset attempted for non-existent email: ' . $email);
                return redirect()->to('/admin/forgot-password')
                    ->with('message', 'If an account exists with this email, a password reset link has been sent.');
            }

            log_message('info', '[ADMIN-RESET] Admin found - ID: ' . $admin['id'] . ', Name: ' . ($admin['full_name'] ?? 'N/A'));

            // TEMPORARILY DISABLED: Rate limiting for testing
            // Check rate limiting (max 1 request per 5 minutes)
            /*
            log_message('info', '[ADMIN-RESET] Checking rate limiting for admin ID: ' . $admin['id']);
            if ($this->resetTokenModel->hasRecentRequest('admin', $admin['id'], 5)) {
                log_message('warning', '[ADMIN-RESET] Rate limit exceeded for admin ID: ' . $admin['id']);
                return redirect()->to('/admin/forgot-password')
                    ->with('error', 'Please wait 5 minutes before requesting another password reset.');
            }
            */
            log_message('info', '[ADMIN-RESET] Rate limiting temporarily disabled for testing');

            // Generate reset code (6 digits)
            $ipAddress = $this->request->getIPAddress();
            $userAgent = $this->request->getUserAgent()->getAgentString();
            log_message('info', '[ADMIN-RESET] Generating reset code - IP: ' . $ipAddress);
            
            $tokenData = $this->resetTokenModel->createResetToken(
                'admin',
                $admin['id'],
                $email,
                $ipAddress,
                $userAgent
            );

            if (!$tokenData) {
                log_message('error', '[ADMIN-RESET] Failed to create reset code for: ' . $email);
                return redirect()->to('/admin/forgot-password')
                    ->with('error', 'Failed to generate verification code. Please try again.');
            }

            log_message('info', '[ADMIN-RESET] Verification code created successfully: ' . substr($tokenData['token'], 0, 3) . '***');

            // Send email with verification code only (no link)
            log_message('info', '[ADMIN-RESET] Attempting to send verification code email to: ' . $email);
            $emailSent = $this->emailService->sendPasswordResetEmail(
                $email,
                $admin['full_name'] ?? 'Admin',
                $tokenData['token']
            );

            if ($emailSent) {
                log_message('info', '[ADMIN-RESET] Password reset email sent successfully to: ' . $email);
                
                // Store email in session for verify page (matches GSU pattern)
                $this->session->set('reset_email', $email);
                $this->session->set('reset_email_time', time());
                
                return redirect()->to('/admin/forgot-password')
                    ->with('message', 'Password reset instructions have been sent to your email.');
            } else {
                log_message('error', '[ADMIN-RESET] Failed to send reset email to: ' . $email);
                return redirect()->to('/admin/forgot-password')
                    ->with('error', 'Failed to send reset email. Please contact support.');
            }

        } catch (\Exception $e) {
            log_message('error', '[ADMIN-RESET] Exception in sendResetLink: ' . $e->getMessage());
            log_message('error', '[ADMIN-RESET] Stack trace: ' . $e->getTraceAsString());
            return redirect()->to('/admin/forgot-password')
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
            return redirect()->to('/admin/login')
                ->with('message', 'Password reset already completed. Please login with your new password.');
        }
        
        // SECURITY: Prevent direct access - must have email from sendResetLink()
        $email = $this->session->get('reset_email');
        $emailTime = $this->session->get('reset_email_time');
        
        if (!$email || !$emailTime || (time() - $emailTime) > 600) {
            log_message('warning', '[ADMIN-RESET] Direct access or session expired for reset-password');
            return redirect()->to('/admin/forgot-password')
                ->with('error', 'Session expired. Please enter your email to receive a verification code.');
        }
        
        return view('admin/auth/reset_password', ['email' => $email]);
    }

    /**
     * Handle direct access to verify-reset-code (GET) - Always redirect to forgot-password
     */
    public function redirectToForgotPassword()
    {
        log_message('warning', '[ADMIN-RESET] Direct access attempt to verify-reset-code blocked');
        return redirect()->to('/admin/forgot-password')
            ->with('error', 'Please enter your email address to receive a verification code.');
    }

    /**
     * Verify the reset code and show new password form
     */
    public function verifyResetCode()
    {
        // SECURITY: Only allow POST requests for code verification
        if ($this->request->getMethod() !== 'POST') {
            log_message('warning', '[ADMIN-RESET] Invalid request method for verify-reset-code: ' . $this->request->getMethod());
            return redirect()->to('/admin/forgot-password')
                ->with('error', 'Invalid request. Please enter your email to receive a verification code.');
        }
        
        // SECURITY: Prevent direct access - must have email in session
        $sessionEmail = $this->session->get('reset_email');
        $emailTime = $this->session->get('reset_email_time');
        
        if (!$sessionEmail || !$emailTime) {
            log_message('warning', '[ADMIN-RESET] Direct access or session expired for verify-reset-code');
            return redirect()->to('/admin/forgot-password')
                ->with('error', 'Session expired. Please enter your email to receive a verification code.');
        }
        
        // SECURITY: Check session timeout (10 minutes)
        if ((time() - $emailTime) > 600) {
            log_message('warning', '[ADMIN-RESET] Session timeout in verify-reset-code');
            $this->session->remove('reset_email');
            $this->session->remove('reset_email_time');
            return redirect()->to('/admin/forgot-password')
                ->with('error', 'Session expired. Please enter your email to receive a verification code.');
        }
        
        $validation = \Config\Services::validation();
        $validation->setRules([
            'verification_code' => 'required|exact_length[6]|numeric'
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Please enter a valid 6-digit verification code.');
        }

        $verificationCode = $this->request->getPost('verification_code');

        try {
            // Validate verification code
            $tokenRecord = $this->resetTokenModel->validateToken($verificationCode, 'admin');

            if (!$tokenRecord) {
                log_message('warning', '[ADMIN-RESET] Invalid or expired verification code entered');
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Invalid or expired verification code.');
            }

            log_message('info', '[ADMIN-RESET] Verification code validated for admin ID: ' . $tokenRecord['user_id']);

            // Store token ID in session for password update
            $this->session->setTempdata('reset_token_id', $tokenRecord['id'], 600); // 10 minutes
            $this->session->setTempdata('reset_user_id', $tokenRecord['user_id'], 600);
            $this->session->setTempdata('reset_email', $tokenRecord['email'], 600);

            return view('admin/auth/set_new_password', [
                'email' => $tokenRecord['email'],
                'verified' => true
            ]);

        } catch (\Exception $e) {
            log_message('error', '[ADMIN-RESET] Error verifying code: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'An error occurred. Please try again.');
        }
    }

    /**
     * Process password reset
     */
    public function updatePassword()
    {
        $validation = \Config\Services::validation();
        $validation->setRules([
            'password' => 'required|min_length[8]|max_length[255]',
            'password_confirm' => 'required|matches[password]'
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Please check your input and try again.');
        }

        // Check if user has verified the code
        $tokenId = $this->session->getTempdata('reset_token_id');
        $userId = $this->session->getTempdata('reset_user_id');

        if (!$tokenId || !$userId) {
            return redirect()->to('/admin/reset-password')
                ->with('error', 'Session expired. Please verify your code again.');
        }

        $password = $this->request->getPost('password');

        try {
            // Update password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            $updated = $this->adminModel->update($userId, [
                'password_hash' => $hashedPassword
            ]);

            if ($updated) {
                // Mark token as used
                $this->resetTokenModel->markTokenAsUsed($tokenId);

                // Clear session data
                $this->session->removeTempdata('reset_token_id');
                $this->session->removeTempdata('reset_user_id');
                $this->session->removeTempdata('reset_email');
                
                // Set flag to prevent back button
                $this->session->setFlashdata('password_reset_complete', true);

                log_message('info', '[ADMIN-RESET] Password successfully reset for admin ID: ' . $userId);

                return redirect()->to('/admin/login')
                    ->with('message', 'Password reset successful! You can now login with your new password.');
            } else {
                log_message('error', '[ADMIN-RESET] Failed to update password for admin ID: ' . $userId);
                return redirect()->back()
                    ->with('error', 'Failed to update password. Please try again.');
            }

        } catch (\Exception $e) {
            log_message('error', '[ADMIN-RESET] Error updating password: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'An error occurred. Please try again.');
        }
    }
}