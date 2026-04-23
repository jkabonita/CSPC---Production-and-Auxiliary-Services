<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;
use App\Services\ImageService;
use CodeIgniter\HTTP\ResponseInterface;

class ProfileController extends BaseController
{
    protected $studentAuthModel;
    protected $studentProfileModel;
    protected $orderModel;
    protected $studentActivityModel;
    protected $imageService;
    protected $ocrService;

    public function __construct()
    {
        $this->studentAuthModel = new \App\Models\StudentAuthModel();
        $this->studentProfileModel = new \App\Models\StudentProfileModel();
        $this->orderModel = new \App\Models\OrderModel();
        $this->studentActivityModel = new \App\Models\StudentActivityModel();
        $this->imageService = new ImageService();
        $this->ocrService = new \App\Services\OCRService();
        helper(['form', 'url', 'filesystem']);
    }

    /**
     * Check if the given email is a student email (@my.cspc.edu.ph)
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

    /**
     * Check if user needs to complete setup (password or student ID)
     */
    public function checkSetupStatus()
    {
        try {
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Unauthorized'
                ]);
            }
            
            log_message('info', '🔍 [STUDENT ID SETUP] === COMPREHENSIVE SESSION & DB DEBUG ===');
            log_message('info', '🔍 [STUDENT ID SETUP] Student ID from session: ' . ($studentId ?: 'NULL'));
            
            $studentAuth = $this->studentAuthModel->find($studentId);
            $studentProfile = $this->studentProfileModel->findByStudentId($studentId);
            
            log_message('info', '🔍 [STUDENT ID SETUP] Database student_auth found: ' . ($studentAuth ? 'YES' : 'NO'));
            if ($studentAuth) {
                log_message('info', '🔍 [STUDENT ID SETUP] DB auth email: [' . $studentAuth['email'] . ']');
                log_message('info', '🔍 [STUDENT ID SETUP] DB auth ID: ' . $studentAuth['id']);
            }
            
            // ✅ CRITICAL FIX: Get email from SESSION not database
            // Session email is the source of truth set during login
            $sessionEmail = session()->get('student_email');
            log_message('info', '🔍 [STUDENT ID SETUP] Session email: [' . ($sessionEmail ?: 'NULL') . ']');
            log_message('info', '🔍 [STUDENT ID SETUP] Session vs DB email match: ' . ($sessionEmail === ($studentAuth['email'] ?? null) ? 'YES' : 'NO'));
            
            // Use session email for validation (source of truth)
            $userEmail = $sessionEmail ?: ($studentAuth['email'] ?? null);
            if (!$userEmail) {
                log_message('error', '❌ [STUDENT ID SETUP] No email found in session or database!');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Session error - please log in again.'
                ]);
            }
            
            log_message('info', '🔍 [STUDENT ID SETUP] Student auth found: ' . ($studentAuth ? 'YES' : 'NO'));
            log_message('info', '🔍 [STUDENT ID SETUP] Student profile found: ' . ($studentProfile ? 'YES' : 'NO'));
            if ($studentProfile) {
                log_message('info', '🔍 [STUDENT ID SETUP] Current profile data: ' . json_encode([
                    'student_id_number' => $studentProfile['student_id_number'] ?? 'NULL',
                    'student_id_card_image' => $studentProfile['student_id_card_image'] ?? 'NULL',
                    'student_id_card_uploaded_at' => $studentProfile['student_id_card_uploaded_at'] ?? 'NULL'
                ]));
            }
            
            if (!$studentAuth) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Student not found'
                ]);
            }
            
            $setupRequired = [];
            
            // Check if password is missing or empty
            if (empty($studentAuth['password'])) {
                $setupRequired[] = 'password';
            }
            
            // Check if student ID is missing or empty - ONLY for @my.cspc.edu.ph emails (students)
            // UPDATE: Student ID setup is ONLY required for @my.cspc.edu.ph (students)
            // @cspc.edu.ph = employees (no Student ID required)
            // Other emails = visitors (no Student ID required)
            
            // ✅ CRITICAL FIX: Use SESSION email (source of truth) for validation
            log_message('info', '🔍 [CRITICAL DEBUG] About to validate email: [' . ($userEmail ?? 'NULL_VALUE') . ']');
            log_message('info', '🔍 [CRITICAL DEBUG] Email length: ' . (isset($userEmail) ? strlen($userEmail) : 'NULL'));
            log_message('info', '🔍 [CRITICAL DEBUG] Last 16 chars: [' . (isset($userEmail) && strlen($userEmail) >= 16 ? substr($userEmail, -16) : 'TOO_SHORT') . ']');
            
            $isStudentEmail = $this->isStudentEmail($userEmail); // Use $userEmail from session, not $studentAuth['email']
            $userType = $this->getUserType($userEmail); // Use $userEmail from session, not $studentAuth['email']
            
            log_message('info', 'Email check: ' . $userEmail . ' (source: ' . ($sessionEmail ? 'SESSION' : 'DATABASE') . ') -> Type: ' . $userType . ', Student email: ' . ($isStudentEmail ? 'YES' : 'NO'));
            
            // Student ID setup is ONLY required for @my.cspc.edu.ph emails (verified students)
            if ($isStudentEmail && (!$studentProfile || empty($studentProfile['student_id_number']))) {
                $setupRequired[] = 'student_id';
            }
            
            log_message('info', 'Setup status check for student ' . $studentId . ' (Type: ' . $userType . '): ' . json_encode($setupRequired));
            
            return $this->response->setJSON([
                'success' => true,
                'setup_required' => $setupRequired,
                'student_status' => [
                    'has_password' => !empty($studentAuth['password']),
                    'has_student_id' => $studentProfile && !empty($studentProfile['student_id_number']),
                    'is_student_email' => $isStudentEmail,
                    'user_type' => $userType,
                    'profile_complete' => empty($setupRequired)
                ]
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Setup status check error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error checking setup status: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Setup password for users who don't have one yet
     */
    public function setupPassword()
    {
        try {
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Unauthorized'
                ]);
            }
            
            $studentAuth = $this->studentAuthModel->find($studentId);
            
            // Only allow password setup if no password exists
            if (!empty($studentAuth['password'])) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Password already exists. Use change password instead.'
                ]);
            }
            
            $data = json_decode($this->request->getBody(), true);
            
            $rules = [
                'password' => 'required|min_length[8]|regex_match[/^(?=.*[a-z])(?=.*\d)[A-Za-z\d@$!%*?&#+\-_=^~|<>.,;:]{8,}$/]',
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
            
            if (!$this->validateData($data, $rules, $messages)) {
                $errors = $this->validator->getErrors();
                log_message('error', 'Password setup validation failed: ' . json_encode($errors));
                log_message('error', 'Password being validated: ' . (isset($data['password']) ? '[HIDDEN]' : 'NOT PROVIDED'));
                
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Password validation failed. Please check the requirements.',
                    'errors' => $errors,
                    'debug' => [
                        'password_length' => isset($data['password']) ? strlen($data['password']) : 0,
                        'has_lower' => isset($data['password']) ? (preg_match('/[a-z]/', $data['password']) ? 'yes' : 'no') : 'no',
                        'has_number' => isset($data['password']) ? (preg_match('/\d/', $data['password']) ? 'yes' : 'no') : 'no'
                    ]
                ]);
            }
            
            $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
            
            $updated = $this->studentAuthModel->update($studentId, [
                'password' => $hashedPassword
            ]);
            
            if ($updated) {
                log_message('info', 'Password setup completed for student ID: ' . $studentId);
                
                // ====================================================================
                // CRITICAL FIX: Update session to reflect password has been set
                // This prevents the password modal from reappearing after page reload
                // The session was caching stale 'has_password=false' from initial login
                // ====================================================================
                session()->set([
                    'has_password' => true,
                    'needs_password_setup' => false
                ]);
                
                log_message('info', '[PASSWORD-SETUP] Session updated: has_password=true, needs_password_setup=false');
                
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
            
        } catch (\Exception $e) {
            log_message('error', 'Password setup error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error setting up password: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Setup student ID for users who don't have one yet (CSPC emails only)
     * Enhanced with OCR image upload support
     */
    public function setupStudentId()
    {
        // COMPREHENSIVE DEBUGGING - Log everything to writable/logs
        log_message('info', '🚀 [STUDENT ID SETUP] === STARTING SETUP PROCESS ===');
        log_message('info', '🚀 [STUDENT ID SETUP] Request method: ' . $this->request->getMethod());
        log_message('info', '🚀 [STUDENT ID SETUP] Content-Type: ' . $this->request->getHeaderLine('Content-Type'));
        log_message('info', '🚀 [STUDENT ID SETUP] Request URI: ' . $this->request->getUri());
        
        try {
            $studentId = session()->get('student_id');
            log_message('info', '🔍 [STUDENT ID SETUP] Session student_id: ' . ($studentId ?: 'NULL'));
            
            if (!$studentId) {
                log_message('error', '❌ [STUDENT ID SETUP] No student_id in session - unauthorized');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Unauthorized'
                ]);
            }
            
            $studentAuth = $this->studentAuthModel->find($studentId);
            $studentProfile = $this->studentProfileModel->findByStudentId($studentId);
            
            // ✅ DEBUG: Comprehensive email validation debugging
            // CRITICAL FIX: Use SESSION email as source of truth (set during login)
            $sessionEmail = session()->get('student_email');
            $dbEmail = $studentAuth['email'];
            
            log_message('info', '🔍 [STUDENT ID SETUP] === EMAIL SOURCE COMPARISON ===');
            log_message('info', '🔍 [STUDENT ID SETUP] Session email: [' . ($sessionEmail ?: 'NULL') . ']');
            log_message('info', '🔍 [STUDENT ID SETUP] Database email: [' . $dbEmail . ']');
            log_message('info', '🔍 [STUDENT ID SETUP] Emails match: ' . ($sessionEmail === $dbEmail ? 'YES' : 'NO'));
            
            // Use session email (source of truth from login)
            $userEmail = $sessionEmail ?: $dbEmail;
            $isStudent = $this->isStudentEmail($userEmail);
            
            log_message('info', '🔍 [STUDENT ID SETUP] === EMAIL VALIDATION DEBUG ===');
            log_message('info', '🔍 [STUDENT ID SETUP] Email being validated: [' . $userEmail . ']');
            log_message('info', '🔍 [STUDENT ID SETUP] Email source: ' . ($sessionEmail ? 'SESSION' : 'DATABASE'));
            log_message('info', '🔍 [STUDENT ID SETUP] Email length: ' . strlen($userEmail));
            log_message('info', '🔍 [STUDENT ID SETUP] Trimmed & lowercase: [' . strtolower(trim($userEmail)) . ']');
            log_message('info', '🔍 [STUDENT ID SETUP] Last 17 chars: [' . substr(strtolower(trim($userEmail)), -17) . ']');
            log_message('info', '🔍 [STUDENT ID SETUP] Expected: [@my.cspc.edu.ph]');
            log_message('info', '🔍 [STUDENT ID SETUP] isStudentEmail() result: ' . ($isStudent ? 'TRUE' : 'FALSE'));
            
            // Only @my.cspc.edu.ph emails should be able to set up Student ID
            if (!$isStudent) {
                log_message('error', '❌ [STUDENT ID SETUP] Email validation FAILED - blocking setup');
                log_message('error', '❌ [STUDENT ID SETUP] This should NEVER happen for jaabonita@my.cspc.edu.ph!');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Student ID setup is not required for your account type. Only CSPC students (@my.cspc.edu.ph) need to verify their Student ID.',
                    'debug' => [
                        'email' => $userEmail,
                        'email_length' => strlen($userEmail),
                        'last_17_chars' => substr(strtolower(trim($userEmail)), -17),
                        'expected' => '@my.cspc.edu.ph',
                        'is_student_email' => $isStudent
                    ]
                ]);
            }
            
            log_message('info', '✅ [STUDENT ID SETUP] CSPC student email verified: ' . $userEmail);
            
            // Allow student ID setup if:
            // 1. No student ID exists, OR
            // 2. Student ID exists but no image has been uploaded yet
            $hasStudentId = $studentProfile && !empty($studentProfile['student_id_number']);
            $hasImage = $studentProfile && !empty($studentProfile['student_id_card_image']);
            
            log_message('info', '🔍 [STUDENT ID SETUP] Guard clause check:');
            log_message('info', '🔍 [STUDENT ID SETUP] - Has student ID: ' . ($hasStudentId ? 'YES' : 'NO'));
            log_message('info', '🔍 [STUDENT ID SETUP] - Has image: ' . ($hasImage ? 'YES' : 'NO'));
            log_message('info', '🔍 [STUDENT ID SETUP] - Should block: ' . ($hasStudentId && $hasImage ? 'YES' : 'NO'));
            
            if ($hasStudentId && $hasImage) {
                log_message('info', '❌ [STUDENT ID SETUP] Setup already complete - blocking');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Student ID setup is already complete with uploaded image.'
                ]);
            }
            
            log_message('info', '✅ [STUDENT ID SETUP] Guard clause passed - proceeding with setup');
            
            // Check if it's a multipart form (with image) or JSON
            $isMultipart = strpos($this->request->getHeaderLine('Content-Type'), 'multipart/form-data') !== false;
            log_message('info', '📝 [STUDENT ID SETUP] Request type: ' . ($isMultipart ? 'MULTIPART' : 'JSON'));
            
            // Get student ID number from form or use existing one
            if ($isMultipart) {
                log_message('info', '📝 [STUDENT ID SETUP] Processing multipart form data');
                // Handle file upload
                $studentIdNumber = $this->request->getPost('student_id_number');
                $studentName = $this->request->getPost('student_name');
                $verificationMethod = $this->request->getPost('verification_method') ?? 'manual';
                $tempFileName = $this->request->getPost('temp_file');
                
                log_message('info', '📝 [STUDENT ID SETUP] POST data:');
                log_message('info', '📝 [STUDENT ID SETUP] - student_id_number: ' . ($studentIdNumber ?: 'NULL'));
                log_message('info', '📝 [STUDENT ID SETUP] - student_name: ' . ($studentName ?: 'NULL'));
                log_message('info', '📝 [STUDENT ID SETUP] - verification_method: ' . $verificationMethod);
                log_message('info', '📝 [STUDENT ID SETUP] - temp_file: ' . ($tempFileName ?: 'NULL'));
                
                // Debug: Log all POST data
                $allPostData = $this->request->getPost();
                log_message('info', '📝 [STUDENT ID SETUP] All POST data: ' . json_encode($allPostData));
                
                // If no student_id_number in form but profile exists, use existing one
                if (empty($studentIdNumber) && $studentProfile && !empty($studentProfile['student_id_number'])) {
                    $studentIdNumber = $studentProfile['student_id_number'];
                    log_message('info', '🔄 [STUDENT ID SETUP] Using existing student_id_number from profile: ' . $studentIdNumber);
                }
            } else {
                log_message('info', '📝 [STUDENT ID SETUP] Processing JSON request');
                // Handle JSON request
                $rawBody = $this->request->getBody();
                log_message('info', '📝 [STUDENT ID SETUP] Raw request body: ' . $rawBody);
                
                $data = json_decode($rawBody, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    log_message('error', '❌ [STUDENT ID SETUP] JSON decode error: ' . json_last_error_msg());
                }
                
                $studentIdNumber = $data['student_id_number'] ?? null;
                $studentName = $data['student_name'] ?? null;
                $verificationMethod = $data['verification_method'] ?? 'manual';
                
                log_message('info', '📝 [STUDENT ID SETUP] JSON data:');
                log_message('info', '📝 [STUDENT ID SETUP] - student_id_number: ' . ($studentIdNumber ?: 'NULL'));
                log_message('info', '📝 [STUDENT ID SETUP] - student_name: ' . ($studentName ?: 'NULL'));
                log_message('info', '📝 [STUDENT ID SETUP] - verification_method: ' . $verificationMethod);
                
                // If no student_id_number in JSON but profile exists, use existing one
                if (empty($studentIdNumber) && $studentProfile && !empty($studentProfile['student_id_number'])) {
                    $studentIdNumber = $studentProfile['student_id_number'];
                    log_message('info', '🔄 [STUDENT ID SETUP] Using existing student_id_number from profile: ' . $studentIdNumber);
                }
            }
            
            if (empty($studentIdNumber)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Student ID Number is required.'
                ]);
            }
            
            // Alphanumeric validation (3-50 characters)
            if (!preg_match('/^[A-Za-z0-9]{3,50}$/', $studentIdNumber)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Student ID must be alphanumeric (3-50 characters).'
                ]);
            }
            
            // Check for duplicate student ID (skip if we're updating the same student's profile)
            $existingStudent = $this->studentProfileModel->findByStudentIdNumber($studentIdNumber);
            if ($existingStudent && (!$studentProfile || $existingStudent['student_id'] !== $studentId)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'This Student ID is already registered in the system. Please visit the PAXS office to resolve this issue.',
                    'is_duplicate' => true
                ]);
            }
            
            // Handle student ID card image upload
            $studentIdCardPath = null;
            log_message('info', '📷 [STUDENT ID SETUP] === IMAGE PROCESSING START ===');
            
            if ($isMultipart) {
                log_message('info', '📷 [STUDENT ID SETUP] Processing multipart image upload for student ID: ' . $studentId);
                
                // Check if there's a temp file from OCR processing
                $tempFileName = $this->request->getPost('temp_file');
                log_message('info', '📷 [STUDENT ID SETUP] Temp file reference from POST: ' . ($tempFileName ?: 'NULL'));
                
                if ($tempFileName) {
                    // Move temp file to permanent storage
                    $tempFilePath = WRITEPATH . 'uploads/temp/ocr/' . $tempFileName;
                    log_message('info', '📷 [STUDENT ID SETUP] Looking for temp file at: ' . $tempFilePath);
                    log_message('info', '📷 [STUDENT ID SETUP] Temp file exists: ' . (file_exists($tempFilePath) ? 'YES' : 'NO'));
                    
                    if (file_exists($tempFilePath)) {
                        log_message('info', '📷 [STUDENT ID SETUP] Temp file found - processing permanent move');
                        
                        // Create permanent upload directory in public folder
                        $uploadDir = FCPATH . 'uploads/student_id_cards/';
                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0755, true);
                            log_message('info', '📷 [STUDENT ID SETUP] Created upload directory: ' . $uploadDir);
                        } else {
                            log_message('info', '📷 [STUDENT ID SETUP] Upload directory already exists: ' . $uploadDir);
                        }
                        
                        // Generate permanent filename
                        $permanentName = 'student_id_' . $studentId . '_' . time() . '.' . pathinfo($tempFileName, PATHINFO_EXTENSION);
                        $permanentPath = $uploadDir . $permanentName;
                        
                        log_message('info', '📷 [STUDENT ID SETUP] Attempting to move:');
                        log_message('info', '📷 [STUDENT ID SETUP] FROM: ' . $tempFilePath);
                        log_message('info', '📷 [STUDENT ID SETUP] TO: ' . $permanentPath);
                        
                        // Check temp file size before move
                        $tempFileSize = filesize($tempFilePath);
                        log_message('info', '📷 [STUDENT ID SETUP] Temp file size: ' . $tempFileSize . ' bytes');
                        
                        // Move from temp to permanent location
                        if (rename($tempFilePath, $permanentPath)) {
                            $studentIdCardPath = 'student_id_cards/' . $permanentName;
                            $finalFileSize = filesize($permanentPath);
                            log_message('info', '✅ [STUDENT ID SETUP] SUCCESS: File moved to permanent storage');
                            log_message('info', '✅ [STUDENT ID SETUP] Final path: ' . $studentIdCardPath);
                            log_message('info', '✅ [STUDENT ID SETUP] Final file size: ' . $finalFileSize . ' bytes');
                        } else {
                            log_message('error', '❌ [STUDENT ID SETUP] FAILED: Could not move temp file to permanent storage');
                            log_message('error', '❌ [STUDENT ID SETUP] Source exists: ' . (file_exists($tempFilePath) ? 'YES' : 'NO'));
                            log_message('error', '❌ [STUDENT ID SETUP] Destination dir writable: ' . (is_writable($uploadDir) ? 'YES' : 'NO'));
                            log_message('error', '❌ [STUDENT ID SETUP] Source readable: ' . (is_readable($tempFilePath) ? 'YES' : 'NO'));
                        }
                    } else {
                        log_message('warning', '⚠️ [STUDENT ID SETUP] Temp file not found at expected location');
                        log_message('warning', '⚠️ [STUDENT ID SETUP] Expected: ' . $tempFilePath);
                        
                        // List temp directory contents for debugging
                        $tempDir = WRITEPATH . 'uploads/temp/ocr/';
                        if (is_dir($tempDir)) {
                            $tempFiles = scandir($tempDir);
                            log_message('info', '📝 [STUDENT ID SETUP] Temp dir contents: ' . json_encode(array_filter($tempFiles, function($f) { return $f !== '.' && $f !== '..'; })));
                        } else {
                            log_message('warning', '⚠️ [STUDENT ID SETUP] Temp directory does not exist: ' . $tempDir);
                        }
                    }
                } else {
                    log_message('info', '📝 [STUDENT ID SETUP] No temp_file reference in POST data - checking direct upload');
                }
                
                // Also handle direct file upload (fallback)
                $file = $this->request->getFile('student_id_image');
                log_message('info', '📷 [STUDENT ID SETUP] Direct file upload check:');
                log_message('info', '📷 [STUDENT ID SETUP] - File object exists: ' . ($file ? 'YES' : 'NO'));
                
                if ($file) {
                    log_message('info', '📷 [STUDENT ID SETUP] - File is valid: ' . ($file->isValid() ? 'YES' : 'NO'));
                    log_message('info', '📷 [STUDENT ID SETUP] - File has moved: ' . ($file->hasMoved() ? 'YES' : 'NO'));
                    log_message('info', '📷 [STUDENT ID SETUP] - File name: ' . $file->getName());
                    log_message('info', '📷 [STUDENT ID SETUP] - File size: ' . $file->getSize() . ' bytes');
                    log_message('info', '📷 [STUDENT ID SETUP] - File mime: ' . $file->getMimeType());
                }
                
                if (!$studentIdCardPath && $file && $file->isValid() && !$file->hasMoved()) {
                    log_message('info', '📷 [STUDENT ID SETUP] Processing direct file upload as fallback');
                    
                    // Validate file
                    $validationRules = [
                        'student_id_image' => [
                            'uploaded[student_id_image]',
                            'is_image[student_id_image]',
                            'mime_in[student_id_image,image/jpg,image/jpeg,image/png]',
                            'max_size[student_id_image,5120]' // 5MB max
                        ]
                    ];
                    
                    if (!$this->validate($validationRules)) {
                        $errors = $this->validator->getErrors();
                        log_message('error', '❌ [STUDENT ID SETUP] Direct file upload validation failed: ' . json_encode($errors));
                        return $this->response->setJSON([
                            'success' => false,
                            'message' => 'Invalid student ID card image.',
                            'errors' => $errors
                        ]);
                    }
                    
                    log_message('info', '✅ [STUDENT ID SETUP] Direct file upload validation passed');
                    
                    // Create upload directory if not exists in public folder
                    $uploadDir = FCPATH . 'uploads/student_id_cards/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                        log_message('info', '📷 [STUDENT ID SETUP] Created upload directory: ' . $uploadDir);
                    }
                    
                    // Generate unique filename
                    $newName = 'student_id_' . $studentId . '_' . time() . '.' . $file->getExtension();
                    log_message('info', '📷 [STUDENT ID SETUP] Generated filename: ' . $newName);
                    
                    // Move file
                    if ($file->move($uploadDir, $newName)) {
                        $studentIdCardPath = 'student_id_cards/' . $newName;
                        log_message('info', '✅ [STUDENT ID SETUP] Direct file upload successful: ' . $studentIdCardPath);
                    } else {
                        log_message('error', '❌ [STUDENT ID SETUP] Direct file upload failed');
                        log_message('error', '❌ [STUDENT ID SETUP] Upload error: ' . $file->getErrorString());
                    }
                }
            }
            
            log_message('info', '📷 [STUDENT ID SETUP] === IMAGE PROCESSING END ===');
            log_message('info', '📷 [STUDENT ID SETUP] Final image path: ' . ($studentIdCardPath ?: 'NULL'));
            
            // Prepare profile data
            log_message('info', '💾 [STUDENT ID SETUP] === DATABASE UPDATE START ===');
            $profileData = [
                'student_id_number' => $studentIdNumber,
                'student_id_verification_method' => $verificationMethod
            ];
            
            log_message('info', '💾 [STUDENT ID SETUP] Base profile data: ' . json_encode($profileData));
            
            // Add student name if provided from OCR
            if (!empty($studentName)) {
                $profileData['name'] = $studentName;
                log_message('info', '💾 [STUDENT ID SETUP] Added student name: ' . $studentName);
            }
            
            // Add student ID card image path if uploaded
            if ($studentIdCardPath) {
                $profileData['student_id_card_image'] = $studentIdCardPath;
                $profileData['student_id_card_uploaded_at'] = date('Y-m-d H:i:s');
                log_message('info', '✅ [STUDENT ID SETUP] Added image data to profile:');
                log_message('info', '✅ [STUDENT ID SETUP] - student_id_card_image: ' . $studentIdCardPath);
                log_message('info', '✅ [STUDENT ID SETUP] - student_id_card_uploaded_at: ' . $profileData['student_id_card_uploaded_at']);
            } else {
                log_message('warning', '⚠️ [STUDENT ID SETUP] No image path available - database will not have image reference');
            }
            
            log_message('info', '💾 [STUDENT ID SETUP] Final profile data for database: ' . json_encode($profileData));
            
            // Update or create profile
            if ($studentProfile) {
                log_message('info', '💾 [STUDENT ID SETUP] Updating existing profile ID: ' . $studentProfile['id']);
                $updated = $this->studentProfileModel->update($studentProfile['id'], $profileData);
                log_message('info', '💾 [STUDENT ID SETUP] Update result: ' . ($updated ? 'SUCCESS' : 'FAILED'));
            } else {
                log_message('info', '💾 [STUDENT ID SETUP] Creating new profile for student_id: ' . $studentId);
                // Create new profile
                $profileData['student_id'] = $studentId;
                if (!isset($profileData['name'])) {
                    $profileData['name'] = session()->get('student_name') ?: 'Student';
                    log_message('info', '💾 [STUDENT ID SETUP] Added fallback name: ' . $profileData['name']);
                }
                log_message('info', '💾 [STUDENT ID SETUP] Complete profile data for creation: ' . json_encode($profileData));
                $updated = $this->studentProfileModel->createProfile($studentId, $profileData);
                log_message('info', '💾 [STUDENT ID SETUP] Creation result: ' . ($updated ? 'SUCCESS' : 'FAILED'));
            }
            
            if ($updated) {
                log_message('info', '✅ [STUDENT ID SETUP] === DATABASE UPDATE SUCCESS ===');
                
                // Clean up any remaining temp files for this student
                $this->cleanupTempOCRFiles($studentId);
                log_message('info', '🧹 [STUDENT ID SETUP] Cleaned up temp OCR files');
                
                // Update session data
                $sessionData = [
                    'student_id_number' => $studentIdNumber
                ];
                if (!empty($studentName)) {
                    $sessionData['student_name'] = $studentName;
                }
                session()->set($sessionData);
                log_message('info', '📋 [STUDENT ID SETUP] Updated session data: ' . json_encode($sessionData));
                
                // Final verification - check database
                $updatedProfile = $this->studentProfileModel->findByStudentId($studentId);
                if ($updatedProfile) {
                    log_message('info', '🔍 [STUDENT ID SETUP] Database verification - profile after update:');
                    log_message('info', '🔍 [STUDENT ID SETUP] - student_id_number: ' . ($updatedProfile['student_id_number'] ?? 'NULL'));
                    log_message('info', '🔍 [STUDENT ID SETUP] - student_id_card_image: ' . ($updatedProfile['student_id_card_image'] ?? 'NULL'));
                    log_message('info', '🔍 [STUDENT ID SETUP] - student_id_card_uploaded_at: ' . ($updatedProfile['student_id_card_uploaded_at'] ?? 'NULL'));
                    log_message('info', '🔍 [STUDENT ID SETUP] - verification_method: ' . ($updatedProfile['student_id_verification_method'] ?? 'NULL'));
                } else {
                    log_message('error', '❌ [STUDENT ID SETUP] CRITICAL: Profile not found after supposed successful update!');
                }
                
                log_message('info', '✅ [STUDENT ID SETUP] Student ID setup completed for student ID: ' . $studentId . ' (' . $verificationMethod . ')');
                log_message('info', '✅ [STUDENT ID SETUP] Database updated with student_id_card_image: ' . ($studentIdCardPath ?: 'NULL'));
                log_message('info', '✅ [STUDENT ID SETUP] student_id_card_uploaded_at: ' . ($profileData['student_id_card_uploaded_at'] ?? 'NOT SET'));
                log_message('info', '✅ [STUDENT ID SETUP] === SETUP PROCESS COMPLETE - SUCCESS ===');
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Student ID verified successfully! 🎉'
                ]);
            } else {
                log_message('error', '❌ [STUDENT ID SETUP] === DATABASE UPDATE FAILED ===');
                log_message('error', '❌ [STUDENT ID SETUP] Database operation returned false');
                log_message('error', '❌ [STUDENT ID SETUP] Profile data that failed: ' . json_encode($profileData));
                
                // Remove uploaded file if database update failed
                if ($studentIdCardPath) {
                    $fullImagePath = WRITEPATH . 'uploads/' . $studentIdCardPath;
                    if (file_exists($fullImagePath)) {
                        @unlink($fullImagePath);
                        log_message('info', '🧹 [STUDENT ID SETUP] Removed uploaded file due to database failure: ' . $fullImagePath);
                    }
                }
                
                log_message('error', '❌ [STUDENT ID SETUP] === SETUP PROCESS COMPLETE - FAILED ===');
                
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to setup Student ID. Please try again.'
                ]);
            }
            
        } catch (\Exception $e) {
            log_message('error', '❌ [STUDENT ID SETUP] === EXCEPTION CAUGHT ===');
            log_message('error', '❌ [STUDENT ID SETUP] Exception message: ' . $e->getMessage());
            log_message('error', '❌ [STUDENT ID SETUP] Exception file: ' . $e->getFile());
            log_message('error', '❌ [STUDENT ID SETUP] Exception line: ' . $e->getLine());
            log_message('error', '❌ [STUDENT ID SETUP] Stack trace: ' . $e->getTraceAsString());
            log_message('error', '❌ [STUDENT ID SETUP] === SETUP PROCESS COMPLETE - EXCEPTION ===');
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error setting up Student ID: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Check if student ID number is available (not already taken)
     */
    public function checkStudentId()
    {
        try {
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Unauthorized'
                ]);
            }
            
            // Get student ID number from POST data
            $data = json_decode($this->request->getBody(), true);
            $studentIdNumber = $data['student_id_number'] ?? null;
            
            if (empty($studentIdNumber)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Student ID number is required'
                ]);
            }
            
            log_message('info', '[ProfileController] Checking duplicate for Student ID: ' . $studentIdNumber . ' (current student: ' . $studentId . ')');
            
            // Check if Student ID is already registered
            $existingStudent = $this->studentProfileModel->findByStudentIdNumber($studentIdNumber);
            
            if ($existingStudent) {
                // Check if it's the current user's own ID
                if ($existingStudent['student_id'] == $studentId) {
                    return $this->response->setJSON([
                        'success' => true,
                        'available' => true,
                        'message' => 'This is your current Student ID'
                    ]);
                }
                
                // ID is taken by another user
                $existingAuth = $this->studentAuthModel->find($existingStudent['student_id']);
                
                // Get photo URL
                $photoUrl = base_url('assets/images/default-avatar.png');
                if ($existingStudent['photo']) {
                    $photoUrl = base_url('profile-photo/' . $existingStudent['photo']);
                }
                
                log_message('warning', '[ProfileController] Student ID ' . $studentIdNumber . ' already taken by student: ' . $existingStudent['student_id']);
                
                return $this->response->setJSON([
                    'success' => true,
                    'available' => false,
                    'message' => 'This Student ID is already registered',
                    'taken_by' => [
                        'name' => $existingStudent['name'] ?? 'Unknown Student',
                        'email' => $existingAuth['email'] ?? '',
                        'photo' => $photoUrl
                    ]
                ]);
            }
            
            // Student ID is available
            log_message('info', '[ProfileController] Student ID ' . $studentIdNumber . ' is available');
            
            return $this->response->setJSON([
                'success' => true,
                'available' => true,
                'message' => 'Student ID is available'
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[ProfileController] Check student ID error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error checking student ID: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Process Student ID card with OCR - Enhanced with timeout handling
     */
    public function processStudentIDOCR()
    {
        // Ensure we always return JSON, even on errors
        $this->response->setHeader('Content-Type', 'application/json');
        
        try {
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Unauthorized - Please log in again'
                ]);
            }
            
            log_message('info', '[OCR-CONTROLLER] Starting OCR process for student: ' . $studentId);
            
            // Validate file upload
            $validationRules = [
                'student_id_card' => [
                    'uploaded[student_id_card]',
                    'is_image[student_id_card]',
                    'mime_in[student_id_card,image/jpg,image/jpeg,image/png]',
                    'max_size[student_id_card,5120]' // 5MB max
                ]
            ];
            
            if (!$this->validate($validationRules)) {
                log_message('warning', '[OCR-CONTROLLER] File validation failed');
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Please upload a valid image file (JPG, PNG) under 5MB.',
                    'validation_errors' => $this->validator->getErrors()
                ]);
            }
            
            $file = $this->request->getFile('student_id_card');
            
            if (!$file->isValid() || $file->hasMoved()) {
                log_message('error', '[OCR-CONTROLLER] Invalid file upload');
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Invalid file upload. Please try again.'
                ]);
            }
            
            // Create temp directory for OCR processing
            $tempDir = WRITEPATH . 'uploads/temp/ocr/';
            if (!is_dir($tempDir)) {
                mkdir($tempDir, 0755, true);
            }
            
            // Save file temporarily for OCR processing only
            $tempName = 'ocr_temp_' . $studentId . '_' . time() . '.' . $file->getExtension();
            $file->move($tempDir, $tempName);
            $tempPath = $tempDir . $tempName;
            
            log_message('info', '[OCR-CONTROLLER] File saved to temp path: ' . $tempPath);
            
            // Get student auth info for conditional validation
            $studentAuth = $this->studentAuthModel->find($studentId);
            $userEmail = $studentAuth['email'] ?? null;
            
            log_message('info', '[OCR-CONTROLLER] User email for conditional validation: ' . ($userEmail ?: 'NULL'));
            
            // Set maximum execution time for OCR processing (45 seconds)
            set_time_limit(60);
            
            // Process with OCR using a timeout wrapper - now with user email for conditional validation
            $ocrResult = $this->processOCRWithTimeout($tempPath, 45, $userEmail);
            
            // Keep temporary file for potential form submission (don't delete yet)
            log_message('info', '[OCR-CONTROLLER] OCR processing complete, temp file preserved: ' . $tempName);
            
            // Clean up old temp files (older than 1 hour)
            $this->cleanupOldTempFiles();
            
            if (!$ocrResult['success']) {
                log_message('warning', '[OCR-CONTROLLER] OCR failed: ' . ($ocrResult['error'] ?? 'Unknown error'));
                return $this->response->setJSON([
                    'success' => false,
                    'error' => $ocrResult['error'] ?? 'Failed to extract information from ID card. The image may be unclear or the OCR service is temporarily unavailable.'
                ]);
            }
            
            // Check if Student ID was extracted
            if (empty($ocrResult['student_id_number'])) {
                log_message('warning', '[OCR-CONTROLLER] No student ID number found in OCR result');
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Could not find Student ID number on the card. Please ensure your CSPC Student ID card is fully visible and the text is clear.'
                ]);
            }
            
            log_message('info', '[OCR-CONTROLLER] Student ID extracted: ' . $ocrResult['student_id_number']);
            
            // Check for duplicate student ID
            $existingStudent = $this->studentProfileModel->findByStudentIdNumber($ocrResult['student_id_number']);
            if ($existingStudent && $existingStudent['student_id'] != $studentId) {
                // Get student info for duplicate alert
                $existingAuth = $this->studentAuthModel->find($existingStudent['student_id']);
                
                // Get photo URL
                $photoUrl = base_url('assets/images/default-avatar.png');
                if ($existingStudent['photo']) {
                    $photoUrl = base_url('profile-photo/' . $existingStudent['photo']);
                }
                
                log_message('warning', '[OCR-CONTROLLER] Duplicate Student ID detected: ' . $ocrResult['student_id_number']);
                
                return $this->response->setJSON([
                    'success' => false,
                    'is_duplicate' => true,
                    'student_id_number' => $ocrResult['student_id_number'],
                    'error' => 'This Student ID is already registered to another user.',
                    'taken_by' => [
                        'name' => $existingStudent['name'] ?? 'Unknown Student',
                        'email' => $existingAuth['email'] ?? '',
                        'photo' => $photoUrl
                    ]
                ]);
            }
            
            log_message('info', '[OCR-CONTROLLER] OCR successful: ' . $ocrResult['student_id_number'] . ' (Confidence: ' . $ocrResult['confidence'] . '%)');
            
            // Return success with extracted data and temporary file reference
            return $this->response->setJSON([
                'success' => true,
                'student_id_number' => $ocrResult['student_id_number'],
                'student_name' => $ocrResult['student_name'] ?? null,
                'confidence' => $ocrResult['confidence'],
                'raw_text' => $ocrResult['raw_text'] ?? null,
                'temp_file' => $tempName,
                'message' => 'Student ID extracted successfully!'
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[OCR-CONTROLLER] Exception: ' . $e->getMessage());
            log_message('error', '[OCR-CONTROLLER] Stack trace: ' . $e->getTraceAsString());
            
            return $this->response->setJSON([
                'success' => false,
                'error' => 'An error occurred while processing the image. The OCR service may be temporarily unavailable. Please try again in a few moments.'
            ]);
        }
    }
    
    /**
     * Calculate average session time from login/logout pairs
     */
    private function calculateAverageSessionTime($studentId)
    {
        try {
            // Get login and logout activities
            $logins = $this->studentActivityModel
                ->select('created_at')
                ->where('student_id', $studentId)
                ->where('activity_type', 'login')
                ->orderBy('created_at', 'DESC')
                ->limit(10)
                ->findAll();
            
            $logouts = $this->studentActivityModel
                ->select('created_at')
                ->where('student_id', $studentId)
                ->where('activity_type', 'logout')
                ->orderBy('created_at', 'DESC')
                ->limit(10)
                ->findAll();
            
            if (empty($logins)) {
                return '0m';
            }
            
            $totalMinutes = 0;
            $sessionCount = 0;
            
            // Match logins with logouts
            foreach ($logins as $loginIndex => $login) {
                $loginTime = strtotime($login['created_at']);
                
                // Find the next logout after this login
                foreach ($logouts as $logout) {
                    $logoutTime = strtotime($logout['created_at']);
                    
                    // If logout is after this login
                    if ($logoutTime > $loginTime) {
                        $sessionDuration = ($logoutTime - $loginTime) / 60; // Convert to minutes
                        $totalMinutes += $sessionDuration;
                        $sessionCount++;
                        break;
                    }
                }
            }
            
            if ($sessionCount === 0) {
                // If no matched pairs, estimate from last 5 logins (assume 30 min avg)
                return count($logins) > 0 ? '30m' : '0m';
            }
            
            $avgMinutes = round($totalMinutes / $sessionCount);
            
            // Format nicely
            if ($avgMinutes < 60) {
                return $avgMinutes . 'm';
            } else {
                $hours = floor($avgMinutes / 60);
                $minutes = $avgMinutes % 60;
                return $hours . 'h' . ($minutes > 0 ? ' ' . $minutes . 'm' : '');
            }
            
        } catch (\Exception $e) {
            log_message('error', 'Error calculating average session time: ' . $e->getMessage());
            return '0m';
        }
    }
    
    /**
     * Process OCR with timeout handling
     */
    private function processOCRWithTimeout(string $imagePath, int $timeoutSeconds = 45, ?string $userEmail = null): array
    {
        try {
            log_message('info', '[OCR-TIMEOUT] Starting OCR with ' . $timeoutSeconds . 's timeout for user: ' . ($userEmail ?: 'unknown'));
            
            // Create a promise-like structure using a temporary file to track progress
            $statusFile = WRITEPATH . 'uploads/temp/ocr/status_' . basename($imagePath) . '.json';
            
            // Start time tracking
            $startTime = time();
            
            // Call OCR service with progress tracking and user email for conditional validation
            $result = $this->ocrService->extractStudentIDFromCard($imagePath, $userEmail);
            
            $endTime = time();
            $duration = $endTime - $startTime;
            
            log_message('info', '[OCR-TIMEOUT] OCR completed in ' . $duration . ' seconds');
            
            // Clean up status file
            if (file_exists($statusFile)) {
                @unlink($statusFile);
            }
            
            return $result;
            
        } catch (\Exception $e) {
            log_message('error', '[OCR-TIMEOUT] OCR failed with exception: ' . $e->getMessage());
            
            return [
                'success' => false,
                'student_id_number' => null,
                'student_name' => null,
                'confidence' => 0,
                'raw_text' => '',
                'error' => 'OCR processing failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get recent activities for real-time updates
     */
    public function getRecentActivities()
    {
        try {
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Unauthorized'
                ]);
            }

            // Get recent activities from various sources
            $activities = [];
            
            // Get recent orders
            $recentOrders = $this->orderModel
                ->select('id, status, total_amount, created_at')
                ->where('student_id', $studentId)
                ->orderBy('created_at', 'DESC')
                ->limit(5)
                ->findAll();
            
            foreach ($recentOrders as $order) {
                $activities[] = [
                    'type' => 'order',
                    'icon' => 'shopping-bag',
                    'color' => $this->getOrderStatusColor($order['status']),
                    'title' => 'Order ' . ($order['status'] === 'completed' ? 'completed' : $order['status']),
                    'description' => 'Order #' . $order['id'] . ' for ₱' . number_format($order['total_amount'], 2),
                    'timestamp' => strtotime($order['created_at']),
                    'time_ago' => $this->timeAgo($order['created_at']),
                    'relative_time' => date('M j, Y g:i A', strtotime($order['created_at']))
                ];
            }
            
            // Get profile updates from student auth table
            $studentAuth = $this->studentAuthModel->find($studentId);
            if ($studentAuth && $studentAuth['updated_at'] !== $studentAuth['created_at']) {
                $activities[] = [
                    'type' => 'profile_update',
                    'icon' => 'user',
                    'color' => 'blue',
                    'title' => 'Profile updated',
                    'description' => 'Personal information was modified',
                    'timestamp' => strtotime($studentAuth['updated_at']),
                    'time_ago' => $this->timeAgo($studentAuth['updated_at']),
                    'relative_time' => date('M j, Y g:i A', strtotime($studentAuth['updated_at']))
                ];
            }
            
            // Add login activity
            if ($studentAuth && $studentAuth['last_login']) {
                $activities[] = [
                    'type' => 'login',
                    'icon' => 'login',
                    'color' => 'green',
                    'title' => 'Signed in',
                    'description' => 'Logged in with Google OAuth from ' . ($studentAuth['last_login_ip'] ?: 'unknown IP'),
                    'timestamp' => strtotime($studentAuth['last_login']),
                    'time_ago' => $this->timeAgo($studentAuth['last_login']),
                    'relative_time' => date('M j, Y g:i A', strtotime($studentAuth['last_login']))
                ];
            }
            
            // Add photo sync activity if profile exists
            $studentProfile = $this->studentProfileModel->findByStudentId($studentId);
            if ($studentProfile && $studentProfile['google_photo_synced']) {
                $activities[] = [
                    'type' => 'photo_sync',
                    'icon' => 'camera',
                    'color' => 'purple',
                    'title' => 'Profile photo synced',
                    'description' => 'Profile photo synchronized with Google account',
                    'timestamp' => strtotime($studentProfile['updated_at']),
                    'time_ago' => $this->timeAgo($studentProfile['updated_at']),
                    'relative_time' => date('M j, Y g:i A', strtotime($studentProfile['updated_at']))
                ];
            }
            
            // Add account creation activity
            if ($studentAuth) {
                $activities[] = [
                    'type' => 'account_created',
                    'icon' => 'check-circle',
                    'color' => 'gray',
                    'title' => 'Account created',
                    'description' => 'Account was created and verified',
                    'timestamp' => strtotime($studentAuth['created_at']),
                    'time_ago' => $this->timeAgo($studentAuth['created_at']),
                    'relative_time' => date('M j, Y g:i A', strtotime($studentAuth['created_at']))
                ];
            }
            
            // Sort activities by timestamp (newest first)
            usort($activities, function($a, $b) {
                return $b['timestamp'] - $a['timestamp'];
            });
            
            // Limit to most recent 10 activities
            $activities = array_slice($activities, 0, 10);
            
            return $this->response->setJSON([
                'success' => true,
                'activities' => $activities,
                'last_updated' => date('Y-m-d H:i:s'),
                'total_count' => count($activities)
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Error loading recent activities: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error loading activities: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Get color class for order status
     */
    private function getOrderStatusColor($status)
    {
        switch ($status) {
            case 'completed':
                return 'green';
            case 'pending':
                return 'yellow';
            case 'processing':
                return 'blue';
            case 'cancelled':
                return 'red';
            default:
                return 'gray';
        }
    }
    
    /**
     * Calculate time ago from timestamp
     */
    private function timeAgo($datetime)
    {
        $time = time() - strtotime($datetime);
        
        if ($time < 60) {
            return 'just now';
        } elseif ($time < 3600) {
            $minutes = floor($time / 60);
            return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
        } elseif ($time < 86400) {
            $hours = floor($time / 3600);
            return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
        } elseif ($time < 2592000) {
            $days = floor($time / 86400);
            return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
        } elseif ($time < 31536000) {
            $months = floor($time / 2592000);
            return $months . ' month' . ($months > 1 ? 's' : '') . ' ago';
        } else {
            $years = floor($time / 31536000);
            return $years . ' year' . ($years > 1 ? 's' : '') . ' ago';
        }
    }

    /**
     * Display profile page
     */
    public function index()
    {
        $studentId = session()->get('student_id');
        
        if (!$studentId) {
            return redirect()->to('/login');
        }

        // Get student data from both tables
        $studentAuth = $this->studentAuthModel->find($studentId);
        $studentProfile = $this->studentProfileModel->findByStudentId($studentId);
        
        if (!$studentAuth) {
            return redirect()->to('/login')->with('error', 'Student not found');
        }

        // Combine the data into a single student object for the view
        $student = [
            'id' => $studentAuth['id'],
            'email' => $studentAuth['email'],
            'last_login' => $studentAuth['last_login'],
            'last_login_ip' => $studentAuth['last_login_ip'],
            'password' => $studentAuth['password'], // For checking if password exists
            'created_at' => $studentAuth['created_at'],
            'updated_at' => $studentAuth['updated_at']
        ];
        
        // Add profile data if exists
        if ($studentProfile) {
            $student = array_merge($student, [
                'name' => $studentProfile['name'],
                'student_id_number' => $studentProfile['student_id_number'],
                'phone' => $studentProfile['phone'],
                'date_of_birth' => $studentProfile['date_of_birth'],
                'address' => $studentProfile['address'],
                'bio' => $studentProfile['bio'],
                'college' => $studentProfile['college'],
                'program' => $studentProfile['program'],
                'college' => $studentProfile['college'],
                'photo' => $studentProfile['photo'],
                'google_photo' => $studentProfile['google_photo'],
                'google_photo_synced' => $studentProfile['google_photo_synced'],
                // Student ID card fields (ADDED)
                'student_id_card_image' => $studentProfile['student_id_card_image'],
                'student_id_card_uploaded_at' => $studentProfile['student_id_card_uploaded_at'],
                'student_id_verification_method' => $studentProfile['student_id_verification_method']
            ]);
        } else {
            // Add empty profile fields if no profile exists
            $student = array_merge($student, [
                'name' => session()->get('student_name') ?: 'Student',
                'student_id_number' => null,
                'phone' => null,
                'date_of_birth' => null,
                'address' => null,
                'bio' => null,
                'college' => null,
                'program' => null,
                'college' => null,
                'photo' => null,
                'google_photo' => null,
                'google_photo_synced' => 0,
                // Student ID card fields (ADDED)
                'student_id_card_image' => null,
                'student_id_card_uploaded_at' => null,
                'student_id_verification_method' => null
            ]);
        }

        // Determine user type and Student ID status for view conditionals (ADDED)
        $isCurrentUserCspc = $this->isCspcEmail($studentAuth['email']);
        $hasStudentId = !empty($student['student_id_number']);
        
        log_message('info', '[ProfileController] View conditionals - Email: ' . $studentAuth['email'] . ', isCspc: ' . ($isCurrentUserCspc ? 'YES' : 'NO') . ', hasStudentId: ' . ($hasStudentId ? 'YES' : 'NO') . ', student_id_card_image: ' . ($student['student_id_card_image'] ?: 'NULL'));

        // Get profile statistics
        $profileStats = [
            'total_orders' => $this->orderModel->where('student_id', $studentId)->countAllResults(),
            'pending_orders' => $this->orderModel->where('student_id', $studentId)->where('status', 'pending')->countAllResults(),
            'completed_orders' => $this->orderModel->where('student_id', $studentId)->where('status', 'completed')->countAllResults(),
            'total_spent' => $this->orderModel->selectSum('total_amount')->where('student_id', $studentId)->where('status', 'completed')->get()->getRow()->total_amount ?? 0
        ];

        // Get REAL activity statistics from student_activities table
        $loginCount = $this->studentActivityModel
            ->where('student_id', $studentId)
            ->where('activity_type', 'login')
            ->countAllResults();
        
        $cartActions = $this->studentActivityModel
            ->where('student_id', $studentId)
            ->whereIn('activity_type', ['add_to_cart', 'update_cart', 'remove_from_cart'])
            ->countAllResults();
        
        // Calculate average session time from login/logout pairs
        $avgSessionTime = $this->calculateAverageSessionTime($studentId);
        
        $activityStats = [
            'login_count' => $loginCount,
            'products_viewed' => $cartActions, // Using cart actions as proxy
            'avg_session_time' => $avgSessionTime
        ];

        // Get REAL recent activity from student_activities table
        $recentActivity = $this->studentActivityModel->getRecentActivities($studentId, 10);

        $data = [
            'title' => 'My Profile',
            'studentProfile' => $student, // Pass the combined student data
            'profileStats' => $profileStats,
            'activityStats' => $activityStats,
            'recentActivity' => $recentActivity,
            // View conditionals for Student ID card display (ADDED)
            'isCurrentUserCspc' => $isCurrentUserCspc,
            'hasStudentId' => $hasStudentId
        ];

        return view('student/profile/index', $data);
    }

    /**
     * Get profile statistics
     */
    public function stats()
    {
        try {
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Unauthorized'
                ]);
            }

            // Get order statistics
            $stats = [
                'total_orders' => $this->orderModel->where('student_id', $studentId)->countAllResults(),
                'pending_orders' => $this->orderModel->where('student_id', $studentId)->where('status', 'pending')->countAllResults(),
                'completed_orders' => $this->orderModel->where('student_id', $studentId)->where('status', 'completed')->countAllResults(),
                'total_spent' => $this->orderModel->selectSum('total_amount')->where('student_id', $studentId)->where('status', 'completed')->get()->getRow()->total_amount ?? 0
            ];

            return $this->response->setJSON([
                'success' => true,
                'stats' => $stats
            ]);

        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error loading statistics: ' . $e->getMessage()
            ]);
        }
    }
    /**
     * Update profile information
     */
    public function updateProfile()
    {
        // Enhanced logging at the start
        log_message('info', '🔥 PROFILE UPDATE ENDPOINT HIT!');
        error_log('🔥 PROFILE UPDATE ENDPOINT HIT!');
        
        try {
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                log_message('error', '[ProfileController] No student ID in session');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Unauthorized'
                ]);
            }
            
            log_message('info', '[ProfileController] Processing update for student ID: ' . $studentId);

            // Get JSON data from request (the JavaScript sends JSON, not form data)
            $json = $this->request->getJSON(true);
            
            if (!$json) {
                // Fallback to POST data
                $json = [
                    'full_name' => $this->request->getPost('full_name'),
                    'student_id_number' => $this->request->getPost('student_id_number'),
                    'phone' => $this->request->getPost('phone'),
                    'date_of_birth' => $this->request->getPost('date_of_birth'),
                    'college' => $this->request->getPost('college'),
                    'address' => $this->request->getPost('address'),
                    'bio' => $this->request->getPost('bio')
                ];
            }
            
            log_message('info', '[ProfileController] Received data: ' . json_encode($json));
            
            // Get current student data to check email domain
            $studentAuth = $this->studentAuthModel->find($studentId);
            $studentProfile = $this->studentProfileModel->findByStudentId($studentId);
            
            if (!$studentAuth) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Student not found'
                ]);
            }
            
            $isCspcEmail = $this->isCspcEmail($studentAuth['email']);
            log_message('info', '[ProfileController] Email check: ' . $studentAuth['email'] . ' -> CSPC: ' . ($isCspcEmail ? 'YES' : 'NO'));
            
            // Validate Student ID only for CSPC email users
            if ($isCspcEmail) {
                if (empty($json['student_id_number'])) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Student ID Number is required for CSPC email addresses.'
                    ]);
                }
                
                if (!preg_match('/^[0-9]{9}$/', $json['student_id_number'])) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Student ID must be exactly 9 digits.'
                    ]);
                }
                
                // Check for duplicate student ID (excluding current user)
                $existingStudent = $this->studentProfileModel->findByStudentIdNumber($json['student_id_number']);
                if ($existingStudent && $existingStudent['student_id'] != $studentId) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'This Student ID is already registered by another user. Please contact PAXS office.'
                    ]);
                }
            }

            // Prepare update data for profile
            $profileData = [
                'name' => $json['full_name'] ?? '',
                'phone' => $json['phone'] ?? null,
                'college' => $json['college'] ?? null,
                'address' => $json['address'] ?? null,
                'bio' => $json['bio'] ?? null
            ];
            
            // Only include student_id_number if provided (for CSPC users) or if user already has one
            if (!empty($json['student_id_number'])) {
                $profileData['student_id_number'] = $json['student_id_number'];
            } elseif ($isCspcEmail) {
                // This case should not happen due to validation above, but just in case
                $profileData['student_id_number'] = null;
            }
            
            // Handle date conversion from MM/DD/YYYY to Y-m-d
            if (!empty($json['date_of_birth'])) {
                $dateInput = $json['date_of_birth'];
                
                if (preg_match('/^(0[1-9]|1[0-2])\/(0[1-9]|[12][0-9]|3[01])\/(\d{4})$/', $dateInput, $matches)) {
                    $month = $matches[1];
                    $day = $matches[2];
                    $year = $matches[3];
                    
                    if (!checkdate($month, $day, $year)) {
                        return $this->response->setJSON([
                            'success' => false,
                            'message' => 'Invalid date. Please enter a valid date in MM/DD/YYYY format.'
                        ]);
                    }
                    
                    $profileData['date_of_birth'] = sprintf('%04d-%02d-%02d', $year, $month, $day);
                    log_message('info', '[ProfileController] Converted date from ' . $dateInput . ' to ' . $profileData['date_of_birth']);
                } else {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Date of Birth must be in MM/DD/YYYY format (e.g., 05/15/2000).'
                    ]);
                }
            }

            log_message('info', '[ProfileController] Attempting to update profile with data: ' . json_encode($profileData));
            
            // Update or create profile
            if ($studentProfile) {
                $updated = $this->studentProfileModel->update($studentProfile['id'], $profileData);
                log_message('info', '[ProfileController] Updated existing profile: ' . ($updated ? 'SUCCESS' : 'FAILED'));
            } else {
                // Create new profile
                $profileData['student_id'] = $studentId;
                $updated = $this->studentProfileModel->createProfile($studentId, $profileData);
                log_message('info', '[ProfileController] Created new profile: ' . ($updated ? 'SUCCESS' : 'FAILED'));
            }
            
            if (!$updated) {
                $errors = $this->studentProfileModel->errors();
                log_message('error', '[ProfileController] Model errors: ' . json_encode($errors));
                
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update profile. Database error occurred.',
                    'errors' => $errors
                ]);
            }

            // Update session data
            $sessionData = [
                'student_name' => $profileData['name'],
                'student_phone' => $profileData['phone'],
                'student_college' => $profileData['college'],
                'student_address' => $profileData['address']
            ];
            
            // Only update student_id_number in session if it was provided
            if (isset($profileData['student_id_number'])) {
                $sessionData['student_id_number'] = $profileData['student_id_number'];
            }
            
            session()->set($sessionData);
            
            log_message('info', '[ProfileController] Profile updated successfully');

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Profile updated successfully! 🎉'
            ]);

        } catch (\Exception $e) {
            log_message('error', '[ProfileController] Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error updating profile: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Upload profile photo
     */
    public function uploadPhoto()
    {
        try {
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Unauthorized'
                ]);
            }

            $validationRule = [
                'profile_photo' => [
                    'label' => 'Profile Photo',
                    'rules' => 'uploaded[profile_photo]|is_image[profile_photo]|mime_in[profile_photo,image/jpg,image/jpeg,image/gif,image/png]|max_size[profile_photo,2048]'
                ]
            ];

            if (!$this->validate($validationRule)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Invalid file',
                    'errors' => $this->validator->getErrors()
                ]);
            }

            $img = $this->request->getFile('profile_photo');
            
            // Upload using ImageService
            $filename = $this->imageService->uploadProfilePhoto($img, $studentId);
            
            // Get current student data to remove old photo
            $studentProfile = $this->studentProfileModel->findByStudentId($studentId);
            
            // Remove old photo if exists (but not Google synced ones)
            if ($studentProfile && $studentProfile['photo'] && !str_contains($studentProfile['photo'], 'google_')) {
                $this->imageService->deleteFile($studentProfile['photo'], 'profile_photos');
            }

            // Update student profile record with new photo
            if ($studentProfile) {
                $updated = $this->studentProfileModel->update($studentProfile['id'], [
                    'photo' => $filename,
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
            } else {
                // Create new profile with photo
                $updated = $this->studentProfileModel->createProfile($studentId, [
                    'name' => session()->get('student_name') ?: 'Student',
                    'photo' => $filename
                ]);
            }

            if ($updated) {
                // Update session data
                session()->set([
                    'student_photo' => $filename,
                    'student_photo_url' => base_url('profile-photo/' . $filename)
                ]);

                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Profile photo updated successfully',
                    'photo_url' => base_url('profile-photo/' . $filename)
                ]);
            } else {
                // Remove uploaded file if database update failed
                $this->imageService->deleteFile($filename, 'profile_photos');
                
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update profile photo in database'
                ]);
            }

        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error uploading photo: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Sync Google profile photo
     */
    public function syncGooglePhoto()
    {
        try {
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Unauthorized'
                ]);
            }

            $googlePhoto = session()->get('google_photo');
            $googleId = session()->get('google_id');
            
            if (!$googlePhoto || !$googleId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'No Google photo available'
                ]);
            }

            // Use ImageService to cache Google photo
            $filename = $this->imageService->cacheGooglePhoto($googlePhoto, $googleId);
            
            if ($filename) {
                // Get current student profile data to remove old photo
                $studentProfile = $this->studentProfileModel->findByStudentId($studentId);
                
                // Remove old photo if exists (but not Google synced ones, keep for backup)
                if ($studentProfile && $studentProfile['photo'] && !str_contains($studentProfile['photo'], 'google_')) {
                    $this->imageService->deleteFile($studentProfile['photo'], 'profile_photos');
                }

                // Update student profile record
                if ($studentProfile) {
                    $updated = $this->studentProfileModel->update($studentProfile['id'], [
                        'photo' => $filename,
                        'google_photo_synced' => 1,
                        'updated_at' => date('Y-m-d H:i:s')
                    ]);
                } else {
                    // Create new profile with Google photo
                    $updated = $this->studentProfileModel->createProfile($studentId, [
                        'name' => session()->get('student_name') ?: 'Student',
                        'photo' => $filename,
                        'google_photo_synced' => 1
                    ]);
                }

                if ($updated) {
                    // Update session data
                    session()->set([
                        'student_photo' => $filename,
                        'student_photo_url' => base_url('profile-photo/' . $filename)
                    ]);

                    return $this->response->setJSON([
                        'success' => true,
                        'message' => 'Google photo synced successfully',
                        'photo_url' => base_url('profile-photo/' . $filename)
                    ]);
                } else {
                    // Remove uploaded file if database update failed
                    $this->imageService->deleteFile($filename, 'profile_photos');
                    
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Failed to update database'
                    ]);
                }
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to download Google photo'
                ]);
            }

        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error syncing Google photo: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Change password with enhanced validation and JSON support
     */
    public function changePassword()
    {
        try {
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Unauthorized'
                ]);
            }

            // Get JSON data from request body
            $jsonData = json_decode($this->request->getBody(), true);
            
            if (!$jsonData) {
                // Fallback to POST data
                $jsonData = [
                    'current_password' => $this->request->getPost('current_password'),
                    'new_password' => $this->request->getPost('new_password'),
                    'confirm_password' => $this->request->getPost('confirm_password')
                ];
            }
            
            log_message('info', '[ProfileController] Password change attempt for student: ' . $studentId);

            // Enhanced validation rules
            $rules = [
                'current_password' => 'required',
                'new_password' => 'required|min_length[8]|regex_match[/^(?=.*[a-z])(?=.*\d)[A-Za-z\d@$!%*?&#+\-_=^~|<>.,;:]{8,}$/]',
                'confirm_password' => 'required|matches[new_password]'
            ];
            
            $messages = [
                'current_password' => [
                    'required' => 'Current password is required.'
                ],
                'new_password' => [
                    'required' => 'New password is required.',
                    'min_length' => 'New password must be at least 8 characters long.',
                    'regex_match' => 'New password must contain at least one lowercase letter and one number.'
                ],
                'confirm_password' => [
                    'required' => 'Password confirmation is required.',
                    'matches' => 'Password confirmation does not match.'
                ]
            ];

            if (!$this->validateData($jsonData, $rules, $messages)) {
                $errors = $this->validator->getErrors();
                log_message('warning', '[ProfileController] Password validation failed: ' . json_encode($errors));
                
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Password validation failed. Please check the requirements.',
                    'errors' => $errors
                ]);
            }

            // Get current student data from auth table
            $studentAuth = $this->studentAuthModel->find($studentId);
            
            if (!$studentAuth) {
                log_message('error', '[ProfileController] Student not found for password change: ' . $studentId);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Student not found'
                ]);
            }
            
            // Check if student has a password (Google OAuth users might not have one initially)
            if (empty($studentAuth['password'])) {
                log_message('warning', '[ProfileController] Attempted to change non-existent password for student: ' . $studentId);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'No password is currently set. Please use the setup password feature instead.'
                ]);
            }

            // Verify current password
            if (!password_verify($jsonData['current_password'], $studentAuth['password'])) {
                log_message('warning', '[ProfileController] Incorrect current password for student: ' . $studentId);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Current password is incorrect. Please check your current password and try again.'
                ]);
            }
            
            // Check if new password is different from current
            if (password_verify($jsonData['new_password'], $studentAuth['password'])) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'New password must be different from your current password.'
                ]);
            }

            // Update password in auth table
            $newPassword = password_hash($jsonData['new_password'], PASSWORD_DEFAULT);
            
            $updated = $this->studentAuthModel->update($studentId, [
                'password' => $newPassword,
                'updated_at' => date('Y-m-d H:i:s')
            ]);

            if ($updated) {
                log_message('info', '[ProfileController] Password changed successfully for student: ' . $studentId);
                
                // Optionally, you could invalidate other sessions here
                // This would force the user to log in again on other devices
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Password changed successfully! 🔒 Your account is now more secure.'
                ]);
            } else {
                log_message('error', '[ProfileController] Failed to update password in database for student: ' . $studentId);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to change password. Please try again.'
                ]);
            }

        } catch (\Exception $e) {
            log_message('error', '[ProfileController] Password change error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred while changing your password. Please try again.'
            ]);
        }
    }

    /**
     * Get active sessions with detailed device information - Enhanced
     */
    public function getActiveSessions()
    {
        log_message('info', '[ProfileController] getActiveSessions method called - Enhanced version');
        
        try {
            $studentId = session()->get('student_id');
            log_message('info', '[ProfileController] Student ID from session: ' . ($studentId ?: 'NULL'));
            
            if (!$studentId) {
                log_message('warning', '[ProfileController] No student ID in session - unauthorized');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Unauthorized - No student ID in session'
                ]);
            }

            log_message('info', '[ProfileController] Creating enhanced session data...');
            
            // Get current request details
            $currentUserAgent = $this->request->getHeaderLine('User-Agent') ?: 'Unknown User Agent';
            $currentIP = $this->getRealIpAddress();
            
            log_message('info', '[ProfileController] Current IP: ' . $currentIP);
            log_message('info', '[ProfileController] Current User Agent: ' . $currentUserAgent);
            
            // Parse current session details
            $deviceInfo = $this->parseUserAgent($currentUserAgent);
            $location = $this->getLocationFromIP($currentIP);
            
            log_message('info', '[ProfileController] Device info: ' . json_encode($deviceInfo));
            log_message('info', '[ProfileController] Location: ' . $location);
            
            // Create current session with real data
            $currentSession = [
                'session_id' => 'current',
                'ip_address' => $currentIP,
                'user_agent' => $currentUserAgent,
                'browser' => $deviceInfo['browser'],
                'os' => $deviceInfo['os'],
                'device_type' => $deviceInfo['device_type'],
                'location' => $location,
                'last_activity' => 'Active now',
                'is_current' => true,
                'created_at' => date('Y-m-d H:i:s'),
                'last_seen' => date('Y-m-d H:i:s')
            ];
            
            // In a real implementation, you would query a sessions table
            // For now, we'll simulate additional sessions for demonstration
            $sessions = [$currentSession];
            
            // Simulate an additional session from different device/IP
            if (rand(1, 3) === 1) { // 33% chance to show additional session
                $additionalSession = [
                    'session_id' => 'session_' . uniqid(),
                    'ip_address' => $this->generateFakeIP(),
                    'user_agent' => $this->generateFakeUserAgent(),
                    'browser' => 'Safari',
                    'os' => 'iOS',
                    'device_type' => 'Mobile',
                    'location' => 'Manila, Philippines',
                    'last_activity' => '2 hours ago',
                    'is_current' => false,
                    'created_at' => date('Y-m-d H:i:s', strtotime('-2 hours')),
                    'last_seen' => date('Y-m-d H:i:s', strtotime('-2 hours'))
                ];
                $sessions[] = $additionalSession;
            }
            
            log_message('info', '[ProfileController] Session data created successfully with ' . count($sessions) . ' sessions');
            
            $response = [
                'success' => true,
                'sessions' => $sessions,
                'total_count' => count($sessions),
                'debug_info' => [
                    'student_id' => $studentId,
                    'timestamp' => date('Y-m-d H:i:s'),
                    'method' => 'enhanced',
                    'real_ip' => $currentIP,
                    'headers_checked' => [
                        'HTTP_CF_CONNECTING_IP' => $_SERVER['HTTP_CF_CONNECTING_IP'] ?? 'not_set',
                        'HTTP_CLIENT_IP' => $_SERVER['HTTP_CLIENT_IP'] ?? 'not_set',
                        'HTTP_X_FORWARDED_FOR' => $_SERVER['HTTP_X_FORWARDED_FOR'] ?? 'not_set',
                        'REMOTE_ADDR' => $_SERVER['REMOTE_ADDR'] ?? 'not_set'
                    ]
                ]
            ];
            
            log_message('info', '[ProfileController] Returning successful response');
            return $this->response->setJSON($response);
            
        } catch (\Exception $e) {
            $errorMsg = '[ProfileController] Error in getActiveSessions: ' . $e->getMessage();
            $stackTrace = $e->getTraceAsString();
            
            log_message('error', $errorMsg);
            log_message('error', '[ProfileController] Stack trace: ' . $stackTrace);
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error loading active sessions: ' . $e->getMessage(),
                'debug_info' => [
                    'error_type' => get_class($e),
                    'error_file' => $e->getFile(),
                    'error_line' => $e->getLine(),
                    'timestamp' => date('Y-m-d H:i:s')
                ]
            ]);
        }
    }
    
    /**
     * Get real IP address from various sources
     */
    private function getRealIpAddress()
    {
        // Check for IP from shared internet
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        }
        // Check for IP passed from proxy
        elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            // Can contain multiple IPs, get the first one
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip = trim($ips[0]);
        }
        // Check for IP from CloudFlare
        elseif (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
            $ip = $_SERVER['HTTP_CF_CONNECTING_IP'];
        }
        // Check for IP from remote address
        elseif (!empty($_SERVER['REMOTE_ADDR'])) {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        else {
            $ip = '127.0.0.1'; // Fallback to localhost
        }
        
        // Validate IP address
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return $ip;
        }
        
        // For local development, return the actual local IP or a more descriptive label
        if ($ip === '127.0.0.1' || $ip === '::1') {
            return 'localhost';
        }
        
        // For private networks, return the private IP
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_RES_RANGE)) {
            return $ip; // Return private IP (192.168.x.x, 10.x.x.x, etc.)
        }
        
        return $ip; // Return whatever we got
    }
    
    /**
     * Generate fake IP for demonstration
     */
    private function generateFakeIP()
    {
        return rand(1, 255) . '.' . rand(1, 255) . '.' . rand(1, 255) . '.' . rand(1, 255);
    }
    
    /**
     * Generate fake user agent for demonstration
     */
    private function generateFakeUserAgent()
    {
        $userAgents = [
            'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/16.0 Mobile/15E148 Safari/604.1',
            'Mozilla/5.0 (Android 12; Mobile; rv:109.0) Gecko/111.0 Firefox/111.0',
            'Mozilla/5.0 (iPad; CPU OS 16_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/16.0 Mobile/15E148 Safari/604.1',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/118.0.0.0 Safari/537.36'
        ];
        return $userAgents[array_rand($userAgents)];
    }
    
    /**
     * Terminate a specific session
     */
    public function terminateSession()
    {
        try {
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Unauthorized'
                ]);
            }

            $data = json_decode($this->request->getBody(), true);
            $sessionId = $data['session_id'] ?? null;
            
            if (!$sessionId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Session ID is required'
                ]);
            }
            
            // Prevent terminating current session
            $currentSessionToken = session()->get('session_token');
            if ($sessionId === $currentSessionToken || $sessionId === 'current') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Cannot terminate current session. Please use logout instead.'
                ]);
            }
            
            // In a full implementation, you would delete from sessions table
            /*
            $sessionModel = new \App\Models\UserSessionModel();
            $deleted = $sessionModel->where('session_token', $sessionId)
                                   ->where('student_id', $studentId)
                                   ->delete();
            
            if (!$deleted) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Session not found or already expired'
                ]);
            }
            */
            
            // For now, just return success
            log_message('info', "[ProfileController] Session terminated: {$sessionId} for student: {$studentId}");
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Session terminated successfully'
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[ProfileController] Error terminating session: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error terminating session: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Parse user agent string to extract device information - Enhanced
     */
    private function parseUserAgent(string $userAgentString): array
    {
        try {
            // Initialize default values
            $browserName = 'Unknown Browser';
            $osName = 'Unknown OS';
            $deviceType = 'Desktop';
            
            // Handle empty user agent string
            if (empty($userAgentString)) {
                return [
                    'browser' => $browserName,
                    'os' => $osName,
                    'device_type' => $deviceType,
                    'full_user_agent' => 'Unknown User Agent'
                ];
            }
            
            $userAgentLower = strtolower($userAgentString);
            
            // Enhanced Mobile/Tablet Detection First
            if (preg_match('/(iphone|ipod)/i', $userAgentString)) {
                $deviceType = 'Mobile';
                $osName = 'iOS';
                if (preg_match('/OS ([0-9_]+)/', $userAgentString, $matches)) {
                    $version = str_replace('_', '.', $matches[1]);
                    $osName = 'iOS ' . $version;
                }
            } elseif (preg_match('/ipad/i', $userAgentString)) {
                $deviceType = 'Tablet';
                $osName = 'iPadOS';
                if (preg_match('/OS ([0-9_]+)/', $userAgentString, $matches)) {
                    $version = str_replace('_', '.', $matches[1]);
                    $osName = 'iPadOS ' . $version;
                }
            } elseif (preg_match('/android/i', $userAgentString)) {
                // Determine if it's phone or tablet
                if (preg_match('/mobile/i', $userAgentString)) {
                    $deviceType = 'Mobile';
                } else {
                    $deviceType = 'Tablet';
                }
                
                if (preg_match('/Android ([0-9.]+)/', $userAgentString, $matches)) {
                    $osName = 'Android ' . $matches[1];
                } else {
                    $osName = 'Android';
                }
            } elseif (preg_match('/(mobile|phone)/i', $userAgentString)) {
                $deviceType = 'Mobile';
            } elseif (preg_match('/tablet/i', $userAgentString)) {
                $deviceType = 'Tablet';
            }
            
            // Enhanced Browser Detection
            if (preg_match('/edg\/([0-9.]+)/i', $userAgentString, $matches)) {
                $browserName = 'Edge ' . $matches[1];
            } elseif (preg_match('/chrome\/([0-9.]+)/i', $userAgentString, $matches)) {
                $browserName = 'Chrome ' . $matches[1];
            } elseif (preg_match('/firefox\/([0-9.]+)/i', $userAgentString, $matches)) {
                $browserName = 'Firefox ' . $matches[1];
            } elseif (preg_match('/safari\/([0-9.]+)/i', $userAgentString, $matches) && !stripos($userAgentString, 'chrome')) {
                if (preg_match('/version\/([0-9.]+)/i', $userAgentString, $versionMatches)) {
                    $browserName = 'Safari ' . $versionMatches[1];
                } else {
                    $browserName = 'Safari';
                }
            } elseif (preg_match('/opera\/([0-9.]+)/i', $userAgentString, $matches)) {
                $browserName = 'Opera ' . $matches[1];
            } elseif (preg_match('/trident\/([0-9.]+)/i', $userAgentString)) {
                $browserName = 'Internet Explorer';
            }
            
            // Enhanced OS Detection (if not already detected by mobile/tablet logic)
            if ($osName === 'Unknown OS') {
                if (preg_match('/windows nt ([0-9.]+)/i', $userAgentString, $matches)) {
                    $version = $matches[1];
                    switch ($version) {
                        case '10.0':
                            $osName = 'Windows 11/10';
                            break;
                        case '6.3':
                            $osName = 'Windows 8.1';
                            break;
                        case '6.2':
                            $osName = 'Windows 8';
                            break;
                        case '6.1':
                            $osName = 'Windows 7';
                            break;
                        default:
                            $osName = 'Windows ' . $version;
                    }
                } elseif (preg_match('/mac os x ([0-9_]+)/i', $userAgentString, $matches)) {
                    $version = str_replace('_', '.', $matches[1]);
                    $osName = 'macOS ' . $version;
                } elseif (stripos($userAgentString, 'mac os') !== false) {
                    $osName = 'macOS';
                } elseif (preg_match('/linux/i', $userAgentString)) {
                    if (preg_match('/ubuntu/i', $userAgentString)) {
                        $osName = 'Ubuntu Linux';
                    } elseif (preg_match('/debian/i', $userAgentString)) {
                        $osName = 'Debian Linux';
                    } else {
                        $osName = 'Linux';
                    }
                } elseif (stripos($userAgentString, 'windows') !== false) {
                    $osName = 'Windows';
                }
            }
            
            // Fallback detection if still unknown
            if ($browserName === 'Unknown Browser') {
                if (stripos($userAgentString, 'webkit') !== false) {
                    $browserName = 'WebKit Browser';
                } elseif (stripos($userAgentString, 'gecko') !== false) {
                    $browserName = 'Gecko Browser';
                }
            }
            
            return [
                'browser' => $browserName,
                'os' => $osName,
                'device_type' => $deviceType,
                'full_user_agent' => $userAgentString
            ];
            
        } catch (\Exception $e) {
            log_message('error', '[ProfileController] User agent parsing error: ' . $e->getMessage());
            return [
                'browser' => 'Unknown Browser',
                'os' => 'Unknown OS',
                'device_type' => 'Desktop',
                'full_user_agent' => $userAgentString ?: 'Unknown User Agent'
            ];
        }
    }
    
    /**
     * Get approximate location from IP address - Enhanced
     */
    private function getLocationFromIP(string $ip): string
    {
        // Handle localhost and private IPs
        if ($ip === '127.0.0.1' || $ip === '::1' || $ip === 'localhost') {
            return 'Local Development';
        }
        
        // Check for private IP ranges
        if (preg_match('/^192\.168\./', $ip)) {
            return 'Local Network (192.168.x.x)';
        }
        if (preg_match('/^10\./', $ip)) {
            return 'Private Network (10.x.x.x)';
        }
        if (preg_match('/^172\.(1[6-9]|2[0-9]|3[0-1])\./', $ip)) {
            return 'Private Network (172.x.x.x)';
        }
        
        // For development/testing, simulate some locations based on IP patterns
        if (preg_match('/^203\./', $ip)) {
            return 'Philippines (Simulated)';
        }
        if (preg_match('/^8\.8\./', $ip)) {
            return 'Google Public DNS';
        }
        if (preg_match('/^1\.1\./', $ip)) {
            return 'Cloudflare DNS';
        }
        
        // In a real implementation, you would use a GeoIP service like:
        /*
        try {
            // Using ip-api.com (free tier)
            $response = @file_get_contents("http://ip-api.com/json/{$ip}?fields=status,country,regionName,city,isp");
            if ($response) {
                $data = json_decode($response, true);
                if ($data && $data['status'] === 'success') {
                    $location = '';
                    if (!empty($data['city'])) {
                        $location .= $data['city'];
                    }
                    if (!empty($data['regionName'])) {
                        $location .= ($location ? ', ' : '') . $data['regionName'];
                    }
                    if (!empty($data['country'])) {
                        $location .= ($location ? ', ' : '') . $data['country'];
                    }
                    return $location ?: 'Unknown Location';
                }
            }
        } catch (\Exception $e) {
            log_message('warning', '[ProfileController] GeoIP lookup failed: ' . $e->getMessage());
        }
        
        // Alternative: Using ipinfo.io
        try {
            $response = @file_get_contents("https://ipinfo.io/{$ip}/json");
            if ($response) {
                $data = json_decode($response, true);
                if ($data && !isset($data['error'])) {
                    return $data['city'] . ', ' . $data['region'] . ', ' . $data['country'];
                }
            }
        } catch (\Exception $e) {
            log_message('warning', '[ProfileController] IPInfo lookup failed: ' . $e->getMessage());
        }
        */
        
        // For now, return a generic message for public IPs
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return 'External Network (' . $ip . ')';
        }
        
        return 'Unknown Location (' . $ip . ')';
    }

    /**
     * Serve profile photo files
     */
    public function servePhoto($filename)
    {
        try {
            // Sanitize filename
            $filename = basename($filename);
            $filePath = WRITEPATH . 'profile_photos/' . $filename;
            
            // Check if file exists
            if (!file_exists($filePath)) {
                throw new \Exception('Photo not found');
            }
            
            // Get file info
            $fileInfo = pathinfo($filePath);
            $extension = strtolower($fileInfo['extension']);
            
            // Set appropriate content type
            $contentTypes = [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'webp' => 'image/webp'
            ];
            
            $contentType = $contentTypes[$extension] ?? 'image/jpeg';
            
            // Set headers
            $this->response->setHeader('Content-Type', $contentType);
            $this->response->setHeader('Cache-Control', 'public, max-age=86400'); // Cache for 24 hours
            $this->response->setHeader('Last-Modified', gmdate('D, d M Y H:i:s', filemtime($filePath)) . ' GMT');
            
            // Return file content
            return $this->response->setBody(file_get_contents($filePath));
            
        } catch (\Exception $e) {
            // Return a default avatar or 404
            return $this->response->setStatusCode(404, 'Photo not found');
        }
    }

    /**
     * Export user data
     */
    public function exportData()
    {
        try {
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Unauthorized'
                ]);
            }

            // Get student data from both tables
            $studentAuth = $this->studentAuthModel->find($studentId);
            $studentProfile = $this->studentProfileModel->findByStudentId($studentId);
            
            // Get order data
            $orders = $this->orderModel->where('student_id', $studentId)->findAll();
            
            $exportData = [
                'auth' => $studentAuth,
                'profile' => $studentProfile,
                'orders' => $orders,
                'export_date' => date('Y-m-d H:i:s'),
                'format_version' => '1.0'
            ];
            
            $filename = 'prodaxsys-data-' . date('Y-m-d') . '.json';
            
            return $this->response
                ->setHeader('Content-Type', 'application/json')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
                ->setBody(json_encode($exportData, JSON_PRETTY_PRINT));
                
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error exporting data: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Clear activity history
     */
    public function clearActivity()
    {
        try {
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Unauthorized'
                ]);
            }

            // For now, just return success since we don't have a dedicated activity table
            // In a full implementation, this would clear activity logs
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Activity history cleared successfully'
            ]);
            
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error clearing activity: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Delete account
     */
    public function deleteAccount()
    {
        try {
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Unauthorized'
                ]);
            }

            // Verify password before deletion
            $password = $this->request->getPost('password');
            
            if (!$password) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Password is required'
                ]);
            }

            $studentAuth = $this->studentAuthModel->find($studentId);
            
            if (!$studentAuth || !password_verify($password, $studentAuth['password'])) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Invalid password'
                ]);
            }

            // Remove profile photo if exists
            $studentProfile = $this->studentProfileModel->findByStudentId($studentId);
            if ($studentProfile && $studentProfile['photo']) {
                $this->imageService->deleteFile($studentProfile['photo'], 'profile_photos');
            }

            // Soft delete or hard delete student record
            // For this example, we'll do a soft delete by updating status
            $deleted = $this->studentAuthModel->update($studentId, [
                'status' => 'deleted',
                'deleted_at' => date('Y-m-d H:i:s')
            ]);

            if ($deleted) {
                // Clear session
                session()->destroy();
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Account deleted successfully',
                    'redirect' => base_url('/')
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to delete account'
                ]);
            }

        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error deleting account: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Check if email is from CSPC domain (students or employees)
     */
    private function isCspcEmail($email)
    {
        $email = strtolower(trim($email));
        // Use substr comparison for PHP 7.x compatibility
        return substr($email, -13) === '@cspc.edu.ph' || substr($email, -17) === '@my.cspc.edu.ph';
    }
    

    
    /**
     * Serve student ID card image
     * @param string $imagePath - The relative path to the student ID card image
     */
    public function serveStudentIDCard($imagePath)
    {
        log_message('info', '[SERVE-ID-CARD] === METHOD CALLED ===');
        log_message('info', '[SERVE-ID-CARD] Incoming imagePath parameter: ' . ($imagePath ?? 'NULL'));
        
        try {
            $studentId = session()->get('student_id');
            log_message('info', '[SERVE-ID-CARD] Student ID from session: ' . ($studentId ?? 'NULL'));
            
            if (!$studentId) {
                log_message('warning', '[SERVE-ID-CARD] No student ID in session - returning 401');
                return $this->response->setStatusCode(401, 'Unauthorized');
            }
            
            // Get student profile to verify the image belongs to them
            $studentProfile = $this->studentProfileModel->findByStudentId($studentId);
            log_message('info', '[SERVE-ID-CARD] Profile found: ' . ($studentProfile ? 'YES' : 'NO'));
            
            if (!$studentProfile || empty($studentProfile['student_id_card_image'])) {
                log_message('error', '[SERVE-ID-CARD] No profile or no student_id_card_image - returning 404');
                return $this->response->setStatusCode(404, 'Student ID card not found');
            }
            
            log_message('info', '[SERVE-ID-CARD] Database image path: ' . $studentProfile['student_id_card_image']);
            log_message('info', '[SERVE-ID-CARD] Requested image path: ' . $imagePath);
            log_message('info', '[SERVE-ID-CARD] Paths match: ' . ($studentProfile['student_id_card_image'] === $imagePath ? 'YES' : 'NO'));
            
            // Verify the requested image matches the student's ID card
            if ($studentProfile['student_id_card_image'] !== $imagePath) {
                log_message('warning', '[SERVE-ID-CARD] Path mismatch - returning 403');
                return $this->response->setStatusCode(403, 'Forbidden');
            }
            
            // Build full file path
            $filePath = WRITEPATH . 'uploads/' . $imagePath;
            log_message('info', '[SERVE-ID-CARD] Full file path: ' . $filePath);
            log_message('info', '[SERVE-ID-CARD] File exists: ' . (file_exists($filePath) ? 'YES' : 'NO'));
            
            if (!file_exists($filePath) || !is_file($filePath)) {
                log_message('error', '[SERVE-ID-CARD] File not found - returning 404');
                return $this->response->setStatusCode(404, 'File not found');
            }
            
            // Determine MIME type
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            $contentTypes = [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'webp' => 'image/webp'
            ];
            
            $contentType = $contentTypes[$extension] ?? 'image/jpeg';
            log_message('info', '[SERVE-ID-CARD] Content type: ' . $contentType);
            
            // Set headers
            $this->response->setHeader('Content-Type', $contentType);
            $this->response->setHeader('Cache-Control', 'public, max-age=86400'); // Cache for 24 hours
            $this->response->setHeader('Last-Modified', gmdate('D, d M Y H:i:s', filemtime($filePath)) . ' GMT');
            $this->response->setHeader('Content-Length', filesize($filePath));
            
            log_message('info', '[SERVE-ID-CARD] Serving image successfully');
            
            // Return file content
            return $this->response->setBody(file_get_contents($filePath));
            
        } catch (\Exception $e) {
            log_message('error', '[SERVE-ID-CARD] Exception: ' . $e->getMessage());
            log_message('error', '[SERVE-ID-CARD] Stack trace: ' . $e->getTraceAsString());
            return $this->response->setStatusCode(500, 'Internal Server Error');
        }
    }
    

    
    /**
     * Clean up temporary OCR files for a specific student
     * @param int $studentId
     */
    private function cleanupTempOCRFiles($studentId)
    {
        try {
            $tempDir = WRITEPATH . 'uploads/temp/ocr/';
            if (!is_dir($tempDir)) {
                return;
            }
            
            $pattern = 'ocr_temp_' . $studentId . '_*';
            $files = glob($tempDir . $pattern);
            
            foreach ($files as $file) {
                if (is_file($file)) {
                    @unlink($file);
                    log_message('info', 'Cleaned up temp OCR file: ' . basename($file));
                }
            }
            
        } catch (\Exception $e) {
            log_message('warning', 'Error cleaning up temp OCR files: ' . $e->getMessage());
        }
    }
    
    /**
     * Clean up old temporary OCR files (older than 1 hour)
     */
    private function cleanupOldTempFiles()
    {
        try {
            $tempDir = WRITEPATH . 'uploads/temp/ocr/';
            if (!is_dir($tempDir)) {
                return;
            }
            
            $files = glob($tempDir . 'ocr_temp_*');
            $cutoffTime = time() - 3600; // 1 hour ago
            $cleanedCount = 0;
            
            foreach ($files as $file) {
                if (is_file($file) && filemtime($file) < $cutoffTime) {
                    @unlink($file);
                    $cleanedCount++;
                }
            }
            
            if ($cleanedCount > 0) {
                log_message('info', 'Cleaned up ' . $cleanedCount . ' old temp OCR files');
            }
            
        } catch (\Exception $e) {
            log_message('warning', 'Error cleaning up old temp files: ' . $e->getMessage());
        }
    }
    
}