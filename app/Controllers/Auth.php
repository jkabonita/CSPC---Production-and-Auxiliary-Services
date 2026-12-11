<?php

namespace App\Controllers;

use App\Models\StudentModel;
use App\Models\UserVerificationCodeModel;
use App\Services\ActivityLogger;
use App\Services\SessionManager;
use App\Services\EmailService;

class Auth extends BaseController
{
    protected $session;
    protected $studentModel;
    protected $verificationModel;
    protected $activityLogger;
    protected $sessionManager;
    protected $emailService;

    public function __construct()
    {
        $this->session = session();
        $this->studentModel = new StudentModel();
        $this->verificationModel = new UserVerificationCodeModel();
        $this->activityLogger = new ActivityLogger();
        $this->sessionManager = new SessionManager();
        $this->emailService = new EmailService();
    }

    /**
     * Set CORS headers for AJAX requests
     */
    private function setCorsHeaders()
    {
        $this->response->setHeader('Access-Control-Allow-Origin', '*');
        $this->response->setHeader('Access-Control-Allow-Methods', 'POST, GET, OPTIONS');
        $this->response->setHeader('Access-Control-Allow-Headers', 'Content-Type, X-Requested-With, Authorization, X-CSRF-TOKEN');
        $this->response->setHeader('Access-Control-Allow-Credentials', 'true');
    }

    /**
     * Handle preflight OPTIONS requests
     */
    public function handlePreflight()
    {
        $this->setCorsHeaders();
        return $this->response->setStatusCode(200)->setBody('');
    }

    /**
     * Get CSRF token for AJAX requests
     */
    public function getCsrfToken()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(404);
        }
        
        return $this->response->setJSON([
            'csrf_token_name' => csrf_token(),
            'csrf_token_value' => csrf_hash()
        ]);
    }

    /**
     * SECURITY WARNING: Debug endpoint - DISABLED for production
     * This endpoint should NEVER be active in production environments
     */
    public function testNoCSRF()
    {
        // SECURITY: Log access attempt for monitoring
        log_message('critical', '[SECURITY_WARNING] Debug endpoint testNoCSRF accessed');
        log_message('critical', '[SECURITY_WARNING] IP: ' . $this->request->getIPAddress());
        log_message('critical', '[SECURITY_WARNING] User Agent: ' . $this->request->getUserAgent());
        
        // In production, this should return 404 or be completely removed
        if (ENVIRONMENT === 'production') {
            return $this->response->setStatusCode(404);
        }
        
        return $this->response->setJSON([
            'success' => true,
            'message' => 'DEBUG ENDPOINT - This should be disabled in production',
            'timestamp' => date('Y-m-d H:i:s'),
            'method' => $this->request->getMethod(),
            'post_data' => $this->request->getPost(),
            'csrf_protection_config' => config('Security')->csrfProtection,
            'env_security' => getenv('security.csrfProtection'),
            'security_warning' => 'This endpoint is a security risk and should be removed in production'
        ]);
    }

    /**
     * SECURITY WARNING: Debug endpoint - DISABLED for production
     * This endpoint should NEVER be active in production environments
     */
    public function debugPasswordResetCSRF()
    {
        // SECURITY: Log access attempt for monitoring
        log_message('critical', '[SECURITY_WARNING] Debug endpoint debugPasswordResetCSRF accessed');
        log_message('critical', '[SECURITY_WARNING] IP: ' . $this->request->getIPAddress());
        log_message('critical', '[SECURITY_WARNING] User Agent: ' . $this->request->getUserAgent());
        
        // In production, this should return 404 or be completely removed
        if (ENVIRONMENT === 'production') {
            return $this->response->setStatusCode(404);
        }
        
        $postData = $this->request->getPost();
        log_message('critical', '[DEBUG_CSRF] POST Data: ' . json_encode($postData));
        
        return $this->response->setJSON([
            'success' => true,
            'message' => 'DEBUG ENDPOINT - This should be disabled in production',
            'method' => $this->request->getMethod(),
            'ajax' => $this->request->isAJAX(),
            'post_data' => $postData,
            'security_warning' => 'This endpoint is a security risk and should be removed in production'
        ]);
    }

    /**
     * Redirect to forgot password page (SECURITY METHOD)
     * Block direct GET access to verify-reset-code and set-new-password
     * Force users to start from forgot-password form
     */
    public function redirectToForgotPassword()
    {
        // Log security attempt for monitoring
        log_message('warning', '[STUDENT_PASSWORD_RESET_SECURITY] Direct access attempt blocked');
        log_message('warning', '[STUDENT_PASSWORD_RESET_SECURITY] IP: ' . $this->request->getIPAddress());
        log_message('warning', '[STUDENT_PASSWORD_RESET_SECURITY] URI: ' . $this->request->getUri());
        log_message('warning', '[STUDENT_PASSWORD_RESET_SECURITY] User Agent: ' . $this->request->getUserAgent());
        
        // Clear any existing password reset session data for security
        session()->remove('password_reset_email');
        session()->remove('password_reset_verified');
        session()->remove('password_reset_student_id');
        
        // Redirect to forgot password with security message
        return redirect()->to(base_url('forgot-password'))
            ->with('security_message', 'Please enter your email address to reset your password.');
    }

    /**
     * Get user profile info by email (for forgot password preview)
     */
    public function getUserProfileByEmail()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(404);
        }
        
        $email = $this->request->getPost('email');
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid email format'
            ]);
        }
        
        try {
            // Find student by email using the existing StudentModel which handles both auth and profile
            $student = $this->studentModel->findByEmail($email);
            
            if (!$student) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Email not found'
                ]);
            }
            
            // Generate photo URL using the same algorithm as the rest of the system
            helper('photo');
            
            // Use the same logic as in the rest of the system for photo generation
            $photoUrl = null;
            
            // Priority 1: Local cached photo
            if (!empty($student['photo'])) {
                $photoPath = WRITEPATH . 'profile_photos/' . $student['photo'];
                if (file_exists($photoPath)) {
                    $photoUrl = base_url('profile-photo/' . $student['photo']);
                }
            }
            
            // Priority 2: Generated avatar (consistent with system)
            if (!$photoUrl) {
                $photoUrl = generateAvatar($student['name'] ?? 'Unknown', $student['email'], 150);
            }
            
            return $this->response->setJSON([
                'success' => true,
                'user' => [
                    'name' => $student['name'] ?? 'Unknown User',
                    'email' => $student['email'],
                    'photo_url' => $photoUrl,
                    'student_id_number' => $student['student_id_number'] ?? null
                ]
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Profile lookup error in getUserProfileByEmail: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unable to retrieve profile information'
            ]);
        }
    }

    /**
     * Setup password for Google OAuth users
     */
    public function setupPassword()
    {
        if (!$this->session->get('student_logged_in')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Not authenticated'
            ]);
        }
        
        $studentId = $this->session->get('student_id');
        $student = $this->studentModel->find($studentId);
        
        // Only allow password setup if no password exists
        if (!empty($student['password'])) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Password already exists. Use change password instead.'
            ]);
        }
        
        $rules = [
            'password' => 'required|min_length[8]|regex_match[/^(?=.*[a-z])(?=.*\d)[A-Za-z\d@$!%*?&]*$/]',
            'confirm_password' => 'required|matches[password]'
        ];
        
        $messages = [
            'password' => [
                'required' => 'Password is required.',
                'min_length' => 'Password must be at least 8 characters long.',
                'regex_match' => 'Password must contain at least one lowercase letter and one number.'
            ],
            'confirm_password' => [
                'required' => 'Password confirmation is required.',
                'matches' => 'Passwords do not match.'
            ]
        ];
        
        $data = json_decode($this->request->getBody(), true);
        
        if (!$this->validateData($data, $rules, $messages)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $this->validator->getErrors()
            ]);
        }
        
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        
        $updated = $this->studentModel->update($studentId, [
            'password' => $hashedPassword,
            'updated_at' => date('Y-m-d H:i:s')
        ]);
        
        if ($updated) {
            log_message('info', 'Password setup completed for student ID: ' . $studentId);
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Password setup completed successfully!'
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to setup password. Please try again.'
            ]);
        }
    }
    
    /**
     * Google OAuth redirect (for simple login link)
     */
    public function googleAuth()
    {
        // This method redirects to the Firebase/Google OAuth flow
        // For the optimized login page, this just redirects to the main login
        // where the JavaScript handles the actual Google authentication
        helper('dynamic_url');
        return redirect()->to(dynamic_site_url('login'))
            ->with('info', 'Please use the "Continue with Google" button to sign in.');
    }
    
    /**
     * Check if email is a student email (@my.cspc.edu.ph only)
     * @param string $email
     * @return bool
     */
    private function isStudentEmail($email)
    {
        if (empty($email)) {
            return false;
        }
        $email = strtolower(trim($email));
        return substr($email, -15) === '@my.cspc.edu.ph';
    }
    
    /**
     * Get user type based on email domain
     * @param string $email
     * @return string 'student', 'employee', or 'visitor'
     */
    private function getUserType($email)
    {
        if (empty($email)) {
            return 'visitor';
        }
        
        $email = strtolower(trim($email));
        
        if (substr($email, -15) === '@my.cspc.edu.ph') {
            return 'student';
        } elseif (substr($email, -13) === '@cspc.edu.ph') {
            return 'employee';
        } else {
            return 'visitor';
        }
    }
    public function setupStudentId()
    {
        if (!$this->session->get('student_logged_in')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Not authenticated'
            ]);
        }
        
        $studentId = $this->session->get('student_id');
        $student = $this->studentModel->find($studentId);
        
        // Check if user has student email (@my.cspc.edu.ph only, not @cspc.edu.ph employees)
        if (!$this->isStudentEmail($student['email'])) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Student ID setup is only available for student email addresses (@my.cspc.edu.ph).'
            ]);
        }
        
        // Only allow student ID setup if no student ID exists
        if (!empty($student['student_id_number'])) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Student ID already exists.'
            ]);
        }
        
        $rules = [
            'student_id_number' => 'required|exact_length[9]|numeric|is_unique[student_profiles.student_id_number]'
        ];
        
        $messages = [
            'student_id_number' => [
                'required' => 'Student ID Number is required.',
                'exact_length' => 'Student ID must be exactly 9 digits.',
                'numeric' => 'Student ID must contain only numbers.',
                'is_unique' => 'This Student ID is already registered.'
            ]
        ];
        
        $data = json_decode($this->request->getBody(), true);
        
        if (!$this->validateData($data, $rules, $messages)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $this->validator->getErrors()
            ]);
        }
        
        $updated = $this->studentModel->update($studentId, [
            'student_id_number' => $data['student_id_number'],
            'updated_at' => date('Y-m-d H:i:s')
        ]);
        
        if ($updated) {
            // Update session data
            $this->session->set('student_id_number', $data['student_id_number']);
            
            log_message('info', 'Student ID setup completed for student ID: ' . $studentId);
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Student ID setup completed successfully!'
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to setup Student ID. Please try again.'
            ]);
        }
    }

    /**
     * Show student login page
     */
    public function studentLogin()
    {
        // If already logged in as student, redirect to homepage
        if ($this->sessionManager->isUserLoggedIn('student')) {
            helper('dynamic_url');
            return redirect()->to(dynamic_site_url('student/dashboard'));
        }
        
        return view('auth/student/login');
    }

    /**
     * Handle student login attempts
     */
    public function attemptStudentLogin()
    {
        // Set CORS headers for AJAX requests
        $this->setCorsHeaders();
        
        $validation = \Config\Services::validation();
        $isAjax = $this->request->isAJAX();
        
        log_message('info', '[STUDENT_LOGIN] Request received - IsAjax: ' . ($isAjax ? 'true' : 'false'));
        log_message('info', '[STUDENT_LOGIN] Request URI: ' . $this->request->getUri());
        log_message('info', '[STUDENT_LOGIN] Request method: ' . $this->request->getMethod());
        log_message('info', '[STUDENT_LOGIN] Origin: ' . $this->request->getHeaderLine('Origin'));
        
        // Validation rules for student login
        $validation->setRules([
            'email' => 'required|valid_email',
            'password' => 'required|min_length[6]'
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validation->getErrors()
                ]);
            }
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        $email = $this->request->getPost('email');
        $password = $this->request->getPost('password');

        // Check if student exists with email
        $authModel = new \App\Models\StudentAuthModel();
        $authStudent = $authModel->findByEmail($email);
        
        log_message('info', "[STUDENT LOGIN] Looking up student with email: {$email}");
        
        if (!$authStudent) {
            log_message('error', "[STUDENT LOGIN] No student found for email: {$email}");
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Invalid email or password.'
                ]);
            }
            return redirect()->back()->withInput()->with('error', 'Invalid email or password.');
        }
        
        // Get complete student data
        $student = $this->studentModel->find($authStudent['id']);
        if (!$student) {
            $student = $authStudent;
        }
        
        // Ensure we use the exact email from the database
        $student['email'] = $authStudent['email'];
        
        log_message('info', "[STUDENT LOGIN] Using student data with ID: {$student['id']}, Email: {$student['email']}");

        // Status check removed - database column no longer exists

        // Check if user has a password set
        if (empty($student['password'])) {
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'This account uses Google sign-in. Please use the Google sign-in button.'
                ]);
            }
            return redirect()->back()->withInput()->with('error', 'This account uses Google sign-in. Please use the Google sign-in button.');
        }

        // Verify password
        if (!password_verify($password, $student['password'])) {
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Invalid email or password.'
                ]);
            }
            return redirect()->back()->withInput()->with('error', 'Invalid email or password.');
        }

        // Login successful - create session
        if ($isAjax) {
            // CLEANUP: Auto-delete all verification codes for this user after successful login
            try {
                $this->verificationModel->deleteAllCodesForUser($student['id']);
                $this->verificationModel->deleteAllCodesForEmail($student['email']);
                log_message('info', "Auto-deleted verification codes for user ID: {$student['id']}, email: {$student['email']}");
            } catch (\Exception $e) {
                log_message('warning', 'Failed to auto-delete verification codes: ' . $e->getMessage());
            }
            return $this->createStudentSessionAjax($student);
        } else {
            // CLEANUP: Auto-delete all verification codes for this user after successful login
            try {
                $this->verificationModel->deleteAllCodesForUser($student['id']);
                $this->verificationModel->deleteAllCodesForEmail($student['email']);
                log_message('info', "Auto-deleted verification codes for user ID: {$student['id']}, email: {$student['email']}");
            } catch (\Exception $e) {
                log_message('warning', 'Failed to auto-delete verification codes: ' . $e->getMessage());
            }
            return $this->createUserSession($student, 'student_password');
        }
    }

    /**
     * Create student session for AJAX requests
     */
    private function createStudentSessionAjax(array $student)
    {
        helper('dynamic_url');
        helper('photo');

        // Generate session token for additional security
        $sessionToken = bin2hex(random_bytes(32));
        cache()->save('session_token_' . $student['id'], $sessionToken, 3600 * 24); // 24 hour TTL

        // Prepare session data with cached photo prioritization
        // VERIFY the photo file actually exists before using it
        $studentPhoto = $student['photo'] ?? null;
        if ($studentPhoto) {
            $photoPath = WRITEPATH . 'profile_photos/' . $studentPhoto;
            if (!file_exists($photoPath)) {
                log_message('warning', '[STUDENT_SESSION_AJAX] Photo file missing: ' . $studentPhoto);
                $studentPhoto = null;
            }
        }
        
        $finalPhotoUrl = $studentPhoto ? base_url('profile-photo/' . $studentPhoto) : generateAvatar($student['name'], $student['email'], 150);
        
        $sessionData = [
            'user' => $student,
            'logged_in' => true,
            'id' => $student['id'],
            'name' => $student['name'],
            'email' => $student['email'],
            'photo' => $studentPhoto, // Use verified photo filename
            'photo_url' => $finalPhotoUrl,
            'google_photo' => $finalPhotoUrl,
            'created_at' => $student['created_at'],
            'id_number' => $student['student_id_number'] ?? null,
            'phone' => $student['phone'] ?? null,
            'program' => $student['program'] ?? null,
            'college' => $student['college'] ?? null,
            'address' => $student['address'] ?? null,
            'google_id' => $student['google_id'] ?? null,
            'session_token' => $sessionToken,
            'login_timestamp' => time(),
            'security_level' => $student['security_level'] ?? 1,
            'email_verified' => $student['email_verified'] ?? 0,
            // CRITICAL: Password setup status - determines if password modal shows
            'has_password' => !empty($student['password']),
            'needs_password_setup' => empty($student['password']),
            // Student ID setup status (only required for @my.cspc.edu.ph emails)
            'needs_student_id_setup' => empty($student['student_id_number']) && empty($student['student_id_office_pending_at']) && $this->isStudentEmail($student['email'])
        ];
        
        // Set student session using SessionManager
        $this->sessionManager->setUserSession('student', $sessionData);
        
        // Log login activity
        try {
            $this->activityLogger->logLogin($student['id'], 'student_password');
        } catch (\Exception $e) {
            log_message('error', 'Failed to log login activity: ' . $e->getMessage());
        }

        // Update last login
        $this->studentModel->update($student['id'], [
            'last_login' => date('Y-m-d H:i:s'),
            'last_login_ip' => $this->request->getIPAddress()
        ]);

        log_message('info', 'Student login successful: ' . $student['email']);

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Login successful!',
            'redirect' => dynamic_site_url('student/dashboard')
        ]);
    }

    public function index()
    {
        helper('dynamic_url');
        return redirect()->to(dynamic_site_url('login'));
    }

    public function login()
    {
        // Check for existing sessions with minimal information disclosure
        $activeSessions = $this->sessionManager->getActiveSessions();
        $conflictWarning = null;
        
        if (!empty($activeSessions)) {
            $sessionTypes = array_keys($activeSessions);
            
            // SECURITY: Only provide minimal session type information
            // Do not expose sensitive session data to prevent information disclosure
            $conflictWarning = [
                'message' => 'You have active sessions as: ' . implode(', ', $sessionTypes),
                'count' => count($sessionTypes),
                'types' => $sessionTypes
                // Removed 'sessions' => $activeSessions to prevent data leakage
            ];
            
            log_message('warning', '[SESSION_CONFLICT] User with active sessions accessing login page');
            log_message('warning', '[SESSION_CONFLICT] Active session types: ' . implode(', ', $sessionTypes));
        }
        
        // Keep the sign-in form accessible when an existing student session is present.
        // A visit to /login must not bounce through Home into the dashboard.
        return $this->response
            ->setHeader('Cache-Control', 'private, no-store, no-cache, must-revalidate')
            ->setHeader('Pragma', 'no-cache')
            ->setHeader('Expires', '0')
            ->setBody(view('auth/login_optimized', [
                'conflict_warning' => $conflictWarning
            ]));
    }

    /**
     * Handle traditional email/password login
     */
    public function attemptEmailLogin()
    {
        // Set CORS headers for AJAX requests
        $this->setCorsHeaders();
        
        $validation = \Config\Services::validation();
        
        $loginMethod = $this->request->getPost('login_method') ?? 'email_verification';
        $isAjax = $this->request->isAJAX();
        
        // CRITICAL: Always return JSON for AJAX requests - no redirects
        log_message('info', '[ATTEMPT_EMAIL_LOGIN] Request received - IsAjax: ' . ($isAjax ? 'true' : 'false'));
        log_message('info', '[ATTEMPT_EMAIL_LOGIN] Login method: ' . $loginMethod);
        log_message('info', '[ATTEMPT_EMAIL_LOGIN] Request URI: ' . $this->request->getUri());
        log_message('info', '[ATTEMPT_EMAIL_LOGIN] Request method: ' . $this->request->getMethod());
        log_message('info', '[ATTEMPT_EMAIL_LOGIN] Origin: ' . $this->request->getHeaderLine('Origin'));
        
        if ($loginMethod === 'traditional') {
            // Traditional password login validation
            $validation->setRules([
                'email' => 'required|valid_email',
                'password' => 'required|min_length[6]'
            ]);
        } else {
            // Email verification login validation
            $validation->setRules([
                'email' => 'required|valid_email'
            ]);
        }

        if (!$validation->withRequest($this->request)->run()) {
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validation->getErrors()
                ]);
            }
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        $email = $this->request->getPost('email');
        $password = $this->request->getPost('password');

        // Check if student exists with email - use StudentAuthModel directly for correct ID
        $authModel = new \App\Models\StudentAuthModel();
        $authStudent = $authModel->findByEmail($email);
        
        // Enhanced debugging for student lookup
        log_message('info', "[LOGIN ATTEMPT] Looking up student with email: {$email}");
        log_message('info', "[LOGIN ATTEMPT] Found auth student: " . json_encode($authStudent));
        log_message('info', "[LOGIN ATTEMPT] Login method: {$loginMethod}");
        
        // SMART LOGIN LOGIC: Handle unregistered emails differently based on login method
        if (!$authStudent) {
            log_message('info', "[LOGIN ATTEMPT] No student found for email: {$email}, method: {$loginMethod}");
            
            if ($loginMethod === 'email_verification') {
                // EMAIL CODE LOGIN: Allow unregistered users - they will be registered during email verification
                log_message('info', "[LOGIN ATTEMPT] Email code login - allowing unregistered email: {$email}");
                return $this->handleEmailVerificationLoginForNewUser($email, $isAjax);
            } else {
                // PASSWORD LOGIN: Only allow registered users
                log_message('error', "[LOGIN ATTEMPT] Password login - rejecting unregistered email: {$email}");
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Invalid email or password.'
                    ]);
                }
                return redirect()->back()->withInput()->with('error', 'Invalid email or password.');
            }
        }
        
        // Get complete student data using the correct ID
        $student = $this->studentModel->find($authStudent['id']);
        if (!$student) {
            // Fallback to auth data if profile doesn't exist
            $student = $authStudent;
        }
        
        // IMPORTANT: Ensure we always use the exact email from the database for consistency
        $student['email'] = $authStudent['email'];
        
        log_message('info', "[LOGIN ATTEMPT] Using student data with ID: {$student['id']}, Email: {$student['email']}");

        // Status check removed - database column no longer exists

        // Handle different login methods for EXISTING users
        if ($loginMethod === 'email_verification') {
            return $this->handleEmailVerificationLogin($student, $isAjax);
        } else {
            return $this->handleTraditionalLogin($student, $password, $isAjax);
        }
    }

    /**
     * Handle traditional email/password login
     */
    private function handleTraditionalLogin(array $student, string $password, bool $isAjax = false)
    {
        // Check if user has a password set (Google OAuth users might not have one)
        if (empty($student['password'])) {
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'This account uses Google sign-in. Please use the Google sign-in button.'
                ]);
            }
            return redirect()->back()->withInput()->with('error', 'This account uses Google sign-in. Please use the Google sign-in button.');
        }

        // Verify password
        if (!password_verify($password, $student['password'])) {
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Invalid email or password.'
                ]);
            }
            return redirect()->back()->withInput()->with('error', 'Invalid email or password.');
        }

        // Login successful - create session
        if ($isAjax) {
            // CLEANUP: Auto-delete all verification codes for this user after successful login
            try {
                $this->verificationModel->deleteAllCodesForUser($student['id']);
                $this->verificationModel->deleteAllCodesForEmail($student['email']);
                log_message('info', "Auto-deleted verification codes for user ID: {$student['id']}, email: {$student['email']}");
            } catch (\Exception $e) {
                log_message('warning', 'Failed to auto-delete verification codes: ' . $e->getMessage());
            }
            return $this->createUserSessionAjax($student, 'traditional');
        } else {
            // CLEANUP: Auto-delete all verification codes for this user after successful login
            try {
                $this->verificationModel->deleteAllCodesForUser($student['id']);
                $this->verificationModel->deleteAllCodesForEmail($student['email']);
                log_message('info', "Auto-deleted verification codes for user ID: {$student['id']}, email: {$student['email']}");
            } catch (\Exception $e) {
                log_message('warning', 'Failed to auto-delete verification codes: ' . $e->getMessage());
            }
            return $this->createUserSession($student, 'traditional');
        }
    }

    /**
     * Handle email verification code login for NEW (unregistered) users
     */
    private function handleEmailVerificationLoginForNewUser(string $email, bool $isAjax = false)
    {
        log_message('info', "[EMAIL VERIFICATION NEW USER] Processing first-time login for: {$email}");
        
        // Check rate limiting for new user emails
        if ($this->verificationModel->isRateLimited($email)) {
            log_message('warning', "[EMAIL VERIFICATION NEW USER] Rate limited for email: {$email}");
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Too many verification attempts. Please try again in 1 hour.'
                ]);
            }
            return redirect()->back()->withInput()->with('error', 'Too many verification attempts. Please try again in 1 hour.');
        }

        // Create a temporary student record for new users
        $tempStudentData = [
            'google_id' => null, // NULL for email registrations
            'email' => $email,
            'name' => explode('@', $email)[0], // Use email username as temporary name
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
            'email_verified' => 0,
            'auth_provider' => 'email_code_first_time'
        ];
        
        log_message('info', "[EMAIL VERIFICATION NEW USER] Attempting to create student record with data: " . json_encode($tempStudentData));
        
        // Insert new user record with enhanced error handling
        try {
            $newStudentId = $this->studentModel->insert($tempStudentData, true);
            
            if (!$newStudentId) {
                $errors = $this->studentModel->errors();
                log_message('error', "[EMAIL VERIFICATION NEW USER] Student model insert failed. Errors: " . json_encode($errors));
                
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Failed to create account. Please try again.'
                    ]);
                }
                return redirect()->back()->withInput()->with('error', 'Failed to create account. Please try again.');
            }
            
            log_message('info', "[EMAIL VERIFICATION NEW USER] Successfully created student record with ID: {$newStudentId} for email: {$email}");
            
        } catch (\Exception $e) {
            log_message('error', "[EMAIL VERIFICATION NEW USER] Exception during student creation: " . $e->getMessage());
            log_message('error', "[EMAIL VERIFICATION NEW USER] Exception stack trace: " . $e->getTraceAsString());
            
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to process registration. Please try again.'
                ]);
            }
            return redirect()->back()->withInput()->with('error', 'Failed to process registration. Please try again.');
        }
        
        // Generate and send verification code for the new user
        try {
            log_message('info', "[EMAIL VERIFICATION NEW USER] Generating verification code for user ID: {$newStudentId}, email: {$email}");
            $verificationCode = $this->verificationModel->generateVerificationCode($newStudentId, $email);
            
            if (!$verificationCode) {
                log_message('error', "[EMAIL VERIFICATION NEW USER] Failed to generate verification code for user ID: {$newStudentId}");
                // Clean up the student record
                $this->studentModel->update($newStudentId, ['status' => 'inactive']);
                
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Failed to generate verification code. Please try again.'
                    ]);
                }
                return redirect()->back()->withInput()->with('error', 'Failed to generate verification code. Please try again.');
            }
            
            log_message('info', "[EMAIL VERIFICATION NEW USER] Generated verification code successfully for user ID: {$newStudentId}");
            
        } catch (\Exception $e) {
            log_message('error', "[EMAIL VERIFICATION NEW USER] Exception during verification code generation: " . $e->getMessage());
            // Clean up the student record
            $this->studentModel->update($newStudentId, ['status' => 'inactive']);
            
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to generate verification code. Please try again.'
                ]);
            }
            return redirect()->back()->withInput()->with('error', 'Failed to generate verification code. Please try again.');
        }
        
        // Send verification email
        try {
            log_message('info', "[EMAIL VERIFICATION NEW USER] Sending verification email to: {$email}");
            
            $emailSent = $this->emailService->sendVerificationCode(
                $email, 
                $tempStudentData['name'], 
                $verificationCode
            );

            if (!$emailSent) {
                log_message('error', "[EMAIL VERIFICATION NEW USER] Failed to send verification email to: {$email}");
                // If email sending fails, delete the temporary record
                $this->studentModel->delete($newStudentId);
                
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Failed to send verification code. Please try again or contact support.'
                    ]);
                }
                return redirect()->back()->withInput()->with('error', 'Failed to send verification code. Please try again or contact support.');
            }
            
            log_message('info', "[EMAIL VERIFICATION NEW USER] Verification email sent successfully to: {$email}");
            
        } catch (\Exception $e) {
            log_message('error', "[EMAIL VERIFICATION NEW USER] Exception during email sending: " . $e->getMessage());
            // Clean up the student record
            $this->studentModel->delete($newStudentId);
            
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to send verification code. Please try again or contact support.'
                ]);
            }
            return redirect()->back()->withInput()->with('error', 'Failed to send verification code. Please try again or contact support.');
        }

        // Store user ID and email in session for verification step - WITH ENHANCED DEBUGGING
        try {
            log_message('info', "[EMAIL VERIFICATION NEW USER] Setting session data - User ID: {$newStudentId}, Email: {$email}");
            
            $this->session->setTempdata('verification_user_id', $newStudentId, 600); // 10 minutes  
            $this->session->setTempdata('verification_email', $email, 600);
            $this->session->setTempdata('new_user_registration', true, 600); // Flag for new user
            
            // Verify session data was stored correctly
            $storedUserId = $this->session->getTempdata('verification_user_id');
            $storedEmail = $this->session->getTempdata('verification_email');
            $storedNewUserFlag = $this->session->getTempdata('new_user_registration');
            
            log_message('info', "[EMAIL VERIFICATION NEW USER] Session verification - Stored User ID: {$storedUserId}, Stored Email: {$storedEmail}, New User Flag: " . ($storedNewUserFlag ? 'true' : 'false'));
            
            if (!$storedUserId || !$storedEmail) {
                log_message('error', "[EMAIL VERIFICATION NEW USER] Session storage failed - User ID: {$storedUserId}, Email: {$storedEmail}");
                
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Session error. Please try again.'
                    ]);
                }
                return redirect()->back()->withInput()->with('error', 'Session error. Please try again.');
            }
            
        } catch (\Exception $e) {
            log_message('error', "[EMAIL VERIFICATION NEW USER] Session handling exception: " . $e->getMessage());
            
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Session error. Please try again.'
                ]);
            }
            return redirect()->back()->withInput()->with('error', 'Session error. Please try again.');
        }
        
        log_message('info', "[EMAIL VERIFICATION NEW USER] Process completed successfully - redirecting to verification page for: {$email}");

        if ($isAjax) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Welcome! A verification code has been sent to your email. Please check your inbox to complete registration.',
                'redirect' => base_url('verify-email-code'),
                'new_user' => true
            ]);
        }
        
        return redirect()->to(base_url('verify-email-code'))->with('success', 'Welcome! A verification code has been sent to your email. Please check your inbox to complete registration.');
    }

    /**
     * Handle email verification code login
     */
    private function handleEmailVerificationLogin(array $student, bool $isAjax = false)
    {
        // Check rate limiting
        if ($this->verificationModel->isRateLimited($student['email'])) {
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Too many verification attempts. Please try again in 1 hour.'
                ]);
            }
            return redirect()->back()->withInput()->with('error', 'Too many verification attempts. Please try again in 1 hour.');
        }

        // Enhanced debugging for session storage
        log_message('info', "[EMAIL VERIFICATION] Storing session for User ID: {$student['id']}, Email: {$student['email']}");
        
        // Generate and send verification code
        $verificationCode = $this->verificationModel->generateVerificationCode($student['id'], $student['email']);
        
        $emailSent = $this->emailService->sendVerificationCode(
            $student['email'], 
            $student['name'], 
            $verificationCode
        );

        if (!$emailSent) {
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to send verification code. Please try again or contact support.'
                ]);
            }
            return redirect()->back()->withInput()->with('error', 'Failed to send verification code. Please try again or contact support.');
        }

        // Store CORRECT user ID in session for verification step
        $this->session->setTempdata('verification_user_id', $student['id'], 600); // 10 minutes  
        $this->session->setTempdata('verification_email', $student['email'], 600);
        
        // Additional debugging to confirm what was stored
        $storedUserId = $this->session->getTempdata('verification_user_id');
        $storedEmail = $this->session->getTempdata('verification_email');
        log_message('info', "[EMAIL VERIFICATION] Confirmed session storage - User ID: {$storedUserId}, Email: {$storedEmail}");

        if ($isAjax) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Verification code sent to your email. Please check your inbox.',
                'redirect' => base_url('verify-email-code')
            ]);
        }
        
        return redirect()->to(base_url('verify-email-code'))->with('success', 'Verification code sent to your email. Please check your inbox.');
    }

    /**
     * Show verification code input page
     */
    public function showVerifyEmailCode()
    {
        $userId = $this->session->getTempdata('verification_user_id');
        $email = $this->session->getTempdata('verification_email');
        $isNewUser = $this->session->getTempdata('new_user_registration') ?? false;
        
        // Enhanced debugging for session data
        log_message('info', "Show verification page - Session User ID: {$userId}, Session Email: {$email}, New User: " . ($isNewUser ? 'true' : 'false'));
        
        if (!$userId || !$email) {
            log_message('error', 'Verification session missing - User ID or Email not found in session');
            return redirect()->to(base_url('login'))->with('error', 'Verification session expired. Please try again.');
        }

        return view('auth/verify_email_code', [
            'email' => $email,
            'debug_user_id' => $userId, // Add for debugging
            'is_new_user' => $isNewUser,
            'page_title' => $isNewUser ? 'Complete Registration' : 'Email Verification',
            'page_subtitle' => $isNewUser ? 
                'Enter the verification code to complete your account setup' : 
                'Enter the verification code sent to your email'
        ]);
    }

    /**
     * Verify the email code
     */
    public function verifyEmailCode()
    {
        $validation = \Config\Services::validation();
        
        $validation->setRules([
            'verification_code' => 'required|exact_length[6]|numeric'
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            return redirect()->to('/verify-email-code')->withInput()->with('errors', $validation->getErrors());
        }

        $userId = $this->session->getTempdata('verification_user_id');
        $verificationCode = $this->request->getPost('verification_code');
        $isNewUser = $this->session->getTempdata('new_user_registration') ?? false;
        
        // Enhanced debugging
        log_message('info', "Email verification attempt - User ID: {$userId}, Code: {$verificationCode}, New User: " . ($isNewUser ? 'true' : 'false'));
        
        if (!$userId) {
            log_message('error', 'Verification session expired - no user ID in session');
            return redirect()->to(base_url('login'))->with('error', 'Verification session expired. Please try again.');
        }

        // Verify the code
        $codeValid = $this->verificationModel->verifyCode($userId, $verificationCode);
        log_message('info', "Code verification result: " . ($codeValid ? 'SUCCESS' : 'FAILED'));
        
        if ($codeValid) {
            // Get user data and create session
            $student = $this->studentModel->find($userId);
            
            if (!$student) {
                log_message('error', "Student not found after successful verification for user ID: {$userId}");
                return redirect()->to(base_url('login'))->with('error', 'User not found. Please try again.');
            }
            
            // HANDLE NEW USER REGISTRATION COMPLETION
            if ($isNewUser) {
                // Activate the new user account
                $updateData = [
                    'email_verified' => 1,
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                
                $this->studentModel->update($userId, $updateData);
                
                // Refresh student data after update
                $student = $this->studentModel->find($userId);
                
                log_message('info', "New user registration completed successfully for email: {$student['email']}");
            }
            
            // CLEANUP: Auto-delete all verification codes for this user after successful login
            try {
                $this->verificationModel->deleteAllCodesForUser($userId);
                $this->verificationModel->deleteAllCodesForEmail($student['email']);
                log_message('info', "Auto-deleted verification codes for user ID: {$userId}, email: {$student['email']}");
            } catch (\Exception $e) {
                log_message('warning', 'Failed to auto-delete verification codes: ' . $e->getMessage());
            }
            
            // Clear verification session data
            $this->session->removeTempdata('verification_user_id');
            $this->session->removeTempdata('verification_email');
            $this->session->removeTempdata('new_user_registration');
            
            // Login successful - create session with appropriate method
            $loginMethod = $isNewUser ? 'email_verification_registration' : 'email_verification';
            log_message('info', "Creating user session for successful email verification: {$student['email']}, method: {$loginMethod}");
            
            // Add welcome message for new users
            $welcomeMessage = $isNewUser ? 
                'Welcome to ProdAxsys! Your account has been created successfully.' : 
                'Welcome back, ' . $student['name'] . '!';
            
            return $this->createUserSession($student, $loginMethod)->with('success', $welcomeMessage);
        } else {
            log_message('warning', "Failed email verification attempt for user ID: {$userId}, code: {$verificationCode}");
            return redirect()->to('/verify-email-code')->with('error', 'Invalid or expired verification code.');
        }
    }

    /**
     * Resend verification code
     */
    public function resendEmailCode()
    {
        $userId = $this->session->getTempdata('verification_user_id');
        $email = $this->session->getTempdata('verification_email');
        $isNewUser = $this->session->getTempdata('new_user_registration') ?? false;
        $isAjax = $this->request->isAJAX();
        
        // Enhanced debugging for resend
        log_message('info', "Resend request - Session User ID: {$userId}, Session Email: {$email}, New User: " . ($isNewUser ? 'true' : 'false') . ", IsAjax: " . ($isAjax ? 'true' : 'false'));
        
        if (!$userId || !$email) {
            log_message('error', 'Resend failed - missing session data');
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Verification session expired. Please try again.'
                ]);
            }
            return redirect()->to(base_url('login'))->with('error', 'Verification session expired. Please try again.');
        }

        // Check rate limiting - allow resend after 2 minutes (120 seconds)
        try {
            if ($this->verificationModel->isRateLimited($email, 3, 2)) { // 3 attempts in 2 minutes
                log_message('warning', "Rate limited resend attempt for email: {$email}");
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Please wait 2 minutes before requesting another code.'
                    ]);
                }
                return redirect()->back()->with('error', 'Please wait 2 minutes before requesting another code.');
            }
        } catch (\Exception $e) {
            log_message('error', 'Rate limiting check failed in resend: ' . $e->getMessage());
            // Continue without rate limiting on error
        }

        $student = $this->studentModel->find($userId);
        
        if (!$student) {
            log_message('error', "Student not found for resend - User ID: {$userId}");
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'User not found. Please start over.'
                ]);
            }
            return redirect()->to(base_url('login'))->with('error', 'User not found. Please start over.');
        }
        
        // Generate and send new verification code
        try {
            $verificationCode = $this->verificationModel->generateVerificationCode($userId, $email);
            
            // Use appropriate email service based on user type
            $emailSent = $this->emailService->sendVerificationCode(
                $email, 
                $student['name'], 
                $verificationCode
            );

            if ($emailSent) {
                log_message('info', "Resend successful - New code sent to: {$email} (New User: " . ($isNewUser ? 'true' : 'false') . ")");
                
                $message = $isNewUser ? 
                    'New verification code sent! Please check your email to complete registration.' : 
                    'New verification code sent to your email.';
                
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => true,
                        'message' => $message
                    ]);
                }
                return redirect()->back()->with('success', $message);
            } else {
                log_message('error', "Email sending failed for resend to: {$email}");
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Failed to send verification code. Please try again.'
                    ]);
                }
                return redirect()->back()->with('error', 'Failed to send verification code. Please try again.');
            }
        } catch (\Exception $e) {
            log_message('error', 'Resend verification code failed: ' . $e->getMessage());
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to send verification code. Please try again.'
                ]);
            }
            return redirect()->back()->with('error', 'Failed to send verification code. Please try again.');
        }
    }

    /**
     * Create user session for AJAX requests (returns JSON instead of redirect)
     */
    private function createUserSessionAjax(array $student, string $loginMethod = 'password')
    {
        helper('dynamic_url');
        helper('photo');

        // Generate session token for additional security
        $sessionToken = bin2hex(random_bytes(32));
        cache()->save('session_token_' . $student['id'], $sessionToken, 3600 * 24); // 24 hour TTL

        // Prepare session data with cached photo prioritization
        // VERIFY the photo file actually exists before using it
        $studentPhoto = $student['photo'] ?? null;
        if ($studentPhoto) {
            $photoPath = WRITEPATH . 'profile_photos/' . $studentPhoto;
            if (!file_exists($photoPath)) {
                log_message('warning', '[SESSION_AJAX] Photo file missing: ' . $studentPhoto);
                $studentPhoto = null;
            }
        }
        
        $finalPhotoUrl = $studentPhoto ? base_url('profile-photo/' . $studentPhoto) : generateAvatar($student['name'], $student['email'], 150);
        
        $sessionData = [
            'user' => $student,
            'logged_in' => true,
            'id' => $student['id'],
            'name' => $student['name'],
            'email' => $student['email'],
            'photo' => $studentPhoto, // Use verified photo filename
            'photo_url' => $finalPhotoUrl,
            'google_photo' => $finalPhotoUrl,
            'created_at' => $student['created_at'],
            'id_number' => $student['student_id_number'] ?? null,
            'phone' => $student['phone'] ?? null,
            'program' => $student['program'] ?? null,
            'college' => $student['college'] ?? null,
            'address' => $student['address'] ?? null,
            'google_id' => $student['google_id'] ?? null,
            'session_token' => $sessionToken,
            'login_timestamp' => time(),
            'security_level' => $student['security_level'] ?? 1,
            'email_verified' => $student['email_verified'] ?? 0,
            // CRITICAL: Password setup status - determines if password modal shows
            'has_password' => !empty($student['password']),
            'needs_password_setup' => empty($student['password']),
            // Student ID setup status (only required for @my.cspc.edu.ph emails)
            'needs_student_id_setup' => empty($student['student_id_number']) && empty($student['student_id_office_pending_at']) && $this->isStudentEmail($student['email'])
        ];
        
        // Set student session using SessionManager
        $this->sessionManager->setUserSession('student', $sessionData);
        
        // Log login activity with proper method
        try {
            $this->activityLogger->logLogin($student['id'], $loginMethod);
        } catch (\Exception $e) {
            log_message('error', 'Failed to log login activity: ' . $e->getMessage());
        }

        // Update last login
        $this->studentModel->update($student['id'], [
            'last_login' => date('Y-m-d H:i:s'),
            'last_login_ip' => $this->request->getIPAddress()
        ]);

        log_message('info', 'User login successful via ' . $loginMethod . ': ' . $student['email']);

        // Return JSON response instead of redirect
        return $this->response->setJSON([
            'success' => true,
            'message' => 'Welcome back, ' . $student['name'] . '!',
            'redirect' => dynamic_site_url('')
        ]);
    }

    /**
     * Create user session after successful authentication
     */
    private function createUserSession(array $student, string $loginMethod = 'password')
    {
        helper('dynamic_url');
        helper('photo');

        // Generate session token for additional security
        $sessionToken = bin2hex(random_bytes(32));
        cache()->save('session_token_' . $student['id'], $sessionToken, 3600 * 24); // 24 hour TTL

        // Prepare session data with cached photo prioritization
        // VERIFY the photo file actually exists before using it
        $studentPhoto = $student['photo'] ?? null;
        if ($studentPhoto) {
            $photoPath = WRITEPATH . 'profile_photos/' . $studentPhoto;
            if (!file_exists($photoPath)) {
                log_message('warning', '[SESSION] Photo file missing: ' . $studentPhoto);
                $studentPhoto = null;
            }
        }
        
        $finalPhotoUrl = $studentPhoto ? base_url('profile-photo/' . $studentPhoto) : generateAvatar($student['name'], $student['email'], 150);
        
        $sessionData = [
            'user' => $student,
            'logged_in' => true,
            'id' => $student['id'],
            'name' => $student['name'],
            'email' => $student['email'],
            'photo' => $studentPhoto, // Use verified photo filename
            'photo_url' => $finalPhotoUrl,
            'google_photo' => $finalPhotoUrl,
            'created_at' => $student['created_at'],
            'id_number' => $student['student_id_number'] ?? null,
            'phone' => $student['phone'] ?? null,
            'program' => $student['program'] ?? null,
            'college' => $student['college'] ?? null,
            'address' => $student['address'] ?? null,
            'google_id' => $student['google_id'] ?? null,
            'session_token' => $sessionToken,
            'login_timestamp' => time(),
            'security_level' => $student['security_level'] ?? 1,
            'email_verified' => $student['email_verified'] ?? 0,
            // CRITICAL: Password setup status - determines if password modal shows
            'has_password' => !empty($student['password']),
            'needs_password_setup' => empty($student['password']),
            // Student ID setup status (only required for @my.cspc.edu.ph emails)
            'needs_student_id_setup' => empty($student['student_id_number']) && empty($student['student_id_office_pending_at']) && $this->isStudentEmail($student['email'])
        ];
        
        // Set student session using SessionManager
        $this->sessionManager->setUserSession('student', $sessionData);
        
        // Log login activity with proper method
        try {
            $this->activityLogger->logLogin($student['id'], $loginMethod);
        } catch (\Exception $e) {
            log_message('error', 'Failed to log login activity: ' . $e->getMessage());
        }

        // Update last login
        $this->studentModel->update($student['id'], [
            'last_login' => date('Y-m-d H:i:s'),
            'last_login_ip' => $this->request->getIPAddress()
        ]);

        log_message('info', 'User login successful via ' . $loginMethod . ': ' . $student['email']);

        return redirect()->to(dynamic_site_url(''))->with('success', 'Welcome back, ' . $student['name'] . '!');
    }

    public function authenticate()
    {
        // This is for traditional student login only
        // Admin has separate authentication
        $role = $this->request->getPost('role');
        helper('dynamic_url');

        if ($role == 'admin') {
            return redirect()->to(dynamic_site_url('admin/login'));
        } elseif ($role == 'cashier') {
            return redirect()->to(dynamic_site_url('cashier/dashboard'));
        } else {
            return redirect()->to(dynamic_site_url(''));
        }
    }

    public function firebaseAuth()
    {
        helper('dynamic_url');
        
        try {
            // OPTIMIZED: Performance tracking start
            $startTime = microtime(true);
            
            // Get raw body and decode JSON
            $rawBody = $this->request->getBody();
            log_message('info', '[OPTIMIZED_AUTH] Firebase Auth - Raw body received');
            
            $data = json_decode($rawBody);
            if (json_last_error() !== JSON_ERROR_NONE) {
                log_message('error', 'JSON decode error: ' . json_last_error_msg());
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Invalid JSON data: ' . json_last_error_msg()
                ]);
            }
            
            if (!$data || !isset($data->email) || !isset($data->uid)) {
                log_message('error', 'Invalid request data - missing email or uid');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Invalid request data - missing email or uid'
                ]);
            }
            
            log_message('info', '[OPTIMIZED_AUTH] Firebase Auth - Processing for email: ' . $data->email);
            
            // OPTIMIZED: Fast-track flag detection
            $isFastLogin = isset($data->fastLogin) && $data->fastLogin === true;
            if ($isFastLogin) {
                log_message('info', '[OPTIMIZED_AUTH] Fast login mode enabled');
            }
            
            // Enhanced security validations
            $authHeader = $this->request->getHeaderLine('Authorization');
            if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Missing or invalid authorization token'
                ]);
            }
        
            $idToken = substr($authHeader, 7); // Remove 'Bearer ' prefix
        
            // OPTIMIZED: Skip expensive validation for fast login if token is recent
            if (!$isFastLogin || !isset($data->authTime)) {
                // Validate token claims if provided
                if (isset($data->claims)) {
                    // Verify email verification claim
                    if (isset($data->claims->email_verified) && !$data->claims->email_verified) {
                        log_message('warning', 'Login attempt with unverified email: ' . $data->email);
                    }
                    
                    // Verify token issuer
                    if (isset($data->claims->iss) && $data->claims->iss !== 'https://securetoken.google.com/prodaxsys') {
                        return $this->response->setJSON([
                            'success' => false,
                            'message' => 'Invalid token issuer'
                        ]);
                    }
                }
            }
        
            // Rate limiting check (simple implementation)
            $clientIP = $this->request->getIPAddress();
            $rateKey = 'login_attempts_' . md5($clientIP);
            $attempts = cache($rateKey) ?? 0;
        
            if ($attempts > 10) { // Max 10 attempts per hour
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Too many login attempts. Please try again later.'
                ]);
            }
        
            // Increment attempt counter
            cache()->save($rateKey, $attempts + 1, 3600); // 1 hour TTL
        
            // Use displayName if available, fallback to email username
            $name = isset($data->displayName) ? $data->displayName : explode('@', $data->email)[0];

            // Check if student exists by Google ID first
            $student = $this->studentModel->findByGoogleId($data->uid);
            
            // ACCOUNT LINKING: If no Google ID match, check if user exists by email
            if (!$student) {
                $existingStudent = $this->studentModel->findByEmail($data->email);
                
                if ($existingStudent && empty($existingStudent['google_id'])) {
                    // Link Google ID to existing email account
                    $linkData = [
                        'google_id' => $data->uid,
                        'updated_at' => date('Y-m-d H:i:s')
                    ];
                    $this->studentModel->update($existingStudent['id'], $linkData);
                    
                    // Reload student with updated Google ID
                    $student = $this->studentModel->find($existingStudent['id']);
                    
                    log_message('info', '[ACCOUNT_LINKING] Linked Google ID to existing email account - Email: ' . $data->email . ', User ID: ' . $existingStudent['id'] . ', Google ID: ' . $data->uid);
                }
            }
        
            // ALWAYS cache Google photo immediately during login (no background queueing)
            // This ensures the profile photo is available immediately after login
            // Photo will only be re-cached after 7 days to avoid unnecessary processing
            helper('photo');
            $localPhotoPath = null;
            $localPhotoFilename = null;
            
            // Check if we have an existing cached photo that's still valid
            $existingPhotoValid = false;
            $needsRecache = false;
            
            if ($student && !empty($student['photo'])) {
                // Check if the cached photo file exists
                $photoPath = WRITEPATH . 'profile_photos/' . $student['photo'];
                if (file_exists($photoPath)) {
                    // Check if the photo is older than 7 days
                    $fileAge = time() - filemtime($photoPath);
                    $sevenDaysInSeconds = 7 * 24 * 60 * 60;
                    
                    if ($fileAge < $sevenDaysInSeconds) {
                        // Photo exists and is less than 7 days old - use it as-is
                        $localPhotoFilename = $student['photo'];
                        $localPhotoPath = $localPhotoFilename;
                        $existingPhotoValid = true;
                        log_message('info', '[OPTIMIZED_AUTH] Using existing cached photo (age: ' . round($fileAge / 86400, 1) . ' days): ' . $localPhotoFilename);
                    } else {
                        // Photo is older than 7 days - mark for re-cache
                        $needsRecache = true;
                        log_message('info', '[OPTIMIZED_AUTH] Cached photo is older than 7 days (age: ' . round($fileAge / 86400, 1) . ' days), will re-cache');
                    }
                } else {
                    log_message('warning', '[OPTIMIZED_AUTH] Cached photo file missing, will cache: ' . $student['photo']);
                }
            }
            
            // Cache the Google photo if: no valid photo exists OR photo needs re-caching (older than 7 days)
            if ((!$existingPhotoValid || $needsRecache) && isset($data->photoURL) && $data->photoURL) {
                log_message('info', '[OPTIMIZED_AUTH] Caching Google photo for: ' . $data->email . ($needsRecache ? ' (7-day refresh)' : ' (first time)'));
                $localPhotoFilename = cacheGooglePhoto($data->photoURL, $data->uid);
                if ($localPhotoFilename) {
                    $localPhotoPath = $localPhotoFilename;
                    log_message('info', '[OPTIMIZED_AUTH] Google photo cached successfully: ' . $localPhotoFilename);
                } else {
                    // If re-cache failed but we had an old photo, keep using the old one
                    if ($needsRecache && $student && !empty($student['photo'])) {
                        $localPhotoFilename = $student['photo'];
                        $localPhotoPath = $localPhotoFilename;
                        log_message('warning', '[OPTIMIZED_AUTH] Re-cache failed, keeping old photo: ' . $localPhotoFilename);
                    } else {
                        log_message('warning', '[OPTIMIZED_AUTH] Failed to cache Google photo for user: ' . $data->email);
                    }
                }
            }

            $studentData = [
                'google_id' => $data->uid,
                'name' => $name,
                'email' => $data->email,
                'google_photo' => isset($data->photoURL) ? $data->photoURL : null,
                'photo' => $localPhotoPath, // Local cached photo filename
                'google_photo_synced' => $localPhotoPath ? 1 : 0,
                'last_login' => date('Y-m-d H:i:s'),
                'last_login_ip' => $clientIP,
                'email_verified' => isset($data->emailVerified) ? ($data->emailVerified ? 1 : 0) : 0,
                'auth_provider' => isset($data->signInProvider) ? $data->signInProvider : 'google.com',
                'security_level' => $this->calculateSecurityLevel($data),
                'updated_at' => date('Y-m-d H:i:s')
            ];

            if ($student) {
                // Update student data - always include photo if we have one
                $updateData = [
                    'last_login' => date('Y-m-d H:i:s'),
                    'last_login_ip' => $clientIP
                ];
                
                // Update photo if we have a newly cached one
                if ($localPhotoPath) {
                    $updateData['photo'] = $localPhotoPath;
                    $updateData['google_photo'] = isset($data->photoURL) ? $data->photoURL : null;
                    $updateData['google_photo_synced'] = 1;
                }
                
                // Update additional fields for non-fast login
                if (!$isFastLogin) {
                    $updateData['name'] = $name;
                    $updateData['email_verified'] = isset($data->emailVerified) ? ($data->emailVerified ? 1 : 0) : 0;
                    $updateData['auth_provider'] = isset($data->signInProvider) ? $data->signInProvider : 'google.com';
                    $updateData['security_level'] = $this->calculateSecurityLevel($data);
                    $updateData['updated_at'] = date('Y-m-d H:i:s');
                }
                
                $this->studentModel->update($student['id'], $updateData);
                log_message('info', '[OPTIMIZED_AUTH] Student update completed, photo: ' . ($localPhotoPath ?? 'none'));
                
                $studentId = $student['id'];
                
                // Log successful login
                log_message('info', '[OPTIMIZED_AUTH] User login successful: ' . $data->email . ' (ID: ' . $studentId . ')');
            } else {
                // Create new student
                $studentData['created_at'] = date('Y-m-d H:i:s');
                $studentId = $this->studentModel->insert($studentData, true);
                
                // Log new user registration
                log_message('info', '[OPTIMIZED_AUTH] New user registered: ' . $data->email . ' (ID: ' . $studentId . ')');
            }

            // Get updated student data - always fetch fresh data to ensure photo is correct
            $student = $this->studentModel->find($studentId);
            
            // DEFENSIVE: Ensure critical fields exist using Firebase data as fallback
            if (!isset($student['email']) || empty($student['email'])) {
                $student['email'] = $data->email;
            }
            if (!isset($student['name']) || empty($student['name'])) {
                $student['name'] = $name; // Use Firebase displayName or email username
            }
            if (!isset($student['security_level'])) {
                $student['security_level'] = $this->calculateSecurityLevel($data);
            }
            if (!isset($student['email_verified'])) {
                $student['email_verified'] = isset($data->emailVerified) ? ($data->emailVerified ? 1 : 0) : 0;
            }
            if (!isset($student['id'])) {
                $student['id'] = $studentId;
            }
            if (!isset($student['google_id'])) {
                $student['google_id'] = $data->uid;
            }

            // Generate session token for additional security
            $sessionToken = bin2hex(random_bytes(32));
            cache()->save('session_token_' . $studentId, $sessionToken, 3600 * 24); // 24 hour TTL

            // Prepare session data with cached photo prioritization - NEVER use direct Google URLs
            helper('photo');
            $studentPhoto = $student['photo'] ?? null;
            
            // CRITICAL: Verify the photo file actually exists before using it
            if ($studentPhoto) {
                $photoPath = WRITEPATH . 'profile_photos/' . $studentPhoto;
                if (!file_exists($photoPath)) {
                    log_message('warning', '[OPTIMIZED_AUTH] Session photo file missing, resetting: ' . $studentPhoto);
                    $studentPhoto = null;
                    
                    // Try to re-cache the photo one more time
                    if (isset($data->photoURL) && $data->photoURL) {
                        log_message('info', '[OPTIMIZED_AUTH] Attempting emergency photo re-cache');
                        $studentPhoto = cacheGooglePhoto($data->photoURL, $data->uid);
                        if ($studentPhoto) {
                            // Update the database with the new photo
                            $this->studentModel->update($studentId, [
                                'photo' => $studentPhoto,
                                'google_photo_synced' => 1
                            ]);
                            log_message('info', '[OPTIMIZED_AUTH] Emergency re-cache successful: ' . $studentPhoto);
                        }
                    }
                }
            }
            
            $finalPhotoUrl = $studentPhoto ? base_url('profile-photo/' . $studentPhoto) : generateAvatar($student['name'], $student['email'], 150);
        
            $sessionData = [
                'user' => $student,
                'logged_in' => true,
                'id' => $student['id'] ?? null,
                'name' => $student['name'] ?? '',
                'email' => $student['email'] ?? '',
                'photo' => $studentPhoto, // Use verified local cached photo filename
                'photo_url' => $finalPhotoUrl, // Always use cached or generated avatar
                'google_photo' => $finalPhotoUrl, // Override with cached version to avoid Google API calls
                'created_at' => $student['created_at'] ?? null, // User since date
                'id_number' => $student['student_id_number'] ?? null,
                'phone' => $student['phone'] ?? null,
                'program' => $student['program'] ?? null,
                'college' => $student['college'] ?? null,
                'address' => $student['address'] ?? null,
                'google_id' => $student['google_id'] ?? null,
                'session_token' => $sessionToken,
                'login_timestamp' => time(),
                'security_level' => $student['security_level'] ?? 1,
                'email_verified' => $student['email_verified'] ?? false,
                // CRITICAL: Password setup status - determines if password modal shows
                'has_password' => !empty($student['password']),
                'needs_password_setup' => empty($student['password']),
                // Student ID setup status (only required for @my.cspc.edu.ph emails)
                'needs_student_id_setup' => empty($student['student_id_number']) && empty($student['student_id_office_pending_at']) && $this->isStudentEmail($student['email'])
            ];
        
            // Set student session using SessionManager (this handles conflicts automatically)
            $this->sessionManager->setUserSession('student', $sessionData);
        
            // CLEANUP: Auto-delete all verification codes for this user after successful Google OAuth login
            try {
                $this->verificationModel->deleteAllCodesForUser($studentId);
                $this->verificationModel->deleteAllCodesForEmail($data->email); // Use Firebase email, not retrieved student data
                log_message('info', '[OPTIMIZED_AUTH] Auto-deleted verification codes for user ID: ' . $studentId . ', email: ' . $data->email);
            } catch (\Exception $e) {
                log_message('warning', '[OPTIMIZED_AUTH] Failed to auto-delete verification codes: ' . $e->getMessage());
            }
        
            // Clear rate limiting on successful login
            cache()->delete($rateKey);
        
            // OPTIMIZED: Background activity logging for fast login
            if ($isFastLogin) {
                // Queue activity logging in background
                $this->queueActivityLogging($studentId, 'google_fast');
            } else {
                // Standard activity logging
                try {
                    $this->activityLogger->logLogin($studentId, 'google');
                } catch (\Exception $e) {
                    log_message('error', 'Failed to log login activity: ' . $e->getMessage());
                }
            }

            // Check for required setup steps
            $setupRequired = [];
        
            // Check if password is missing (Google OAuth users don't have passwords initially)
            if (empty($student['password'])) {
                $setupRequired[] = 'password';
            }
        
            // Student ID setup is ONLY required for @my.cspc.edu.ph emails (students)
            // @cspc.edu.ph = employees (no Student ID required)
            // Other emails = visitors (no Student ID required)
            if (empty($student['student_id_number']) && empty($student['student_id_office_pending_at']) && $this->isStudentEmail($student['email'])) {
                $setupRequired[] = 'student_id';
            }
            
            // OPTIMIZED: Performance tracking end
            $endTime = microtime(true);
            $duration = round(($endTime - $startTime) * 1000, 2); // Convert to milliseconds
            log_message('info', '[OPTIMIZED_AUTH] Authentication completed in ' . $duration . 'ms (fast_login: ' . ($isFastLogin ? 'true' : 'false') . ')');
        
            return $this->response->setJSON([
                'success' => true,
                'redirect' => dynamic_site_url(''),
                'security_level' => $student['security_level'],
                'email_verified' => $student['email_verified'],
                'setup_required' => $setupRequired,
                'performance' => [
                    'auth_time_ms' => $duration,
                    'fast_login' => $isFastLogin
                ]
            ]);
        
        } catch (\Exception $e) {
            log_message('error', '[OPTIMIZED_AUTH] Firebase Auth exception: ' . $e->getMessage());
            log_message('error', '[OPTIMIZED_AUTH] Firebase Auth stack trace: ' . $e->getTraceAsString());
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Authentication failed: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * OPTIMIZED: Queue photo processing for background execution
     */
    private function queuePhotoProcessing($uid, $photoURL, $email)
    {
        try {
            // Simple queue implementation using cache
            $queueKey = 'photo_queue_' . md5($uid);
            $queueData = [
                'uid' => $uid,
                'photo_url' => $photoURL,
                'email' => $email,
                'queued_at' => time()
            ];
            
            cache()->save($queueKey, $queueData, 3600); // 1 hour TTL
            log_message('info', '[OPTIMIZED_AUTH] Photo processing queued for UID: ' . $uid);
        } catch (\Exception $e) {
            log_message('error', '[OPTIMIZED_AUTH] Failed to queue photo processing: ' . $e->getMessage());
        }
    }
    
    /**
     * OPTIMIZED: Queue activity logging for background execution
     */
    private function queueActivityLogging($studentId, $method)
    {
        try {
            // Simple queue implementation using cache
            $queueKey = 'activity_queue_' . $studentId . '_' . time();
            $queueData = [
                'student_id' => $studentId,
                'method' => $method,
                'ip' => $this->request->getIPAddress(),
                'user_agent' => $this->request->getUserAgent(),
                'queued_at' => time()
            ];
            
            cache()->save($queueKey, $queueData, 3600); // 1 hour TTL
            log_message('info', '[OPTIMIZED_AUTH] Activity logging queued for student: ' . $studentId);
        } catch (\Exception $e) {
            log_message('error', '[OPTIMIZED_AUTH] Failed to queue activity logging: ' . $e->getMessage());
        }
    }

    /**
     * Calculate security level based on authentication data
     */
    private function calculateSecurityLevel($data)
    {
        $level = 1; // Base level
        
        // Email verification adds security
        if (isset($data->emailVerified) && $data->emailVerified) {
            $level += 1;
        }
        
        // Token claims verification adds security
        if (isset($data->claims) && isset($data->claims->email_verified) && $data->claims->email_verified) {
            $level += 1;
        }
        
        // Recent authentication adds security
        if (isset($data->authTime)) {
            $authTime = is_numeric($data->authTime) ? (int)$data->authTime : strtotime($data->authTime);
            if ($authTime && (time() - $authTime) < 300) { // 5 minutes
                $level += 1;
            }
        }
        
        // Provider verification
        if (isset($data->signInProvider) && $data->signInProvider === 'google.com') {
            $level += 1;
        }
        
        return min($level, 5); // Max level 5
    }
    


    /**
     * Show forgot password form
     */
    public function showForgotPassword()
    {
        return view('auth/forgot_password');
    }

    /**
     * Process forgot password request - now uses verification codes
     */
    public function processForgotPassword()
    {
        $validation = \Config\Services::validation();
        
        $validation->setRules([
            'email' => 'required|valid_email'
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        $email = $this->request->getPost('email');
        
        // Check if user exists
        $student = $this->studentModel->findByEmail($email);
        if (!$student) {
            // Don't reveal whether email exists for security
            return redirect()->back()->with('success', 'If your email is registered, you will receive a password reset code shortly.');
        }

        // Use UserVerificationCodeModel for password reset codes
        $verificationModel = new \App\Models\UserVerificationCodeModel();
        
        // Check rate limiting - 5 attempts in 1 hour  
        if ($verificationModel->isRateLimited($email, 5, 60)) {
            return redirect()->back()->with('error', 'Too many password reset attempts. Please try again later.');
        }

        // Generate verification code for password reset using email directly
        $resetCode = $verificationModel->generateVerificationCodeByEmail($email);
        
        if (!$resetCode) {
            return redirect()->back()->with('error', 'Failed to generate reset code. Please try again.');
        }

        // Send reset code email
        $emailSent = $this->emailService->sendStudentPasswordResetCode(
            $student['email'],
            $student['name'],
            $resetCode
        );

        if ($emailSent) {
            log_message('info', "Password reset code sent to: {$student['email']}");
            
            // Store email and timestamp in session for verification page
            session()->set('password_reset_email', $student['email']);
            session()->set('password_reset_time', time()); // Add timestamp for timeout checking
            
            return redirect()->to(base_url('verify-password-reset'))
                ->with('success', 'Password reset code sent to your email.');
        } else {
            log_message('error', "Failed to send password reset code to: {$student['email']}");
            return redirect()->back()->with('error', 'Failed to send reset code. Please try again.');
        }
    }

    /**
     * Show reset password form
     */
    public function showResetPassword($token = null)
    {
        if (!$token) {
            return redirect()->to(base_url('login'))->with('error', 'Invalid reset token.');
        }

        // Import and use the PasswordResetModel
        $passwordResetModel = new \App\Models\PasswordResetModel();
        
        // Validate token
        $tokenData = $passwordResetModel->verifyResetToken($token);
        
        if (!$tokenData) {
            return redirect()->to(base_url('login'))->with('error', 'Invalid or expired reset token.');
        }

        return view('auth/reset_password', [
            'token' => $token,
            'email' => $tokenData['email']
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
            'password' => 'required|min_length[8]|regex_match[/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]/]',
            'confirm_password' => 'required|matches[password]'
        ], [
            'password' => [
                'required' => 'Password is required.',
                'min_length' => 'Password must be at least 8 characters long.',
                'regex_match' => 'Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character.'
            ],
            'confirm_password' => [
                'required' => 'Password confirmation is required.',
                'matches' => 'Passwords do not match.'
            ]
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        $token = $this->request->getPost('token');
        $password = $this->request->getPost('password');

        // Import and use the PasswordResetModel
        $passwordResetModel = new \App\Models\PasswordResetModel();
        
        // Validate token again
        $tokenData = $passwordResetModel->verifyResetToken($token);
        
        if (!$tokenData) {
            return redirect()->to(base_url('login'))->with('error', 'Invalid or expired reset token.');
        }

        // Get student by email
        $student = $this->studentModel->findByEmail($tokenData['email']);
        
        if (!$student) {
            return redirect()->to(base_url('login'))->with('error', 'User not found.');
        }

        // Update password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $updated = $this->studentModel->update($student['id'], [
            'password' => $hashedPassword,
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        if ($updated) {
            // Invalidate the reset token
            $passwordResetModel->invalidateToken($token);
            
            log_message('info', "Password reset successful for: {$student['email']}");
            return redirect()->to(base_url('login'))->with('success', 'Password reset successful. You can now login with your new password.');
        } else {
            return redirect()->back()->with('error', 'Failed to update password. Please try again.');
        }
    }

    public function logout()
    {
        $studentSession = $this->sessionManager->getUserSession('student');
        $studentId = $studentSession['id'] ?? null;
        
        // Log logout activity before clearing session
        if ($studentId) {
            try {
                $this->activityLogger->logLogout($studentId);
            } catch (\Exception $e) {
                log_message('error', 'Failed to log logout activity: ' . $e->getMessage());
            }
        }
        
        // Clear cart for this specific student
        if ($studentId) {
            $cartKey = 'cart_' . $studentId;
            session()->remove($cartKey);
        }
        
        // Logout student session using SessionManager
        $this->sessionManager->logoutUserType('student');
        
        helper('dynamic_url');
        return redirect()->to(dynamic_site_url(''));
    }

    /**
     * Show password reset verification page
     * Enhanced with security validation and timeout checking
     */
    public function showPasswordResetVerification()
    {
        // Enhanced session validation with timeout checking
        $email = session()->get('password_reset_email');
        $resetTime = session()->get('password_reset_time');
        
        log_message('info', '[STUDENT_PASSWORD_RESET_SECURITY] showPasswordResetVerification accessed');
        log_message('info', '[STUDENT_PASSWORD_RESET_SECURITY] Session email: ' . ($email ? 'SET' : 'NOT_SET'));
        log_message('info', '[STUDENT_PASSWORD_RESET_SECURITY] Session time: ' . ($resetTime ? date('Y-m-d H:i:s', $resetTime) : 'NOT_SET'));
        
        if (!$email) {
            log_message('warning', '[STUDENT_PASSWORD_RESET_SECURITY] No email in session - redirecting to forgot password');
            
            // Clear any remaining session data for security
            session()->remove('password_reset_time');
            session()->remove('password_reset_verified');
            session()->remove('password_reset_student_id');
            
            return redirect()->to(base_url('forgot-password'))
                ->with('error', 'Session expired. Please request a new reset code.');
        }
        
        // Check session timeout (10 minutes)
        if ($resetTime && (time() - $resetTime) > 600) {
            log_message('warning', '[STUDENT_PASSWORD_RESET_SECURITY] Session timeout exceeded for: ' . $email);
            log_message('warning', '[STUDENT_PASSWORD_RESET_SECURITY] Session age: ' . (time() - $resetTime) . ' seconds');
            
            // Clear expired session data
            session()->remove('password_reset_email');
            session()->remove('password_reset_time');
            session()->remove('password_reset_verified');
            session()->remove('password_reset_student_id');
            
            return redirect()->to(base_url('forgot-password'))
                ->with('error', 'Password reset session expired (10 minutes). Please request a new code.');
        }
        
        // Get user profile for display
        $student = $this->studentModel->findByEmail($email);
        if (!$student) {
            log_message('error', '[STUDENT_PASSWORD_RESET_SECURITY] User not found for email: ' . $email);
            
            // Clear invalid session data
            session()->remove('password_reset_email');
            session()->remove('password_reset_time');
            session()->remove('password_reset_verified');
            session()->remove('password_reset_student_id');
            
            return redirect()->to(base_url('forgot-password'))
                ->with('error', 'User not found.');
        }
        
        // Generate photo URL using the same algorithm as the rest of the system
        helper('photo');
        
        // Use the same logic as in the rest of the system for photo generation
        $photoUrl = null;
        
        // Priority 1: Local cached photo
        if (!empty($student['photo'])) {
            $photoPath = WRITEPATH . 'profile_photos/' . $student['photo'];
            if (file_exists($photoPath)) {
                $photoUrl = base_url('profile-photo/' . $student['photo']);
            }
        }
        
        // Priority 2: Generated avatar (consistent with system)
        if (!$photoUrl) {
            $photoUrl = generateAvatar($student['name'] ?? 'Unknown', $student['email'], 150);
        }
        
        log_message('info', '[STUDENT_PASSWORD_RESET_SECURITY] Showing verification form for: ' . $email);
        
        return view('auth/verify_password_reset', [
            'email' => $email,
            'user' => [
                'name' => $student['name'] ?? 'Unknown User',
                'email' => $student['email'],
                'photo_url' => $photoUrl,
                'student_id_number' => $student['student_id_number'] ?? null
            ]
        ]);
    }

    /**
     * Process password reset verification code (Step 1)
     * Enhanced with POST-only validation and comprehensive security checks
     */
    public function processPasswordResetVerification()
    {
        // SECURITY: Block direct GET access - only POST allowed for code verification
        if ($this->request->getMethod() !== 'POST') {
            log_message('warning', '[STUDENT_PASSWORD_RESET_SECURITY] Non-POST request blocked for verification');
            log_message('warning', '[STUDENT_PASSWORD_RESET_SECURITY] Method: ' . $this->request->getMethod());
            log_message('warning', '[STUDENT_PASSWORD_RESET_SECURITY] IP: ' . $this->request->getIPAddress());
            
            // Clear any session data for security
            session()->remove('password_reset_email');
            session()->remove('password_reset_time');
            session()->remove('password_reset_verified');
            session()->remove('password_reset_student_id');
            
            return redirect()->to(base_url('forgot-password'))
                ->with('security_message', 'Invalid request method. Please start password reset process again.');
        }
        
        // CRITICAL DEBUG: Log that we reached the controller method
        log_message('critical', '[PASSWORD_RESET_VERIFY] ===== CONTROLLER METHOD REACHED =====');
        log_message('critical', '[PASSWORD_RESET_VERIFY] Timestamp: ' . date('Y-m-d H:i:s'));
        log_message('critical', '[PASSWORD_RESET_VERIFY] Request reached controller successfully');
        
        $isAjax = $this->request->isAJAX();
        
        // Comprehensive debugging
        log_message('info', '[PASSWORD_RESET_VERIFY] Processing verification request');
        log_message('info', '[PASSWORD_RESET_VERIFY] Is AJAX: ' . ($isAjax ? 'true' : 'false'));
        log_message('info', '[PASSWORD_RESET_VERIFY] Request method: ' . $this->request->getMethod());
        log_message('info', '[PASSWORD_RESET_VERIFY] Request URI: ' . $this->request->getUri());
        log_message('info', '[PASSWORD_RESET_VERIFY] User Agent: ' . $this->request->getUserAgent());
        
        // Log all POST data (excluding sensitive info)
        $postData = $this->request->getPost();
        $logData = $postData;
        if (isset($logData['verification_code'])) {
            $logData['verification_code'] = '***' . substr($logData['verification_code'], -2); // Show last 2 digits only
        }
        log_message('info', '[PASSWORD_RESET_VERIFY] POST data: ' . json_encode($logData));
        
        // Enhanced session validation with timeout checking
        $email = session()->get('password_reset_email');
        $resetTime = session()->get('password_reset_time');
        
        log_message('info', '[PASSWORD_RESET_VERIFY] Session email: ' . ($email ? 'SET' : 'NOT_SET'));
        log_message('info', '[PASSWORD_RESET_VERIFY] Session time: ' . ($resetTime ? date('Y-m-d H:i:s', $resetTime) : 'NOT_SET'));
        
        $validation = \Config\Services::validation();
        
        $validation->setRules([
            'verification_code' => 'required|exact_length[6]|numeric'
        ], [
            'verification_code' => [
                'required' => 'Verification code is required.',
                'exact_length' => 'Verification code must be 6 digits.',
                'numeric' => 'Verification code must contain only numbers.'
            ]
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            $errors = $validation->getErrors();
            log_message('error', '[PASSWORD_RESET_VERIFY] Validation failed: ' . json_encode($errors));
            
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $errors
                ]);
            }
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        if (!$email) {
            log_message('error', '[PASSWORD_RESET_VERIFY] No email in session - session expired');
            
            // Clear any remaining session data for security
            session()->remove('password_reset_time');
            session()->remove('password_reset_verified');
            session()->remove('password_reset_student_id');
            
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Session expired. Please request a new reset code.'
                ]);
            }
            return redirect()->to(base_url('forgot-password'))
                ->with('error', 'Session expired. Please request a new reset code.');
        }
        
        // Check session timeout (10 minutes)
        if ($resetTime && (time() - $resetTime) > 600) {
            log_message('warning', '[PASSWORD_RESET_VERIFY] Session timeout exceeded for: ' . $email);
            log_message('warning', '[PASSWORD_RESET_VERIFY] Session age: ' . (time() - $resetTime) . ' seconds');
            
            // Clear expired session data
            session()->remove('password_reset_email');
            session()->remove('password_reset_time');
            session()->remove('password_reset_verified');
            session()->remove('password_reset_student_id');
            
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Password reset session expired (10 minutes). Please request a new code.'
                ]);
            }
            return redirect()->to(base_url('forgot-password'))
                ->with('error', 'Password reset session expired (10 minutes). Please request a new code.');
        }

        $verificationCode = $this->request->getPost('verification_code');
        log_message('info', '[PASSWORD_RESET_VERIFY] Verifying code for email: ' . $email);

        // Get student by email
        $student = $this->studentModel->findByEmail($email);
        if (!$student) {
            log_message('error', '[PASSWORD_RESET_VERIFY] Student not found for email: ' . $email);
            
            // Clear invalid session data
            session()->remove('password_reset_email');
            session()->remove('password_reset_time');
            session()->remove('password_reset_verified');
            session()->remove('password_reset_student_id');
            
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'User not found.'
                ]);
            }
            return redirect()->to(base_url('forgot-password'))
                ->with('error', 'User not found.');
        }

        log_message('info', '[PASSWORD_RESET_VERIFY] Found student ID: ' . $student['id']);

        // Verify the code using email-based verification
        $verificationModel = new \App\Models\UserVerificationCodeModel();
        
        try {
            $isValid = $verificationModel->verifyCodeByEmail($email, $verificationCode);
            log_message('info', '[PASSWORD_RESET_VERIFY] Code verification result: ' . ($isValid ? 'SUCCESS' : 'FAILED'));
        } catch (\Exception $e) {
            log_message('error', '[PASSWORD_RESET_VERIFY] Code verification exception: ' . $e->getMessage());
            $isValid = false;
        }
        
        if (!$isValid) {
            log_message('warning', '[PASSWORD_RESET_VERIFY] Invalid verification code for email: ' . $email);
            
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Invalid or expired verification code.'
                ]);
            }
            return redirect()->to('/verify-password-reset')
                ->with('error', 'Invalid or expired verification code.');
        }

        // CLEANUP: Auto-delete all verification codes for this user after successful verification
        try {
            $this->verificationModel->deleteAllCodesForEmail($email);
            $this->verificationModel->deleteAllCodesForUser($student['id']);
            log_message('info', '[PASSWORD_RESET_VERIFY] Auto-deleted verification codes for email: ' . $email . ', user ID: ' . $student['id']);
        } catch (\Exception $e) {
            log_message('warning', '[PASSWORD_RESET_VERIFY] Failed to auto-delete verification codes: ' . $e->getMessage());
        }

        // Code is valid - store verified status in session and proceed to password step
        session()->set('password_reset_verified', true);
        session()->set('password_reset_student_id', $student['id']);
        
        log_message('info', '[PASSWORD_RESET_VERIFY] Code verified successfully for email: ' . $email . ', student ID: ' . $student['id']);
        log_message('info', '[PASSWORD_RESET_VERIFY] Session updated with verification status');
        
        if ($isAjax) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Code verified successfully!',
                'redirect' => base_url('set-new-password')
            ]);
        }
        
        return redirect()->to(base_url('set-new-password'))
            ->with('success', 'Code verified! Now set your new password.');
    }

    /**
     * Show set new password form (Step 2)
     * Enhanced with security validation and timeout checking
     */
    public function showSetNewPassword()
    {
        log_message('info', '[STUDENT_PASSWORD_RESET_SECURITY] showSetNewPassword accessed');
        
        // Check if password reset was completed (prevent back button)
        if (session()->getFlashdata('password_reset_complete')) {
            log_message('info', '[STUDENT_PASSWORD_RESET_SECURITY] Password reset already completed - redirecting to login');
            
            return redirect()->to(base_url('login'))
                ->with('info', 'Password reset already completed. Please login with your new password.');
        }
        
        // Enhanced session validation with timeout checking
        $email = session()->get('password_reset_email');
        $resetTime = session()->get('password_reset_time');
        $verified = session()->get('password_reset_verified');
        
        log_message('info', '[STUDENT_PASSWORD_RESET_SECURITY] Session validation - Email: ' . ($email ? 'SET' : 'NOT_SET') . 
                   ', Time: ' . ($resetTime ? date('Y-m-d H:i:s', $resetTime) : 'NOT_SET') . 
                   ', Verified: ' . ($verified ? 'true' : 'false'));
        
        // Check if user has completed step 1 (code verification)
        if (!$verified) {
            log_message('warning', '[STUDENT_PASSWORD_RESET_SECURITY] Code verification not completed - redirecting to forgot password');
            
            // Clear any remaining session data for security
            session()->remove('password_reset_email');
            session()->remove('password_reset_time');
            session()->remove('password_reset_student_id');
            
            return redirect()->to(base_url('forgot-password'))
                ->with('error', 'Please verify your reset code first.');
        }
        
        if (!$email) {
            log_message('warning', '[STUDENT_PASSWORD_RESET_SECURITY] No email in session - redirecting to forgot password');
            
            // Clear any remaining session data for security
            session()->remove('password_reset_time');
            session()->remove('password_reset_verified');
            session()->remove('password_reset_student_id');
            
            return redirect()->to(base_url('forgot-password'))
                ->with('error', 'Session expired. Please request a new reset code.');
        }
        
        // Check session timeout (10 minutes from initial request)
        if ($resetTime && (time() - $resetTime) > 600) {
            log_message('warning', '[STUDENT_PASSWORD_RESET_SECURITY] Session timeout exceeded for: ' . $email);
            log_message('warning', '[STUDENT_PASSWORD_RESET_SECURITY] Session age: ' . (time() - $resetTime) . ' seconds');
            
            // Clear expired session data
            session()->remove('password_reset_email');
            session()->remove('password_reset_time');
            session()->remove('password_reset_verified');
            session()->remove('password_reset_student_id');
            
            return redirect()->to(base_url('forgot-password'))
                ->with('error', 'Password reset session expired (10 minutes). Please request a new code.');
        }
        
        log_message('info', '[STUDENT_PASSWORD_RESET_SECURITY] Showing password form for: ' . $email);
        
        return view('auth/set_new_password', [
            'email' => $email
        ]);
    }

    /**
     * Process new password setting (Step 2)
     */
    public function processSetNewPassword()
    {
        // Check if user has completed step 1 (code verification)
        if (!session()->get('password_reset_verified')) {
            return redirect()->to(base_url('forgot-password'))->with('error', 'Please verify your reset code first.');
        }
        
        $validation = \Config\Services::validation();
        
        $validation->setRules([
            'password' => 'required|min_length[8]|regex_match[/^(?=.*[a-z])(?=.*\\d)[A-Za-z\\d@$!%*?&]*$/]',
            'confirm_password' => 'required|matches[password]'
        ], [
            'password' => [
                'required' => 'Password is required.',
                'min_length' => 'Password must be at least 8 characters long.',
                'regex_match' => 'Password must contain at least one lowercase letter and one number.'
            ],
            'confirm_password' => [
                'required' => 'Password confirmation is required.',
                'matches' => 'Passwords do not match.'
            ]
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            return redirect()->to('/set-new-password')->withInput()->with('errors', $validation->getErrors());
        }

        $studentId = session()->get('password_reset_student_id');
        $email = session()->get('password_reset_email');
        
        if (!$studentId || !$email) {
            return redirect()->to(base_url('forgot-password'))->with('error', 'Session expired. Please start over.');
        }

        $password = $this->request->getPost('password');

        // Update password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $updated = $this->studentModel->update($studentId, [
            'password' => $hashedPassword,
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        if ($updated) {
            // Clear all password reset session data
            session()->remove('password_reset_email');
            session()->remove('password_reset_verified');
            session()->remove('password_reset_student_id');
            
            // Set flag to prevent back button
            session()->setFlashdata('password_reset_complete', true);
            
            log_message('info', "Password reset completed successfully for: {$email}");
            return redirect()->to(base_url('login'))->with('success', 'Password reset successful! You can now login with your new password.');
        } else {
            return redirect()->to('/set-new-password')->with('error', 'Failed to update password. Please try again.');
        }
    }

    /**
     * Resend password reset code
     */
    public function resendPasswordResetCode()
    {
        $isAjax = $this->request->isAJAX();
        
        // Comprehensive debugging
        log_message('info', '[PASSWORD_RESET_RESEND] Processing resend request');
        log_message('info', '[PASSWORD_RESET_RESEND] Is AJAX: ' . ($isAjax ? 'true' : 'false'));
        log_message('info', '[PASSWORD_RESET_RESEND] Request method: ' . $this->request->getMethod());
        log_message('info', '[PASSWORD_RESET_RESEND] Request URI: ' . $this->request->getUri());
        
        $email = session()->get('password_reset_email');
        log_message('info', '[PASSWORD_RESET_RESEND] Session email: ' . ($email ? $email : 'NOT_SET'));
        
        if (!$email) {
            log_message('error', '[PASSWORD_RESET_RESEND] No email in session - session expired');
            
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Session expired. Please request a new reset code.'
                ]);
            }
            return redirect()->to(base_url('forgot-password'))->with('error', 'Session expired. Please request a new reset code.');
        }

        // Get student by email
        $student = $this->studentModel->findByEmail($email);
        if (!$student) {
            log_message('error', '[PASSWORD_RESET_RESEND] Student not found for email: ' . $email);
            
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'User not found.'
                ]);
            }
            return redirect()->to(base_url('forgot-password'))->with('error', 'User not found.');
        }

        log_message('info', '[PASSWORD_RESET_RESEND] Found student ID: ' . $student['id']);

        // Use UserVerificationCodeModel for password reset codes
        $verificationModel = new \App\Models\UserVerificationCodeModel();
        
        // Check rate limiting - 3 attempts in 5 minutes for resend
        try {
            if ($verificationModel->isRateLimited($email, 3, 5)) {
                log_message('warning', '[PASSWORD_RESET_RESEND] Rate limited for email: ' . $email);
                
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Too many resend attempts. Please wait 5 minutes before trying again.'
                    ]);
                }
                return redirect()->to('/verify-password-reset')->with('error', 'Too many resend attempts. Please wait 5 minutes before trying again.');
            }
        } catch (\Exception $e) {
            log_message('error', '[PASSWORD_RESET_RESEND] Rate limiting check failed: ' . $e->getMessage());
        }

        // Generate new verification code for password reset
        try {
            $resetCode = $verificationModel->generateVerificationCodeByEmail($email);
            log_message('info', '[PASSWORD_RESET_RESEND] Generated new reset code for email: ' . $email);
        } catch (\Exception $e) {
            log_message('error', '[PASSWORD_RESET_RESEND] Failed to generate reset code: ' . $e->getMessage());
            $resetCode = false;
        }
        
        if (!$resetCode) {
            log_message('error', '[PASSWORD_RESET_RESEND] Failed to generate reset code for email: ' . $email);
            
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to generate new reset code. Please try again.'
                ]);
            }
            return redirect()->to('/verify-password-reset')->with('error', 'Failed to generate new reset code. Please try again.');
        }

        // Send new reset code email
        try {
            $emailSent = $this->emailService->sendStudentPasswordResetCode(
                $student['email'],
                $student['name'],
                $resetCode
            );
            log_message('info', '[PASSWORD_RESET_RESEND] Email send result: ' . ($emailSent ? 'SUCCESS' : 'FAILED'));
        } catch (\Exception $e) {
            log_message('error', '[PASSWORD_RESET_RESEND] Email send exception: ' . $e->getMessage());
            $emailSent = false;
        }

        if ($emailSent) {
            log_message('info', '[PASSWORD_RESET_RESEND] New password reset code sent successfully to: ' . $student['email']);
            
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'New verification code sent to your email.'
                ]);
            }
            return redirect()->to('/verify-password-reset')->with('success', 'New verification code sent to your email.');
        } else {
            log_message('error', '[PASSWORD_RESET_RESEND] Failed to send new password reset code to: ' . $student['email']);
            
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to send new verification code. Please try again.'
                ]);
            }
            return redirect()->to('/verify-password-reset')->with('error', 'Failed to send new verification code. Please try again.');
        }
    }
}
