<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;
use App\Models\VehiclePassModel;
use App\Models\StudentModel;
use App\Services\OCRService;
use App\Services\DocumentMatchingService;

class VehiclePassController extends BaseController
{
    protected $vehiclePassModel;
    protected $studentModel;
    protected $session;

    public function __construct()
    {
        $this->vehiclePassModel = new VehiclePassModel();
        $this->studentModel = new StudentModel();
        $this->session = session();
    }

    /**
     * Check student authentication
     */
    private function checkAuth()
    {
        if (!$this->session->get('student_logged_in')) {
            return redirect()->to(base_url('login'));
        }

        $studentId = $this->session->get('student_id');
        if (!$studentId) {
            $this->session->destroy();
            return redirect()->to(base_url('login'))->with('error', 'Session expired. Please login again.');
        }

        return null;
    }

    /**
     * Vehicle Pass main page - show applications and allow new application
     */
    public function index()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        $studentId = $this->session->get('student_id');
        
        // Auto-expire any passes with expired QR codes or sticker validity (on-the-fly validation)
        $this->vehiclePassModel->runAllExpirationChecks($studentId);
        
        // Get student's vehicle pass applications
        $applications = $this->vehiclePassModel->getByStudentId($studentId);
        $activeApplications = $this->vehiclePassModel->getActiveApplications($studentId);

        $maxApplications = 2; // Maximum allowed vehicle passes per user
        $canApply = $this->vehiclePassModel->canStudentApply($studentId, $maxApplications);

        $data = [
            'title' => 'Vehicle Pass Applications',
            'applications' => $applications,
            'activeApplications' => $activeApplications,
            'maxApplications' => $maxApplications,
            'canApply' => $canApply
        ];

        return view('student/vehicle_pass/index', $data);
    }

    /**
     * Show application form
     */
    public function create()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        $studentId = $this->session->get('student_id');
        
        // Check if student can apply (limit to 2 active applications)
        $maxApplications = 2; // Maximum allowed vehicle passes per user
        if (!$this->vehiclePassModel->canStudentApply($studentId, $maxApplications)) {
            $activeCount = $this->vehiclePassModel->getActiveApplicationsCount($studentId);
            return redirect()->to(base_url('student/vehicle-pass'))
                ->with('error', "You have reached the maximum limit of {$maxApplications} active vehicle pass applications ({$activeCount}/{$maxApplications}). Please wait for your current applications to be processed or cancel one to submit a new application.");
        }

        // Get student information to determine applicant type
        $student = $this->studentModel->find($studentId);
        $studentEmail = $student['email'] ?? '';
        
        // Auto-determine applicant type based on email domain
        $applicantType = $this->determineApplicantType($studentEmail);
        
        $data = [
            'title' => 'Apply for Vehicle Pass',
            'studentEmail' => $studentEmail,
            'applicantType' => $applicantType,
        ];

        return view('student/vehicle_pass/create', $data);
    }

    /**
     * View vehicle pass application details
     */
    public function view($applicationId = null)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        if (!$applicationId) {
            return redirect()->to(base_url('student/vehicle-pass'))
                ->with('error', 'Application ID is required');
        }

        $studentId = $this->session->get('student_id');
        
        // Check expiration and get updated application data
        $application = $this->vehiclePassModel->checkAndGetPass((int)$applicationId);
        
        // Verify ownership
        if (!$application || $application['student_id'] != $studentId) {
            return redirect()->to(base_url('student/vehicle-pass'))
                ->with('error', 'Application not found or you do not have permission to view it.');
        }

        // Get submission history
        $submissionHistory = $this->getSubmissionHistory($applicationId);

        // Get sticker change history
        $stickerHistory = $this->getStickerHistory($applicationId);

        // Build application timeline
        $timeline = $this->buildApplicationTimeline($application, $submissionHistory, $stickerHistory);

        $data = [
            'title' => 'Application Details',
            'application' => $application,
            'submissionHistory' => $submissionHistory,
            'stickerHistory' => $stickerHistory,
            'timeline' => $timeline
        ];

        return view('student/vehicle_pass/view', $data);
    }

    /**
     * Process application submission
     */
    public function store()
    {
        // CRITICAL DEBUG LOGGING - Track all submissions
        log_message('critical', '[VEHICLE_PASS_STORE] === SUBMISSION RECEIVED ===');
        log_message('critical', '[VEHICLE_PASS_STORE] Timestamp: ' . date('Y-m-d H:i:s'));
        log_message('critical', '[VEHICLE_PASS_STORE] Request Method: ' . $this->request->getMethod());
        log_message('critical', '[VEHICLE_PASS_STORE] User Agent: ' . $this->request->getUserAgent());
        log_message('critical', '[VEHICLE_PASS_STORE] IP Address: ' . $this->request->getIPAddress());
        log_message('critical', '[VEHICLE_PASS_STORE] Session Data: ' . json_encode(session()->get()));
        log_message('critical', '[VEHICLE_PASS_STORE] POST Data: ' . json_encode($this->request->getPost()));
        log_message('critical', '[VEHICLE_PASS_STORE] Files: ' . json_encode(array_keys($_FILES)));
        
        $authCheck = $this->checkAuth();
        if ($authCheck) {
            log_message('critical', '[VEHICLE_PASS_STORE] Authentication failed - redirecting to login');
            return $authCheck;
        }

        if ($this->request->getMethod() !== 'POST') {
            return redirect()->back();
        }

        $studentId = $this->session->get('student_id');

        // Check if student can apply (limit to 2 active applications)
        $maxApplications = 2; // Maximum allowed vehicle passes per user
        if (!$this->vehiclePassModel->canStudentApply($studentId, $maxApplications)) {
            $activeCount = $this->vehiclePassModel->getActiveApplicationsCount($studentId);
            return redirect()->to(base_url('student/vehicle-pass'))
                ->with('error', "You have reached the maximum limit of {$maxApplications} active vehicle pass applications ({$activeCount}/{$maxApplications}). Please wait for your current applications to be processed or cancel one to submit a new application.");
        }

        // Validation rules
        $validationRules = [
            'applicant_name' => [
                'label' => 'Applicant Name',
                'rules' => 'required|max_length[255]',
                'errors' => [
                    'required' => 'Full name is required',
                    'max_length' => 'Applicant name cannot exceed 255 characters'
                ]
            ],
            'applicant_dob' => [
                'label' => 'Date of Birth',
                'rules' => 'required|valid_date',
                'errors' => [
                    'required' => 'Date of birth is required',
                    'valid_date' => 'Please enter a valid date of birth'
                ]
            ],
            'id_expiry' => [
                'label' => 'ID Expiration Date',
                'rules' => 'required|valid_date',
                'errors' => [
                    'required' => 'ID expiration date is required',
                    'valid_date' => 'Please enter a valid expiration date'
                ]
            ],
            'license_number' => [
                'label' => 'License Number',
                'rules' => 'required|max_length[50]|alpha_numeric_punct',
                'errors' => [
                    'required' => 'License/ID number is required',
                    'max_length' => 'License number cannot exceed 50 characters',
                    'alpha_numeric_punct' => 'License number contains invalid characters'
                ]
            ],
            'address' => [
                'label' => 'Address',
                'rules' => 'required|min_length[10]|max_length[500]',
                'errors' => [
                    'required' => 'Address is required',
                    'min_length' => 'Address must be at least 10 characters',
                    'max_length' => 'Address cannot exceed 500 characters'
                ]
            ],
            'applicant_type' => [
                'label' => 'Applicant Type',
                'rules' => 'required|in_list[student,employee,visitor]',
                'errors' => [
                    'required' => 'Please select your applicant type (Student, Employee, or Visitor)',
                    'in_list' => 'Invalid applicant type selected'
                ]
            ],
            'vehicle_type' => [
                'label' => 'Vehicle Type',
                'rules' => 'required|in_list[motorcycle,4_wheel]',
                'errors' => [
                    'required' => 'Please select your vehicle type (Motorcycle or 4-Wheel)',
                    'in_list' => 'Invalid vehicle type selected. Must be Motorcycle or 4-Wheel'
                ]
            ],
            'vehicle_make' => [
                'label' => 'Vehicle Manufacturer',
                'rules' => 'required|min_length[2]|max_length[50]',
                'errors' => [
                    'required' => 'Vehicle make is required',
                    'min_length' => 'Vehicle make must be at least 2 characters',
                    'max_length' => 'Vehicle make cannot exceed 50 characters'
                ]
            ],
            'vehicle_model' => [
                'label' => 'Vehicle Model',
                'rules' => 'required|min_length[2]|max_length[50]',
                'errors' => [
                    'required' => 'Vehicle model is required',
                    'min_length' => 'Vehicle model must be at least 2 characters',
                    'max_length' => 'Vehicle model cannot exceed 50 characters'
                ]
            ],
            'vehicle_year' => [
                'label' => 'Vehicle Year',
                'rules' => 'required|integer|greater_than[1900]|less_than_equal_to[' . (date('Y') + 1) . ']',
                'errors' => [
                    'required' => 'Vehicle year is required',
                    'integer' => 'Vehicle year must be a valid number',
                    'greater_than' => 'Vehicle year must be after 1900',
                    'less_than_equal_to' => 'Vehicle year cannot be more than ' . (date('Y') + 1)
                ]
            ],
            'vehicle_color' => [
                'label' => 'Vehicle Color',
                'rules' => 'required|min_length[3]|max_length[30]',
                'errors' => [
                    'required' => 'Vehicle color is required',
                    'min_length' => 'Vehicle color must be at least 3 characters',
                    'max_length' => 'Vehicle color cannot exceed 30 characters'
                ]
            ],
            'plate_number' => [
                'label' => 'Plate Number',
                'rules' => 'required|min_length[6]|max_length[15]|alpha_numeric_space',
                'errors' => [
                    'required' => 'Plate number is required',
                    'min_length' => 'Plate number must be at least 6 characters',
                    'max_length' => 'Plate number cannot exceed 15 characters',
                    'alpha_numeric_space' => 'Plate number can only contain letters and numbers'
                ]
            ],
            'or_document' => [
                'label' => 'Official Receipt (OR)',
                'rules' => 'uploaded[or_document]|max_size[or_document,5120]|ext_in[or_document,jpg,jpeg,png,pdf]',
                'errors' => [
                    'uploaded' => 'Official Receipt (OR) document is required',
                    'max_size' => 'OR document file size cannot exceed 5MB',
                    'ext_in' => 'OR document must be in JPG, PNG, or PDF format'
                ]
            ],
            'cr_document' => [
                'label' => 'Certificate of Registration (CR)',
                'rules' => 'uploaded[cr_document]|max_size[cr_document,5120]|ext_in[cr_document,jpg,jpeg,png,pdf]',
                'errors' => [
                    'uploaded' => 'Certificate of Registration (CR) document is required',
                    'max_size' => 'CR document file size cannot exceed 5MB',
                    'ext_in' => 'CR document must be in JPG, PNG, or PDF format'
                ]
            ],
            'id_document' => [
                'label' => 'Valid ID',
                'rules' => 'uploaded[id_document]|max_size[id_document,5120]|ext_in[id_document,jpg,jpeg,png,pdf]',
                'errors' => [
                    'uploaded' => 'Valid ID (Driver\'s License or Government ID) document is required',
                    'max_size' => 'ID document file size cannot exceed 5MB',
                    'ext_in' => 'ID document must be in JPG, PNG, or PDF format'
                ]
            ],
            'student_id_scan' => [
                'label' => 'Student ID Scan',
                'rules' => 'uploaded[student_id_scan]|max_size[student_id_scan,3072]|ext_in[student_id_scan,jpg,jpeg,png]',
                'errors' => [
                    'uploaded' => 'Scanned copy of Student ID is required',
                    'max_size' => 'Student ID scan file size cannot exceed 3MB',
                    'ext_in' => 'Student ID scan must be in JPG or PNG format'
                ]
            ]
        ];

        if (!$this->validate($validationRules)) {
            // Check if this is an AJAX request
            if ($this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Validation failed. Please check the form fields.',
                    'errors' => $this->validator->getErrors()
                ])->setStatusCode(422);
            }
            
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        // Additional check: Verify all required files are actually uploaded
        $requiredFiles = ['or_document', 'cr_document', 'id_document', 'student_id_scan'];
        $missingFiles = [];
        
        foreach ($requiredFiles as $field) {
            $file = $this->request->getFile($field);
            if (!$file || !$file->isValid() || $file->hasMoved()) {
                $fileNames = [
                    'or_document' => 'Official Receipt (OR)',
                    'cr_document' => 'Certificate of Registration (CR)',
                    'id_document' => 'Valid ID (Driver\'s License/Government ID)',
                    'student_id_scan' => 'Scanned ID'
                ];
                $missingFiles[] = $fileNames[$field];
            }
        }
        
        if (!empty($missingFiles)) {
            // Check if this is an AJAX request
            if ($this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Missing required documents: ' . implode(', ', $missingFiles) . '. Please upload all required documents.',
                    'missing_files' => $missingFiles
                ])->setStatusCode(422);
            }
            
            return redirect()->back()
                ->withInput()
                ->with('error', 'Missing required documents: ' . implode(', ', $missingFiles) . '. Please upload all required documents.');
        }

        // Check if plate number already exists
        $plateNumber = $this->request->getPost('plate_number');
        if ($this->vehiclePassModel->plateNumberExists($plateNumber)) {
            // Check if this is an AJAX request
            if ($this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'The plate number exists in the system.',
                    'field_error' => 'plate_number'
                ])->setStatusCode(422);
            }
            
            return redirect()->back()
                ->withInput()
                ->with('error', 'The plate number exists in the system.');
        }

        // Handle file uploads
        $uploadPath = WRITEPATH . 'uploads/vehicle_pass_documents/';
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        $uploadedFiles = [];
        $fileFields = ['or_document', 'cr_document', 'id_document', 'student_id_scan'];

        foreach ($fileFields as $field) {
            $file = $this->request->getFile($field);
            if ($file && $file->isValid() && !$file->hasMoved()) {
                $fileName = $field . '_' . $studentId . '_' . time() . '.' . $file->getExtension();
                
                if ($file->move($uploadPath, $fileName)) {
                    $uploadedFiles[$field] = $fileName;
                } else {
                    // Clean up already uploaded files on error
                    foreach ($uploadedFiles as $uploadedFile) {
                        @unlink($uploadPath . $uploadedFile);
                    }
                    return redirect()->back()
                        ->withInput()
                        ->with('error', "Failed to upload {$field}. Please try again.");
                }
            }
        }

        // Create application data
        $applicantType = $this->request->getPost('applicant_type');
        
        // Calculate price based on applicant type
        $price = 0.00;
        switch ($applicantType) {
            case 'student':
                $price = 50.00;
                break;
            case 'employee':
                $price = 100.00;
                break;
            case 'visitor':
                $price = 100.00;
                break;
        }
        
        $applicationData = [
            'student_id' => $studentId,
            'applicant_type' => $applicantType,
            'vehicle_type' => $this->request->getPost('vehicle_type'),
            'price' => $price,
            'applicant_name' => $this->request->getPost('applicant_name'),
            'applicant_dob' => $this->request->getPost('applicant_dob'),
            'id_expiry' => $this->request->getPost('id_expiry'),
            'license_number' => $this->request->getPost('license_number'),
            'address' => $this->request->getPost('address'),
            'vehicle_make' => $this->request->getPost('vehicle_make'),
            'vehicle_model' => $this->request->getPost('vehicle_model'),
            'vehicle_year' => (int)$this->request->getPost('vehicle_year'),
            'vehicle_color' => $this->request->getPost('vehicle_color'),
            'plate_number' => strtoupper($plateNumber),
            'or_document' => $uploadedFiles['or_document'],
            'cr_document' => $uploadedFiles['cr_document'],
            'id_document' => $uploadedFiles['id_document'],
            'student_id_scan' => $uploadedFiles['student_id_scan'],
            'status' => 'pending'
        ];

        // DEBUG: Log what we're about to insert
        log_message('debug', '[VEHICLE-PASS-SUBMIT] Student ID: ' . $studentId);
        log_message('debug', '[VEHICLE-PASS-SUBMIT] POST Data - applicant_name: ' . ($this->request->getPost('applicant_name') ?: 'NULL'));
        log_message('debug', '[VEHICLE-PASS-SUBMIT] POST Data - applicant_dob: ' . ($this->request->getPost('applicant_dob') ?: 'NULL'));
        log_message('debug', '[VEHICLE-PASS-SUBMIT] POST Data - id_expiry: ' . ($this->request->getPost('id_expiry') ?: 'NULL'));
        log_message('debug', '[VEHICLE-PASS-SUBMIT] POST Data - license_number: ' . ($this->request->getPost('license_number') ?: 'NULL'));
        log_message('debug', '[VEHICLE-PASS-SUBMIT] POST Data - address: ' . ($this->request->getPost('address') ?: 'NULL'));
        log_message('debug', '[VEHICLE-PASS-SUBMIT] Application Data to Insert: ' . json_encode($applicationData));

        // Generate application number using robust model method
        $applicationNumber = $this->vehiclePassModel->generateUniqueApplicationNumber();
        $applicationData['application_number'] = $applicationNumber;

        // Use transaction to ensure atomicity and handle duplicate key errors
        $db = \Config\Database::connect();
        $db->transStart();
        
        try {
            // Save to database with duplicate key handling
            $applicationId = $this->vehiclePassModel->insert($applicationData, true);
            
            if (!$applicationId) {
                throw new \Exception('Failed to insert application data');
            }
            
            // DEBUG: Verify what was actually inserted
            $insertedData = $this->vehiclePassModel->find($applicationId);
            log_message('debug', '[VEHICLE-PASS-SUBMIT] Successfully inserted with ID: ' . $applicationId);
            log_message('debug', '[VEHICLE-PASS-SUBMIT] Inserted Data from DB: ' . json_encode($insertedData));
            log_message('debug', '[VEHICLE-PASS-SUBMIT] DB applicant_name: ' . ($insertedData['applicant_name'] ?: 'NULL'));
            log_message('debug', '[VEHICLE-PASS-SUBMIT] DB applicant_dob: ' . ($insertedData['applicant_dob'] ?: 'NULL'));
            log_message('debug', '[VEHICLE-PASS-SUBMIT] DB id_expiry: ' . ($insertedData['id_expiry'] ?: 'NULL'));
            log_message('debug', '[VEHICLE-PASS-SUBMIT] DB license_number: ' . ($insertedData['license_number'] ?: 'NULL'));
            log_message('debug', '[VEHICLE-PASS-SUBMIT] DB address: ' . ($insertedData['address'] ?: 'NULL'));
            
            $db->transCommit();
            
            // Check if this is an AJAX request
            if ($this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => "Vehicle pass application submitted successfully! Your application number is: {$applicationNumber}",
                    'application_number' => $applicationNumber,
                    'application_id' => $applicationId,
                    'redirect_url' => base_url('student/vehicle-pass')
                ]);
            }
            
            return redirect()->to(base_url('student/vehicle-pass'))
                ->with('success', "Vehicle pass application submitted successfully! Your application number is: {$applicationNumber}");
                
        } catch (\Exception $e) {
            $db->transRollback();
            
            // Check if it's a duplicate key error
            if (strpos($e->getMessage(), 'Duplicate entry') !== false && strpos($e->getMessage(), 'application_number') !== false) {
                log_message('warning', 'Duplicate application number detected, retrying with new number');
                
                // Generate a new unique application number and retry once
                $newApplicationNumber = $this->vehiclePassModel->generateUniqueApplicationNumber();
                $applicationData['application_number'] = $newApplicationNumber;
                
                try {
                    $applicationId = $this->vehiclePassModel->insert($applicationData, true);
                    
                    if ($applicationId) {
                        // Check if this is an AJAX request
                        if ($this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
                            return $this->response->setJSON([
                                'success' => true,
                                'message' => "Vehicle pass application submitted successfully! Your application number is: {$newApplicationNumber}",
                                'application_number' => $newApplicationNumber,
                                'application_id' => $applicationId,
                                'redirect_url' => base_url('student/vehicle-pass')
                            ]);
                        }
                        
                        return redirect()->to(base_url('student/vehicle-pass'))
                            ->with('success', "Vehicle pass application submitted successfully! Your application number is: {$newApplicationNumber}");
                    }
                } catch (\Exception $retryException) {
                    log_message('error', 'Failed to submit application even after retry: ' . $retryException->getMessage());
                }
            }
            
            log_message('error', 'Application submission failed: ' . $e->getMessage());
            
            // Clean up uploaded files on database error
            foreach ($uploadedFiles as $uploadedFile) {
                @unlink($uploadPath . $uploadedFile);
            }
            
            // Check if this is an AJAX request
            if ($this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to submit application. Please try again. If the problem persists, contact support.',
                    'error' => 'Database error occurred during submission'
                ])->setStatusCode(500);
            }
            
            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to submit application. Please try again. If the problem persists, contact support.');
        }
    }


    public function downloadDocument($applicationId, $documentType)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        $studentId = $this->session->get('student_id');
        
        // Get application and verify ownership
        $application = $this->vehiclePassModel->find($applicationId);
        
        if (!$application || $application['student_id'] != $studentId) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Application not found');
        }

        $validTypes = ['or_document', 'cr_document', 'id_document', 'student_id_scan'];
        if (!in_array($documentType, $validTypes)) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Invalid document type');
        }

        $filename = $application[$documentType];
        if (!$filename) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Document not found');
        }

        $filePath = WRITEPATH . 'uploads/vehicle_pass_documents/' . $filename;
        if (!file_exists($filePath)) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('File not found');
        }

        // Set headers for file download
        $this->response->setHeader('Content-Type', 'application/octet-stream');
        $this->response->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"');
        $this->response->setHeader('Content-Length', filesize($filePath));

        return $this->response->setBody(file_get_contents($filePath));
    }

    /**
     * Determine applicant type based on email domain
     */
    private function determineApplicantType($email)
    {
        $email = strtolower(trim($email));
        
        // Check email domains
        if (str_ends_with($email, '@my.cspc.edu.ph')) {
            return 'student';
        } elseif (str_ends_with($email, '@cspc.edu.ph')) {
            return 'employee';
        } else {
            return 'visitor';
        }
    }

    /**
     * View document in browser
     */
    public function viewDocument($applicationId, $documentType)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        $studentId = $this->session->get('student_id');
        
        // Get application and verify ownership
        $application = $this->vehiclePassModel->find($applicationId);
        
        if (!$application || $application['student_id'] != $studentId) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Application not found');
        }

        $validTypes = ['or_document', 'cr_document', 'id_document', 'student_id_scan'];
        if (!in_array($documentType, $validTypes)) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Invalid document type');
        }

        $filename = $application[$documentType];
        if (!$filename) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Document not found');
        }

        $filePath = WRITEPATH . 'uploads/vehicle_pass_documents/' . $filename;
        if (!file_exists($filePath)) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('File not found');
        }

        // Get file extension to determine MIME type
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $mimeTypes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ];

        $mimeType = $mimeTypes[$extension] ?? 'application/octet-stream';

        // Set headers for inline viewing
        $this->response->setHeader('Content-Type', $mimeType);
        $this->response->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"');
        $this->response->setHeader('Content-Length', filesize($filePath));

        return $this->response->setBody(file_get_contents($filePath));
    }

    /**
     * Cancel application
     */
    public function cancel($applicationId)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        if ($this->request->getMethod() !== 'POST') {
            return redirect()->back()->with('error', 'Invalid request method.');
        }

        $studentId = $this->session->get('student_id');
        
        // Get application and verify ownership
        $application = $this->vehiclePassModel->find($applicationId);
        
        if (!$application || $application['student_id'] != $studentId) {
            return redirect()->to(base_url('student/vehicle-pass'))
                ->with('error', 'Application not found or you do not have permission to cancel it.');
        }

        // Check if application can be cancelled
        if (!in_array($application['status'], ['pending', 'under_review'])) {
            $statusText = ucfirst(str_replace('_', ' ', $application['status']));
            return redirect()->to(base_url('student/vehicle-pass'))
                ->with('error', "Cannot cancel application. Current status: {$statusText}");
        }

        // Update application status to cancelled
        $updateData = [
            'status' => 'cancelled',
            'cancelled_at' => date('Y-m-d H:i:s'),
            'remarks' => 'Application cancelled by student'
        ];

        if ($this->vehiclePassModel->update($applicationId, $updateData)) {
            return redirect()->to(base_url('student/vehicle-pass'))
                ->with('success', "Application Number {$application['application_number']} has been cancelled successfully.");
        } else {
            return redirect()->to(base_url('student/vehicle-pass'))
                ->with('error', 'Failed to cancel application. Please try again.');
        }
    }

    /**
     * Handle document re-upload for applications with remarks
     */
    public function reupload($applicationId)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        $studentId = $this->session->get('student_id');
        
        // Get application and verify ownership
        $application = $this->vehiclePassModel->find($applicationId);
        
        if (!$application || $application['student_id'] != $studentId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Application not found or access denied.'
            ]);
        }

        // Check if application status allows re-upload
        if (!in_array($application['status'], ['under_review', 'rejected'])) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Document re-upload is only allowed for applications under review or rejected.'
            ]);
        }

        // Allow document re-upload for applications that require resubmission or have remarks
        // This supports both admin-requested changes and user-initiated document updates
        if (empty($application['remarks']) && !$application['requires_resubmission']) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Document re-upload is available for applications under review or when resubmission is required.'
            ]);
        }

        // Process file uploads
        $uploadedFiles = [];
        $uploadErrors = [];
        
        // Define file fields and their validation rules
        $fileFields = [
            'or_document' => ['max_size' => 5 * 1024 * 1024, 'types' => ['pdf', 'jpg', 'jpeg', 'png']],
            'cr_document' => ['max_size' => 5 * 1024 * 1024, 'types' => ['pdf', 'jpg', 'jpeg', 'png']],
            'id_document' => ['max_size' => 3 * 1024 * 1024, 'types' => ['jpg', 'jpeg', 'png']],
            'student_id_scan' => ['max_size' => 3 * 1024 * 1024, 'types' => ['jpg', 'jpeg', 'png']]
        ];

        foreach ($fileFields as $fieldName => $rules) {
            $file = $this->request->getFile($fieldName);
            
            if ($file && $file->isValid() && !$file->hasMoved()) {
                // Validate file size
                if ($file->getSizeByUnit('mb') > ($rules['max_size'] / (1024 * 1024))) {
                    $maxSizeMB = round($rules['max_size'] / (1024 * 1024), 1);
                    $uploadErrors[] = ucwords(str_replace('_', ' ', $fieldName)) . " exceeds maximum size of {$maxSizeMB}MB";
                    continue;
                }

                // Validate file type
                $extension = strtolower($file->getClientExtension());
                if (!in_array($extension, $rules['types'])) {
                    $allowedTypes = implode(', ', $rules['types']);
                    $uploadErrors[] = ucwords(str_replace('_', ' ', $fieldName)) . " must be one of: {$allowedTypes}";
                    continue;
                }

                // Generate unique filename
                $newFileName = 'reupload_' . $application['application_number'] . '_' . $fieldName . '_' . time() . '.' . $extension;
                
                // Create upload directory if it doesn't exist
                $uploadPath = WRITEPATH . 'uploads/vehicle_pass_documents/';
                if (!is_dir($uploadPath)) {
                    mkdir($uploadPath, 0755, true);
                }

                try {
                    // Move the uploaded file
                    if ($file->move($uploadPath, $newFileName)) {
                        $uploadedFiles[$fieldName] = $newFileName;
                    } else {
                        $uploadErrors[] = 'Failed to upload ' . ucwords(str_replace('_', ' ', $fieldName));
                    }
                } catch (\Exception $e) {
                    $uploadErrors[] = 'Error uploading ' . ucwords(str_replace('_', ' ', $fieldName)) . ': ' . $e->getMessage();
                }
            }
        }

        // Check if any files were uploaded
        if (empty($uploadedFiles) && empty($uploadErrors)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'No documents were selected for upload.',
                'no_changes' => true,
                'uploaded_files' => [],
                'status_changed' => false
            ]);
        }

        // If there were upload errors but no successful uploads, return errors
        if (!empty($uploadErrors) && empty($uploadedFiles)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Upload failed: ' . implode(', ', $uploadErrors)
            ]);
        }

        // Update the application with new documents - ONLY UPDATE FIELDS WITH NEW FILES
        $updateData = [];
        
        // Only add fields to updateData where new files were actually uploaded
        foreach ($uploadedFiles as $field => $fileName) {
            $updateData[$field] = $fileName;
        }

        // Always update status and metadata fields (these are not document fields)
        // If application was rejected, change status back to pending for re-review
        if ($application['status'] === 'rejected') {
            $updateData['status'] = 'pending';
            $updateData['processed_at'] = null;
            $updateData['cancelled_at'] = null;
        }

        // Clear remarks after re-upload to indicate new submission
        $updateData['remarks'] = null;
        $updateData['updated_at'] = date('Y-m-d H:i:s');

        // CRITICAL: If no files were uploaded, we only update status/metadata, NOT document fields
        if (empty($uploadedFiles)) {
            // Remove any potential document field keys from updateData
            $documentFields = ['or_document', 'cr_document', 'id_document', 'student_id_scan'];
            foreach ($documentFields as $docField) {
                unset($updateData[$docField]);
            }
        }

        try {
            $result = $this->vehiclePassModel->update($applicationId, $updateData);
            
            if ($result) {
                $successMessage = 'Documents uploaded successfully!';
                if (!empty($uploadErrors)) {
                    $successMessage .= ' (Some files had issues: ' . implode(', ', $uploadErrors) . ')';
                }
                
                // Log the re-upload activity
                log_message('info', "Vehicle Pass re-upload - Application: {$application['application_number']}, Student: {$studentId}, Files: " . implode(', ', array_keys($uploadedFiles)));
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => $successMessage,
                    'uploaded_files' => array_keys($uploadedFiles),
                    'status_changed' => ($application['status'] === 'rejected')
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update application. Please try again.'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Vehicle Pass re-upload error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred while processing your request. Please try again.'
            ]);
        }
    }

    /**
     * Generate unique application number with retry mechanism
     */
    private function generateApplicationNumber(): string
    {
        $maxRetries = 10;
        $attempt = 0;
        
        while ($attempt < $maxRetries) {
            $attempt++;
            
            // Generate application number using timestamp + random component for better uniqueness
            $prefix = 'VP' . date('Y');
            $timestamp = time();
            $random = mt_rand(1000, 9999);
            
            // Method 1: Use microseconds for better uniqueness
            $microtime = (int)(microtime(true) * 1000) % 10000;
            $sequenceBase = $this->vehiclePassModel->where('application_number LIKE', $prefix . '%')->countAllResults() + 1;
            
            // Combine multiple sources for uniqueness
            $candidateNumber = $prefix . str_pad($sequenceBase + $microtime, 4, '0', STR_PAD_LEFT);
            
            // Check if this number already exists
            if (!$this->vehiclePassModel->where('application_number', $candidateNumber)->first()) {
                log_message('info', "Generated unique application number: {$candidateNumber} on attempt {$attempt}");
                return $candidateNumber;
            }
            
            log_message('warning', "Application number {$candidateNumber} already exists, retrying... (attempt {$attempt})");
            
            // Wait a random short time before retry to reduce collision chance
            usleep(mt_rand(10000, 50000)); // 10-50ms
        }
        
        // Fallback: Use timestamp-based number if all retries failed
        $fallbackNumber = $prefix . date('mdHis'); // VPYYYY + MMDDHHMMSS
        log_message('error', "Failed to generate unique application number after {$maxRetries} attempts, using fallback: {$fallbackNumber}");
        
        return $fallbackNumber;
    }

    /**
     * Download QR code for approved vehicle pass - following orders pattern
     */
    public function downloadQR($applicationId)
    {
        try {
            log_message('info', '[VP-QR-DOWNLOAD] Starting download for application ID: ' . $applicationId);
            
            $studentId = session()->get('student_id');
            log_message('info', '[VP-QR-DOWNLOAD] Student ID: ' . ($studentId ?? 'null'));
            
            if (!$studentId) {
                log_message('warning', '[VP-QR-DOWNLOAD] No student ID in session');
                return $this->response->setStatusCode(401)->setJSON(['error' => 'Unauthorized']);
            }

            $application = $this->vehiclePassModel->where('id', $applicationId)
                                                 ->where('student_id', $studentId)
                                                 ->first();

            if (!$application) {
                log_message('error', '[VP-QR-DOWNLOAD] Application not found: ' . $applicationId);
                return $this->response->setStatusCode(404)->setJSON(['error' => 'Application not found']);
            }

            log_message('info', '[VP-QR-DOWNLOAD] Application found: ' . $application['application_number']);

            // Check if application is approved
            if ($application['status'] !== 'approved') {
                log_message('warning', '[VP-QR-DOWNLOAD] Application not approved: ' . $application['status']);
                return $this->response->setStatusCode(400)->setJSON(['error' => 'QR code only available for approved applications']);
            }

            // Use QRCodeService for proper QR generation - same as orders
            $qrService = new \App\Services\QRCodeService();
            
            // Get student details for enhanced logging
            $db = \Config\Database::connect();
            $student = $db->table('student_profiles sp')
                         ->select('sp.name, sp.student_id_number, sa.email')
                         ->join('students_auth sa', 'sa.id = sp.student_id')
                         ->where('sp.student_id', $application['student_id'])
                         ->get()
                         ->getRowArray();

            log_message('info', '[VP-QR-DOWNLOAD] Generating QR for student: ' . ($student['name'] ?? 'N/A'));
            log_message('info', '[VP-QR-DOWNLOAD] Generating QR with application number: ' . $application['application_number']);
            
            // Generate QR code with just the application number
            $result = $qrService->generateQRCode($application['application_number']);
            
            if (!$result['success']) {
                log_message('error', '[VP-QR-DOWNLOAD] QR generation failed: ' . $result['error']);
                return $this->response->setStatusCode(500)->setJSON(['error' => 'Failed to generate QR code: ' . $result['error']]);
            }
            
            log_message('info', '[VP-QR-DOWNLOAD] QR generated successfully: ' . $result['filename']);
            
            // Read the generated file
            if (!file_exists($result['file_path'])) {
                log_message('error', '[VP-QR-DOWNLOAD] Generated file not found: ' . $result['file_path']);
                return $this->response->setStatusCode(500)->setJSON(['error' => 'QR file not found']);
            }
            
            $qrFileContents = file_get_contents($result['file_path']);
            
            // Determine file type and set appropriate headers
            $fileExtension = pathinfo($result['file_path'], PATHINFO_EXTENSION);
            $contentType = ($fileExtension === 'svg') ? 'image/svg+xml' : 'image/png';
            $downloadExtension = ($fileExtension === 'svg') ? 'svg' : 'png';
            
            // Set headers for download - use application_number for filename
            $downloadFilename = 'vehicle_pass_' . $application['application_number'] . '_qr_code.' . $downloadExtension;
            
            log_message('info', '[VP-QR-DOWNLOAD] Sending ' . $fileExtension . ' file as download: ' . $downloadFilename);
            
            // Add format information to response headers for client awareness
            $formatHeaders = [];
            if ($fileExtension === 'svg') {
                $formatHeaders['X-QR-Format'] = 'SVG';
                $formatHeaders['X-QR-Notice'] = 'Generated as SVG - Enable GD extension for PNG format';
            } else {
                $formatHeaders['X-QR-Format'] = 'PNG';
                $formatHeaders['X-QR-Notice'] = 'Generated as PNG - Optimal for scanning';
            }
            
            return $this->response
                ->setHeader('Content-Type', $contentType)
                ->setHeader('Content-Disposition', 'attachment; filename="' . $downloadFilename . '"')
                ->setHeader('Content-Length', strlen($qrFileContents))
                ->setHeader('Cache-Control', 'no-cache, no-store, must-revalidate')
                ->setHeader('Pragma', 'no-cache')
                ->setHeader('Expires', '0')
                ->setHeader('X-QR-Format', $formatHeaders['X-QR-Format'] ?? 'Unknown')
                ->setHeader('X-QR-Notice', $formatHeaders['X-QR-Notice'] ?? 'Format information unavailable')
                ->setBody($qrFileContents);

        } catch (\Exception $e) {
            log_message('error', '[VP-QR-DOWNLOAD] Exception: ' . $e->getMessage());
            log_message('error', '[VP-QR-DOWNLOAD] Stack trace: ' . $e->getTraceAsString());
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Error generating QR code: ' . $e->getMessage()]);
        }
    }

    /**
     * Get submission history for an application
     */
    private function getSubmissionHistory($applicationId)
    {
        try {
            $db = \Config\Database::connect();
            
            // Check if the table exists first
            $tableExists = $db->query("SHOW TABLES LIKE 'vehicle_pass_submissions'")->getNumRows() > 0;
            
            if (!$tableExists) {
                log_message('debug', '[STUDENT-SUBMISSION-HISTORY] Table vehicle_pass_submissions does not exist');
                return [];
            }
            
            $result = $db->table('vehicle_pass_submissions vps')
                ->select('vps.*, a.name as reviewed_by_name')
                ->join('admins a', 'vps.reviewed_by = a.id', 'left')
                ->where('vps.vehicle_pass_id', $applicationId)
                ->orderBy('vps.submission_number', 'ASC')
                ->get();
            
            if ($result === false) {
                log_message('error', '[STUDENT-SUBMISSION-HISTORY] Query failed for application: ' . $applicationId);
                return [];
            }
            
            return $result->getResultArray();
            
        } catch (\Exception $e) {
            log_message('error', '[STUDENT-SUBMISSION-HISTORY] Error getting submission history: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get sticker change history for an application
     */
    private function getStickerHistory($applicationId)
    {
        try {
            $db = \Config\Database::connect();
            
            // Check if the table exists first
            $tableExists = $db->query("SHOW TABLES LIKE 'vehicle_pass_sticker_history'")->getNumRows() > 0;
            
            if (!$tableExists) {
                log_message('debug', '[STUDENT-STICKER-HISTORY] Table vehicle_pass_sticker_history does not exist');
                return [];
            }
            
            $result = $db->table('vehicle_pass_sticker_history')
                ->where('vehicle_pass_id', $applicationId)
                ->orderBy('changed_at', 'DESC')
                ->get();
            
            if ($result === false) {
                log_message('error', '[STUDENT-STICKER-HISTORY] Query failed for application: ' . $applicationId);
                return [];
            }
            
            return $result->getResultArray();
            
        } catch (\Exception $e) {
            log_message('error', '[STUDENT-STICKER-HISTORY] Error getting sticker history: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Build comprehensive application timeline
     */
    private function buildApplicationTimeline($application, $submissionHistory, $stickerHistory)
    {
        $timeline = [];

        // Application submitted
        $timeline[] = [
            'type' => 'submitted',
            'title' => 'Application Submitted',
            'description' => 'Vehicle pass application ' . $application['application_number'] . ' was submitted',
            'icon' => 'fa-file-alt',
            'color' => 'blue',
            'timestamp' => $application['created_at'],
            'datetime' => strtotime($application['created_at'])
        ];

        // Add submission history events
        foreach ($submissionHistory as $submission) {
            if ($submission['submission_number'] > 1) {
                $timeline[] = [
                    'type' => 'resubmission',
                    'title' => 'Documents Resubmitted',
                    'description' => 'Submission #' . $submission['submission_number'] . ' uploaded',
                    'icon' => 'fa-upload',
                    'color' => 'orange',
                    'timestamp' => $submission['created_at'],
                    'datetime' => strtotime($submission['created_at'])
                ];
            }
            
            if ($submission['reviewed_at']) {
                $timeline[] = [
                    'type' => 'reviewed',
                    'title' => 'Submission Reviewed',
                    'description' => 'Reviewed by ' . ($submission['reviewed_by_name'] ?? 'Admin'),
                    'icon' => 'fa-search',
                    'color' => 'purple',
                    'timestamp' => $submission['reviewed_at'],
                    'datetime' => strtotime($submission['reviewed_at'])
                ];
            }
        }

        // Approved
        if ($application['approved_at']) {
            $timeline[] = [
                'type' => 'approved',
                'title' => 'Application Approved',
                'description' => 'Your vehicle pass application was approved',
                'icon' => 'fa-check-circle',
                'color' => 'green',
                'timestamp' => $application['approved_at'],
                'datetime' => strtotime($application['approved_at'])
            ];
        }

        // Rejected
        if ($application['status'] === 'rejected' && !empty($application['processed_at'])) {
            $timeline[] = [
                'type' => 'rejected',
                'title' => 'Application Rejected',
                'description' => $application['remarks'] ?? 'Your application was rejected',
                'icon' => 'fa-times-circle',
                'color' => 'red',
                'timestamp' => $application['processed_at'],
                'datetime' => strtotime($application['processed_at'])
            ];
        }

        // Sticker assigned (first time)
        if ($application['sticker_assigned_at']) {
            $timeline[] = [
                'type' => 'sticker_assigned',
                'title' => 'Sticker Number Assigned',
                'description' => 'Sticker ' . $application['sticker_number'] . ' was assigned to your vehicle',
                'icon' => 'fa-id-badge',
                'color' => 'green',
                'timestamp' => $application['sticker_assigned_at'],
                'datetime' => strtotime($application['sticker_assigned_at'])
            ];
        }

        // Add sticker change history
        foreach ($stickerHistory as $change) {
            $timeline[] = [
                'type' => 'sticker_changed',
                'title' => 'Sticker Number Updated',
                'description' => 'Changed from ' . $change['old_sticker_number'] . ' to ' . $change['new_sticker_number'] . ' by ' . $change['changed_by_name'],
                'icon' => 'fa-edit',
                'color' => 'orange',
                'timestamp' => $change['changed_at'],
                'datetime' => strtotime($change['changed_at']),
                'extra' => [
                    'old_sticker' => $change['old_sticker_number'],
                    'new_sticker' => $change['new_sticker_number'],
                    'reason' => $change['change_reason']
                ]
            ];
        }

        // Cancelled
        if ($application['status'] === 'cancelled' && $application['cancelled_at']) {
            $timeline[] = [
                'type' => 'cancelled',
                'title' => 'Application Cancelled',
                'description' => 'Application was cancelled',
                'icon' => 'fa-ban',
                'color' => 'gray',
                'timestamp' => $application['cancelled_at'],
                'datetime' => strtotime($application['cancelled_at'])
            ];
        }

        // Sort timeline by datetime (newest first)
        usort($timeline, function($a, $b) {
            return $b['datetime'] - $a['datetime'];
        });

        return $timeline;
    }

    /**
     * Show full QR code page similar to orders
     */
    public function qrPage($applicationId)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        $studentId = $this->session->get('student_id');
        
        // Get application and verify ownership
        $application = $this->vehiclePassModel->find($applicationId);
        
        if (!$application || $application['student_id'] != $studentId) {
            return redirect()->to(base_url('student/vehicle-pass'))
                ->with('error', 'Application not found.');
        }

        // Check if expired (vehicle pass expires on valid_until date)
        $isExpired = false;
        if ($application['valid_until']) {
            $isExpired = strtotime($application['valid_until']) < time();
        }

        $data = [
            'title' => 'Vehicle Pass QR Code',
            'application' => $application,
            'isExpired' => $isExpired
        ];

        return view('student/vehicle_pass/qr_code', $data);
    }

    /**
     * Lookup vehicle pass application by application number
     * Used by dashboard QR scanner and manual entry
     */
    public function lookup()
    {
        try {
            // Get the application number from POST data
            $data = $this->request->getJSON(true);
            if (!$data) {
                $data = [
                    'application_number' => $this->request->getPost('application_number'),
                    'lookup_value' => $this->request->getPost('lookup_value')
                ];
            }
            
            $applicationNumber = $data['application_number'] ?? $data['lookup_value'] ?? null;
            
            if (empty($applicationNumber)) {
                log_message('warning', '[STUDENT-VP-LOOKUP] Missing application number in request');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Application number is required'
                ])->setStatusCode(400);
            }
            
            log_message('info', '[STUDENT-VP-LOOKUP] Looking up application: ' . $applicationNumber);
            
            // Search for the application by application number
            $application = $this->vehiclePassModel->where('application_number', $applicationNumber)->first();
            
            if (!$application) {
                log_message('info', '[STUDENT-VP-LOOKUP] Application not found: ' . $applicationNumber);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Vehicle pass application not found with number: ' . $applicationNumber,
                    'application_number' => $applicationNumber,
                    'error_type' => 'not_found'
                ])->setStatusCode(200); // Use 200 to show proper error message instead of HTTP error
            }
            
            // Get student information
            $db = \Config\Database::connect();
            $student = $db->table('student_profiles sp')
                         ->select('sp.name, sp.student_id_number, sa.email')
                         ->join('students_auth sa', 'sa.id = sp.student_id')
                         ->where('sp.student_id', $application['student_id'])
                         ->get()
                         ->getRowArray();
            
            log_message('info', '[STUDENT-VP-LOOKUP] Application found - Status: ' . $application['status'] . ', Student: ' . ($student['name'] ?? 'N/A'));
            
            // Format response data
            $responseData = [
                'application' => [
                    'id' => $application['id'],
                    'application_number' => $application['application_number'],
                    'vehicle_pass_number' => $application['vehicle_pass_number'],
                    'status' => $application['status'],
                    'applicant_type' => $application['applicant_type'],
                    'vehicle_type' => $application['vehicle_type'],
                    'vehicle_brand' => $application['vehicle_brand'],
                    'vehicle_model' => $application['vehicle_model'],
                    'vehicle_color' => $application['vehicle_color'],
                    'plate_number' => $application['plate_number'],
                    'sticker_number' => $application['sticker_number'],
                    'valid_from' => $application['valid_from'],
                    'valid_until' => $application['valid_until'],
                    'created_at' => $application['created_at'],
                    'updated_at' => $application['updated_at']
                ],
                'student' => [
                    'name' => $student['name'] ?? 'N/A',
                    'student_id_number' => $student['student_id_number'] ?? 'N/A',
                    'email' => $student['email'] ?? 'N/A'
                ]
            ];
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Vehicle pass application found',
                'data' => $responseData
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[STUDENT-VP-LOOKUP] Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred while looking up the application'
            ])->setStatusCode(500);
        }
    }

    public function viewQR($applicationId)
    {
        try {
            log_message('info', '[VP-QR-VIEW] Starting view for application ID: ' . $applicationId);
            
            $studentId = session()->get('student_id');
            log_message('info', '[VP-QR-VIEW] Student ID from session: ' . ($studentId ?? 'null'));
            
            if (!$studentId) {
                log_message('warning', '[VP-QR-VIEW] No student ID in session - unauthorized access');
                return $this->response->setStatusCode(401)
                    ->setHeader('Content-Type', 'text/html')
                    ->setBody('<html><body><h1>401 Unauthorized</h1><p>Please log in as a student first.</p><p><a href="/login">Login Here</a></p></body></html>');
            }

            // First, let's get the application without student_id filter to see what exists
            $applicationCheck = $this->vehiclePassModel->find($applicationId);
            log_message('info', '[VP-QR-VIEW] Application check - ID ' . $applicationId . ' exists: ' . ($applicationCheck ? 'YES' : 'NO'));
            
            if ($applicationCheck) {
                log_message('info', '[VP-QR-VIEW] Application belongs to student_id: ' . $applicationCheck['student_id'] . ', current session student_id: ' . $studentId);
                log_message('info', '[VP-QR-VIEW] Application status: ' . $applicationCheck['status']);
            }

            $application = $this->vehiclePassModel->where('id', $applicationId)
                                                 ->where('student_id', $studentId)
                                                 ->first();

            if (!$application) {
                log_message('error', '[VP-QR-VIEW] Application not found or access denied - App ID: ' . $applicationId . ', Student ID: ' . $studentId);
                return $this->response->setStatusCode(404)
                    ->setHeader('Content-Type', 'text/html')
                    ->setBody('<html><body><h1>404 Not Found</h1><p>Application not found or you do not have permission to access it.</p><p>App ID: ' . $applicationId . ', Your Student ID: ' . $studentId . '</p></body></html>');
            }

            log_message('info', '[VP-QR-VIEW] Application found: ' . ($application['vehicle_pass_number'] ?? 'NO_PASS_NUMBER'));

            // Check if application is approved
            if ($application['status'] !== 'approved') {
                log_message('warning', '[VP-QR-VIEW] Application not approved - Status: ' . $application['status']);
                return $this->response->setStatusCode(400)
                    ->setHeader('Content-Type', 'text/html')
                    ->setBody('<html><body><h1>400 Bad Request</h1><p>QR code is only available for approved applications.</p><p>Current status: ' . ucfirst($application['status']) . '</p></body></html>');
            }

            // Use QRCodeService for proper QR generation - same as orders
            $qrService = new \App\Services\QRCodeService();
            
            // Get student details for enhanced logging
            $db = \Config\Database::connect();
            $student = $db->table('student_profiles sp')
                         ->select('sp.name, sp.student_id_number, sa.email')
                         ->join('students_auth sa', 'sa.id = sp.student_id')
                         ->where('sp.student_id', $application['student_id'])
                         ->get()
                         ->getRowArray();

            log_message('info', '[VP-QR-VIEW] Generating QR for student: ' . ($student['name'] ?? 'N/A'));
            log_message('info', '[VP-QR-VIEW] Generating QR with application number: ' . $application['application_number']);
            
            // Generate QR code with just the application number
            $result = $qrService->generateQRCode($application['application_number']);
            
            if (!$result['success']) {
                log_message('error', '[VP-QR-VIEW] QR generation failed: ' . $result['error']);
                return $this->response->setStatusCode(500)->setJSON(['error' => 'Failed to generate QR code: ' . $result['error']]);
            }
            
            log_message('info', '[VP-QR-VIEW] QR generated successfully: ' . $result['filename']);
            
            // Read the generated file
            if (!file_exists($result['file_path'])) {
                log_message('error', '[VP-QR-VIEW] Generated file not found: ' . $result['file_path']);
                return $this->response->setStatusCode(500)->setJSON(['error' => 'QR file not found']);
            }
            
            $qrFileContents = file_get_contents($result['file_path']);
            
            // Determine file type and set appropriate headers for inline display
            $fileExtension = pathinfo($result['file_path'], PATHINFO_EXTENSION);
            $contentType = ($fileExtension === 'svg') ? 'image/svg+xml' : 'image/png';
            
            log_message('info', '[VP-QR-VIEW] Serving ' . $fileExtension . ' file inline');
            
            // Add format information to response headers for client awareness
            $formatHeaders = [];
            if ($fileExtension === 'svg') {
                $formatHeaders['X-QR-Format'] = 'SVG';
                $formatHeaders['X-QR-Notice'] = 'Generated as SVG - Enable GD extension for PNG format';
            } else {
                $formatHeaders['X-QR-Format'] = 'PNG';
                $formatHeaders['X-QR-Notice'] = 'Generated as PNG - Optimal for scanning';
            }
            
            return $this->response
                ->setHeader('Content-Type', $contentType)
                ->setHeader('Content-Disposition', 'inline')
                ->setHeader('Content-Length', strlen($qrFileContents))
                ->setHeader('Cache-Control', 'public, max-age=3600') // Cache for 1 hour
                ->setHeader('X-QR-Format', $formatHeaders['X-QR-Format'] ?? 'Unknown')
                ->setHeader('X-QR-Notice', $formatHeaders['X-QR-Notice'] ?? 'Format information unavailable')
                ->setBody($qrFileContents);

        } catch (\Exception $e) {
            log_message('error', '[VP-QR-VIEW] Exception: ' . $e->getMessage());
            log_message('error', '[VP-QR-VIEW] Stack trace: ' . $e->getTraceAsString());
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Error generating QR code: ' . $e->getMessage()]);
        }
    }

    /**
     * Approve edit consent request
     */
    public function approveEditConsent($applicationId = null)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        try {
            log_message('info', '[STUDENT-CONSENT-APPROVE] Method called for application ID: ' . $applicationId);
            
            $studentId = $this->session->get('student_id');
            log_message('info', '[STUDENT-CONSENT-APPROVE] Student ID from session: ' . $studentId);

            if (!$applicationId) {
                log_message('error', '[STUDENT-CONSENT-APPROVE] No application ID provided');
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Application ID is required'
                ]);
            }

            // Get application and verify ownership
            $application = $this->vehiclePassModel->find($applicationId);
            log_message('info', '[STUDENT-CONSENT-APPROVE] Application found: ' . ($application ? 'YES' : 'NO'));
            
            if (!$application) {
                log_message('error', '[STUDENT-CONSENT-APPROVE] Application not found');
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Application not found'
                ]);
            }

            if ($application['student_id'] != $studentId) {
                log_message('error', '[STUDENT-CONSENT-APPROVE] Unauthorized - App student_id: ' . $application['student_id'] . ', Session student_id: ' . $studentId);
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Unauthorized access'
                ]);
            }

            // Check if there's a pending consent request
            if ($application['edit_consent_status'] !== 'pending') {
                log_message('warning', '[STUDENT-CONSENT-APPROVE] No pending request - status: ' . $application['edit_consent_status']);
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'No pending consent request found'
                ]);
            }

            // Get optional notes from request
            $input = $this->request->getJSON(true) ?? [];
            $notes = $input['notes'] ?? '';
            log_message('info', '[STUDENT-CONSENT-APPROVE] Notes: ' . ($notes ? $notes : 'none'));

            // Update consent status to granted using query builder to avoid Model validation
            $db = \Config\Database::connect();
            $builder = $db->table('vehicle_passes');
            
            $updateData = [
                'edit_consent_status' => 'granted',
                'edit_consent_decided_at' => date('Y-m-d H:i:s'),
                'edit_consent_decided_by' => $studentId,
                'edit_consent_notes' => $notes
            ];
            
            log_message('info', '[STUDENT-CONSENT-APPROVE] Update data: ' . json_encode($updateData));
            
            $result = $builder->where('id', $applicationId)->update($updateData);
            
            log_message('info', '[STUDENT-CONSENT-APPROVE] Update result: ' . ($result ? 'SUCCESS' : 'FAILED'));
            
            if ($result) {
                log_message('info', "[STUDENT-CONSENT-APPROVE] Consent granted for application {$applicationId} by student {$studentId}");

                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Edit consent granted successfully. The admin can now modify your sticker number.'
                ]);
            } else {
                $dbError = $db->error();
                log_message('error', '[STUDENT-CONSENT-APPROVE] Database update failed: ' . json_encode($dbError));
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Failed to update consent status'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', '[STUDENT-CONSENT-APPROVE] Exception: ' . $e->getMessage());
            log_message('error', '[STUDENT-CONSENT-APPROVE] Stack trace: ' . $e->getTraceAsString());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'An error occurred while processing your request: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Deny edit consent request
     */
    public function denyEditConsent($applicationId = null)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        try {
            log_message('info', '[STUDENT-CONSENT-DENY] Method called for application ID: ' . $applicationId);
            
            $studentId = $this->session->get('student_id');
            log_message('info', '[STUDENT-CONSENT-DENY] Student ID from session: ' . $studentId);

            if (!$applicationId) {
                log_message('error', '[STUDENT-CONSENT-DENY] No application ID provided');
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Application ID is required'
                ]);
            }

            // Get application and verify ownership
            $application = $this->vehiclePassModel->find($applicationId);
            log_message('info', '[STUDENT-CONSENT-DENY] Application found: ' . ($application ? 'YES' : 'NO'));
            
            if (!$application) {
                log_message('error', '[STUDENT-CONSENT-DENY] Application not found');
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Application not found'
                ]);
            }

            if ($application['student_id'] != $studentId) {
                log_message('error', '[STUDENT-CONSENT-DENY] Unauthorized - App student_id: ' . $application['student_id'] . ', Session student_id: ' . $studentId);
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Unauthorized access'
                ]);
            }

            // Check if there's a pending consent request
            if ($application['edit_consent_status'] !== 'pending') {
                log_message('warning', '[STUDENT-CONSENT-DENY] No pending request - status: ' . $application['edit_consent_status']);
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'No pending consent request found'
                ]);
            }

            // Get optional notes from request
            $input = $this->request->getJSON(true) ?? [];
            $notes = $input['notes'] ?? '';
            log_message('info', '[STUDENT-CONSENT-DENY] Notes: ' . ($notes ? $notes : 'none'));

            // Update consent status to denied using query builder to avoid Model validation
            $db = \Config\Database::connect();
            $builder = $db->table('vehicle_passes');
            
            $updateData = [
                'edit_consent_status' => 'denied',
                'edit_consent_decided_at' => date('Y-m-d H:i:s'),
                'edit_consent_decided_by' => $studentId,
                'edit_consent_notes' => $notes
            ];
            
            log_message('info', '[STUDENT-CONSENT-DENY] Update data: ' . json_encode($updateData));
            
            $result = $builder->where('id', $applicationId)->update($updateData);
            
            log_message('info', '[STUDENT-CONSENT-DENY] Update result: ' . ($result ? 'SUCCESS' : 'FAILED'));
            
            if ($result) {
                log_message('info', "[STUDENT-CONSENT-DENY] Consent denied for application {$applicationId} by student {$studentId}");

                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Edit consent denied. The admin cannot modify your sticker number.'
                ]);
            } else {
                $dbError = $db->error();
                log_message('error', '[STUDENT-CONSENT-DENY] Database update failed: ' . json_encode($dbError));
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Failed to update consent status'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', '[STUDENT-CONSENT-DENY] Exception: ' . $e->getMessage());
            log_message('error', '[STUDENT-CONSENT-DENY] Stack trace: ' . $e->getTraceAsString());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'An error occurred while processing your request: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Process ID document with OCR to extract name
     * AJAX endpoint for real-time OCR processing
     * Validates that document is a Philippine Driver's License
     */
    public function processIDWithOCR()
    {
        // Start output buffering to catch any accidental output
        ob_start();
        
        // Disable error display to prevent HTML output in JSON response
        @ini_set('display_errors', '0');
        error_reporting(0);
        
        // Increase execution time for OCR processing (can take 60+ seconds)
        @ini_set('max_execution_time', '180'); // 3 minutes
        @set_time_limit(180);
        
        try {
            // Clear any previous output
            if (ob_get_length()) ob_clean();
            
            // Set JSON content type immediately
            $this->response->setContentType('application/json');
            
            $authCheck = $this->checkAuth();
            if ($authCheck) {
                ob_end_clean();
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Authentication required'
                ])->setStatusCode(401);
            }

            if ($this->request->getMethod() !== 'POST') {
                ob_end_clean();
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Invalid request method'
                ])->setStatusCode(405);
            }
            // Get uploaded file
            $file = $this->request->getFile('id_document');
            
            if (!$file || !$file->isValid()) {
                ob_end_clean();
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'No valid file uploaded'
                ])->setStatusCode(400);
            }

            // Validate file type
            $allowedMimes = ['image/jpeg', 'image/jpg', 'image/png'];
            if (!in_array($file->getMimeType(), $allowedMimes)) {
                ob_end_clean();
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Invalid file type. Only JPG and PNG images are supported for OCR.'
                ])->setStatusCode(400);
            }

            // Validate file size (max 5MB)
            if ($file->getSize() > 5 * 1024 * 1024) {
                ob_end_clean();
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'File too large. Maximum size is 5MB.'
                ])->setStatusCode(400);
            }

            log_message('info', '[OCR-PROCESS] Starting OCR for file: ' . $file->getName());

            // Create temporary directory if it doesn't exist
            $tempDir = WRITEPATH . 'uploads/temp/';
            if (!is_dir($tempDir)) {
                mkdir($tempDir, 0755, true);
            }

            // Generate unique filename
            $tempFileName = 'ocr_' . uniqid() . '_' . time() . '.' . $file->getExtension();
            $tempFilePath = $tempDir . $tempFileName;

            // Move file to temp location
            if (!$file->move($tempDir, $tempFileName)) {
                log_message('error', '[OCR-PROCESS] Failed to move uploaded file');
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Failed to save uploaded file'
                ])->setStatusCode(500);
            }

            log_message('info', '[OCR-PROCESS] File saved to: ' . $tempFilePath);

            // Initialize OCR service
            $ocrService = new OCRService();

            log_message('info', '[OCR-PROCESS] Using OCR service in cloud mode');

            // Extract text first for validation
            $textResult = $ocrService->extractText($tempFilePath);
            
            if (!$textResult['success']) {
                // Clean up temp file
                if (file_exists($tempFilePath)) unlink($tempFilePath);
                
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Failed to extract text from document: ' . ($textResult['error'] ?? 'Unknown error')
                ])->setStatusCode(422);
            }

            $rawText = $textResult['text'] ?? '';
            log_message('info', '[OCR-PROCESS] Raw text extracted, length: ' . strlen($rawText));

            // Validate that this is a Philippine Driver's License
            $validator = new \App\Services\DriverLicenseValidator();
            $validation = $validator->validateDriverLicense($rawText);

            log_message('info', '[DRIVER-LICENSE-VALIDATION] Validation result: ' . 
                        ($validation['is_valid'] ? 'VALID' : 'INVALID') . 
                        ' (Confidence: ' . round($validation['confidence'], 2) . '%)');

            if (!$validation['is_valid']) {
                // Clean up temp file
                if (file_exists($tempFilePath)) unlink($tempFilePath);
                
                log_message('warning', '[DRIVER-LICENSE-VALIDATION] Document rejected: ' . implode(', ', $validation['errors']));
                
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'This is not a valid Philippine Drivers License',
                    'validation' => $validation,
                    'message' => 'This is not a valid Philippine Drivers License. Please upload a clear photo of your LTO Driver\'s License.',
                    'raw_text' => $rawText
                ])->setStatusCode(422);
            }

            log_message('info', '[DRIVER-LICENSE-VALIDATION] ✅ Valid Philippine Driver\'s License detected');

            // Extract fields from ID (name, dob, expiry, license number)
            $result = $ocrService->extractFieldsFromID($tempFilePath);

            // Clean up temp file
            if (file_exists($tempFilePath)) {
                unlink($tempFilePath);
                log_message('info', '[OCR-PROCESS] Temp file cleaned up');
            }

            if ($result['success']) {
                log_message('info', '[OCR-PROCESS] ✅ Fields extracted successfully: ' . json_encode([
                    'name' => $result['name'],
                    'dob' => $result['dob'],
                    'expiry' => $result['expiry'],
                    'license' => $result['license_number'],
                    'address' => $result['address'],
                    'address_verified' => $result['address_verified'] ?? false
                ]));

                return $this->response->setJSON([
                    'success' => true,
                    'name' => $result['name'] ?? '',
                    'dob' => $result['dob'] ?? null,
                    'expiry' => $result['expiry'] ?? null,
                    'license_number' => $result['license_number'] ?? null,
                    'address' => $result['address'] ?? null,
                    'address_original' => $result['address_original'] ?? null,
                    'address_verified' => $result['address_verified'] ?? false,
                    'address_confidence' => $result['address_confidence'] ?? null,
                    'address_changes' => $result['address_changes'] ?? [],
                    'raw_text' => $result['raw_text'] ?? null,
                    'validation' => $validation,
                    'message' => 'Valid Philippine Driver\'s License. Fields extracted successfully.'
                ]);
            } else {
                log_message('warning', '[OCR-PROCESS] ⚠️ Could not extract fields reliably: ' . $result['error']);

                return $this->response->setJSON([
                    'success' => false,
                    'error' => $result['error'] ?? 'Could not extract fields',
                    'dob' => $result['dob'] ?? null,
                    'expiry' => $result['expiry'] ?? null,
                    'license_number' => $result['license_number'] ?? null,
                    'address' => $result['address'] ?? null,
                    'address_original' => $result['address_original'] ?? null,
                    'address_verified' => $result['address_verified'] ?? false,
                    'address_confidence' => $result['address_confidence'] ?? null,
                    'address_changes' => $result['address_changes'] ?? [],
                    'validation' => $validation,
                    'message' => 'Valid Driver\'s License, but could not extract all fields. Please enter manually.'
                ])->setStatusCode(422);
            }

        } catch (\Exception $e) {
            log_message('error', '[OCR-PROCESS] ❌ Exception: ' . $e->getMessage());
            
            // Clean up temp file if it exists
            if (isset($tempFilePath) && file_exists($tempFilePath)) {
                unlink($tempFilePath);
            }
            
            return $this->response->setJSON([
                'success' => false,
                'error' => 'OCR processing failed: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Process OR document with OCR to extract plate number
     */
    public function processORWithOCR()
    {
        try {
            $file = $this->request->getFile('file');
            
            if (!$file || !$file->isValid()) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'No valid file uploaded'
                ])->setStatusCode(400);
            }

            // Validate file
            $allowedMimes = ['image/jpeg', 'image/jpg', 'image/png'];
            if (!in_array($file->getMimeType(), $allowedMimes)) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Invalid file type. Only JPG and PNG images are supported.'
                ])->setStatusCode(400);
            }

            if ($file->getSize() > 5 * 1024 * 1024) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'File too large. Maximum size is 5MB.'
                ])->setStatusCode(400);
            }

            // Save to temp
            $tempDir = WRITEPATH . 'uploads/temp/';
            if (!is_dir($tempDir)) mkdir($tempDir, 0755, true);
            
            $tempFileName = 'or_ocr_' . uniqid() . '_' . time() . '.' . $file->getExtension();
            $tempFilePath = $tempDir . $tempFileName;
            
            if (!$file->move($tempDir, $tempFileName)) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Failed to save uploaded file'
                ])->setStatusCode(500);
            }

            // Extract plate from OR
            $ocrService = new OCRService();
            $result = $ocrService->extractPlateFromOR($tempFilePath);

            // Cleanup
            if (file_exists($tempFilePath)) unlink($tempFilePath);

            return $this->response->setJSON($result);

        } catch (\Exception $e) {
            log_message('error', '[OCR-OR] Exception: ' . $e->getMessage());
            if (isset($tempFilePath) && file_exists($tempFilePath)) unlink($tempFilePath);
            
            return $this->response->setJSON([
                'success' => false,
                'error' => 'OCR processing failed: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    // Note: processCRWithOCR method moved to end of file with enhanced extractFieldsFromCR implementation

    /**
     * Process plate photo with OCR
     */
    public function processPlateWithOCR()
    {
        try {
            $file = $this->request->getFile('file');
            
            if (!$file || !$file->isValid()) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'No valid file uploaded'
                ])->setStatusCode(400);
            }

            // Validate file
            $allowedMimes = ['image/jpeg', 'image/jpg', 'image/png'];
            if (!in_array($file->getMimeType(), $allowedMimes)) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Invalid file type. Only JPG and PNG images are supported.'
                ])->setStatusCode(400);
            }

            if ($file->getSize() > 5 * 1024 * 1024) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'File too large. Maximum size is 5MB.'
                ])->setStatusCode(400);
            }

            // Save to temp
            $tempDir = WRITEPATH . 'uploads/temp/';
            if (!is_dir($tempDir)) mkdir($tempDir, 0755, true);
            
            $tempFileName = 'plate_ocr_' . uniqid() . '_' . time() . '.' . $file->getExtension();
            $tempFilePath = $tempDir . $tempFileName;
            
            if (!$file->move($tempDir, $tempFileName)) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Failed to save uploaded file'
                ])->setStatusCode(500);
            }

            // Extract plate from photo
            $ocrService = new OCRService();
            $result = $ocrService->extractPlateFromPhoto($tempFilePath);

            // Cleanup
            if (file_exists($tempFilePath)) unlink($tempFilePath);

            return $this->response->setJSON($result);

        } catch (\Exception $e) {
            log_message('error', '[OCR-PLATE] Exception: ' . $e->getMessage());
            if (isset($tempFilePath) && file_exists($tempFilePath)) unlink($tempFilePath);
            
            return $this->response->setJSON([
                'success' => false,
                'error' => 'OCR processing failed: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Validate all documents and perform cross-document matching
     */
    public function validateDocuments()
    {
        try {
            $jsonData = $this->request->getJSON(true);
            $documents = $jsonData['documents'] ?? [];

            if (empty($documents)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'No documents provided for validation'
                ])->setStatusCode(400);
            }

            log_message('info', '[DOCUMENT-VALIDATION] Starting validation for ' . count($documents) . ' documents');

            // Initialize matching service
            $matchingService = new DocumentMatchingService();
            
            // Perform validation
            $validation = $matchingService->validateDocuments($documents);

            log_message('info', '[DOCUMENT-VALIDATION] Validation complete: ' . $validation['match_status'] . ' (' . $validation['overall_confidence'] . '%)');

            return $this->response->setJSON([
                'success' => true,
                'validation' => $validation
            ]);

        } catch (\Exception $e) {
            log_message('error', '[DOCUMENT-VALIDATION] Exception: ' . $e->getMessage());
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validation failed: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Upload sticker placement proof (for partially approved applications)
     */
    public function uploadStickerProof($applicationId = null)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        if ($this->request->getMethod() !== 'POST') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request method'
            ])->setStatusCode(400);
        }

        $studentId = $this->session->get('student_id');
        
        // Validate application
        $application = $this->vehiclePassModel->find($applicationId);
        
        if (!$application || $application['student_id'] != $studentId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Application not found or unauthorized'
            ])->setStatusCode(404);
        }

        // Check if application is approved (partially or fully)
        // Allow upload for partially_approved OR fully_approved if consent granted
        if ($application['status'] !== 'approved') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Application must be approved to upload sticker proof'
            ])->setStatusCode(400);
        }
        
        // For fully_approved, only allow if consent was granted (for re-upload)
        if ($application['approval_stage'] === 'fully_approved' && $application['edit_consent_status'] !== 'granted') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Sticker proof upload is only available for partially approved applications or after approving edit consent'
            ])->setStatusCode(400);
        }
        
        // Allow upload for valid stages in the workflow:
        // - 'partially_approved' (legacy/original)
        // - 'sticker_assigned' (admin assigned sticker number)
        // - 'payment_completed' (cashier entered OR number)
        // - 'fully_approved' (only if consent granted - handled above)
        $validStagesForUpload = ['partially_approved', 'sticker_assigned', 'payment_completed', 'fully_approved'];
        if (!in_array($application['approval_stage'], $validStagesForUpload)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid approval stage for sticker proof upload. Current stage: ' . ($application['approval_stage'] ?? 'none')
            ])->setStatusCode(400);
        }

        // Check if proof already submitted - ALLOW re-upload if edit consent was granted
        if ($application['sticker_placement_proof']) {
            // If consent was NOT granted, block re-upload
            if ($application['edit_consent_status'] !== 'granted') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Sticker proof has already been submitted. Please wait for verification.'
                ])->setStatusCode(400);
            }
            
            // If consent granted, delete old proof file before uploading new one
            log_message('info', "[STICKER-PROOF-REUPLOAD] Student {$studentId} re-uploading proof (consent granted) for application {$applicationId}");
            $oldProofPath = WRITEPATH . 'uploads/sticker_proof/' . $application['sticker_placement_proof'];
            if (file_exists($oldProofPath)) {
                @unlink($oldProofPath);
                log_message('info', "[STICKER-PROOF-REUPLOAD] Deleted old proof: {$application['sticker_placement_proof']}");
            }
        }

        // Handle file upload
        $file = $this->request->getFile('sticker_proof');
        
        if (!$file || !$file->isValid()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'No valid file uploaded'
            ])->setStatusCode(400);
        }

        // Validate file type
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        if (!in_array($file->getMimeType(), $allowedTypes)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Only JPG, JPEG, PNG and GIF images are allowed'
            ])->setStatusCode(400);
        }

        // Validate file size (max 5MB)
        if ($file->getSize() > 5 * 1024 * 1024) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'File size must not exceed 5MB'
            ])->setStatusCode(400);
        }

        try {
            // Generate unique filename
            $uploadPath = WRITEPATH . 'uploads/sticker_proof/';
            
            // Create directory if it doesn't exist
            if (!is_dir($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }

            $filename = 'sticker_proof_' . $applicationId . '_' . time() . '.' . $file->getExtension();
            $file->move($uploadPath, $filename);

            // Update application with sticker proof
            // Auto-approve re-uploads when consent was granted (student already went through full approval by GSU)
            // This proof was automatically approved because the student consented to the sticker number edit.
            // The application remains fully approved and no further GSU action is needed.
            if ($application['edit_consent_status'] === 'granted') {
                // Re-upload after consent - auto-approve (no GSU review needed)
                // Student already had their application fully approved by GSU.
                // The only reason they're re-uploading is because admin edited their sticker with consent.
                // Also reset consent fields to enable next edit cycle
                $updateData = [
                    'sticker_placement_proof' => $filename,
                    'sticker_placement_verified' => 1,
                    'sticker_placement_verified_at' => date('Y-m-d H:i:s'),
                    'approval_stage' => 'fully_approved', // Restore to fully approved
                    // Reset consent fields after re-upload to restart edit cycle
                    'edit_consent_requested' => 0,
                    'edit_consent_requested_at' => null,
                    'edit_consent_requested_by_type' => null,
                    'edit_consent_requested_by_name' => null,
                    'edit_consent_reason' => null,
                    'edit_consent_status' => null,
                    'edit_consent_decided_at' => null,
                    'edit_consent_decided_by' => null,
                    'edit_consent_notes' => null
                ];
                log_message('info', "[STICKER-PROOF-REUPLOAD] Auto-approved re-upload for app {$applicationId} (consent was granted - no GSU review needed). Restored to fully_approved.");
            } else {
                // First upload - needs GSU verification
                $updateData = [
                    'sticker_placement_proof' => $filename,
                    'sticker_placement_verified' => 0,
                    'sticker_placement_verified_at' => null
                ];
            }

            $updated = $this->vehiclePassModel->update($applicationId, $updateData);

            if ($updated) {
                log_message('info', "[STICKER-PROOF] Student {$studentId} uploaded sticker proof for application {$applicationId}");
                
                // TODO: Send notification to GSU admins about new proof submission
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Sticker placement proof uploaded successfully. Please wait for verification.',
                    'filename' => $filename
                ]);
            } else {
                // Delete uploaded file if database update failed
                unlink($uploadPath . $filename);
                
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to save proof information'
                ])->setStatusCode(500);
            }

        } catch (\Exception $e) {
            log_message('error', "[STICKER-PROOF] Error uploading proof: " . $e->getMessage());
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error uploading file: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * View sticker placement proof
     */
    public function viewStickerProof($applicationId)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        $studentId = $this->session->get('student_id');
        
        // Get application
        $application = $this->vehiclePassModel->find($applicationId);
        
        if (!$application || $application['student_id'] != $studentId) {
            return redirect()->to(base_url('student/vehicle-pass'))
                ->with('error', 'Application not found or unauthorized');
        }

        if (!$application['sticker_placement_proof']) {
            return redirect()->to(base_url('student/vehicle-pass'))
                ->with('error', 'No sticker proof uploaded for this application');
        }

        $filePath = WRITEPATH . 'uploads/sticker_proof/' . $application['sticker_placement_proof'];
        
        if (!file_exists($filePath)) {
            return redirect()->to(base_url('student/vehicle-pass'))
                ->with('error', 'Proof file not found');
        }

        // Serve the image
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $filePath);
        finfo_close($finfo);

        return $this->response
            ->setHeader('Content-Type', $mimeType)
            ->setBody(file_get_contents($filePath));
    }

    /**
     * Show document reupload page for applications requiring resubmission (GSU-selected documents only)
     */
    public function showReuploadForm($applicationId)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        $studentId = $this->session->get('student_id');
        
        // Get application
        $application = $this->vehiclePassModel->find($applicationId);
        
        if (!$application || $application['student_id'] != $studentId) {
            return redirect()->to(base_url('student/vehicle-pass'))
                ->with('error', 'Application not found or unauthorized');
        }

        // Check if resubmission is required
        if (!$application['requires_resubmission']) {
            return redirect()->to(base_url('student/vehicle-pass/view/' . $applicationId))
                ->with('info', 'This application does not require document resubmission');
        }

        // Parse required documents JSON
        $requiredDocuments = [];
        if (!empty($application['reupload_required_documents'])) {
            $requiredDocuments = json_decode($application['reupload_required_documents'], true) ?? [];
        }

        // If no specific documents are required, allow all documents to be uploaded
        if (empty($requiredDocuments)) {
            $requiredDocuments = ['or_document', 'cr_document', 'id_document', 'student_id_scan'];
        }

        $data = [
            'title' => 'Reupload Documents - ' . $application['application_number'],
            'application' => $application,
            'requiredDocuments' => $requiredDocuments,
            'reuploadReason' => $application['reupload_reason'] ?? '',
        ];

        return view('student/vehicle_pass/reupload', $data);
    }

    /**
     * Process document reupload submission
     * Handles both document uploads AND form field updates (personal info + vehicle info)
     */
    public function processReupload($applicationId)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        $studentId = $this->session->get('student_id');
        
        // Get application
        $application = $this->vehiclePassModel->find($applicationId);
        
        if (!$application || $application['student_id'] != $studentId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Application not found or unauthorized'
            ])->setStatusCode(403);
        }

        // Check if resubmission is required
        if (!$application['requires_resubmission']) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'This application does not require document resubmission'
            ])->setStatusCode(400);
        }

        // Parse required documents
        $requiredDocuments = [];
        if (!empty($application['reupload_required_documents'])) {
            $requiredDocuments = json_decode($application['reupload_required_documents'], true) ?? [];
        }

        // If empty, accept all documents
        if (empty($requiredDocuments)) {
            $requiredDocuments = ['or_document', 'cr_document', 'id_document', 'student_id_scan'];
        }

        // Handle file uploads - only for required documents
        $uploadedFiles = [];
        $updateData = [];
        $uploadDir = WRITEPATH . 'uploads/vehicle_pass_documents/';

        // Ensure upload directory exists
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        foreach ($requiredDocuments as $docField) {
            $file = $this->request->getFile($docField);
            
            if ($file && $file->isValid() && !$file->hasMoved()) {
                // Validate file size (5MB max, 3MB for student_id_scan)
                $maxSize = ($docField === 'student_id_scan') ? 3 * 1024 * 1024 : 5 * 1024 * 1024;
                
                if ($file->getSize() > $maxSize) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'File size for ' . $docField . ' exceeds the limit'
                    ])->setStatusCode(400);
                }

                try {
                    // Generate unique filename
                    $filename = $docField . '_' . $applicationId . '_reupload_' . time() . '.' . $file->getExtension();
                    $file->move($uploadDir, $filename);
                    
                    // Delete old file if exists
                    if (!empty($application[$docField])) {
                        $oldFilePath = $uploadDir . $application[$docField];
                        if (file_exists($oldFilePath)) {
                            @unlink($oldFilePath);
                        }
                    }
                    
                    $updateData[$docField] = $filename;
                    $uploadedFiles[] = $this->getDocumentLabel($docField);
                    
                } catch (\Exception $e) {
                    log_message('error', "[REUPLOAD] Error uploading {$docField}: " . $e->getMessage());
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Error uploading ' . $docField . ': ' . $e->getMessage()
                    ])->setStatusCode(500);
                }
            }
        }

        // If no files were uploaded
        if (empty($uploadedFiles)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'No documents were uploaded. Please select at least one document to reupload.'
            ])->setStatusCode(400);
        }

        // Update personal information fields if ID document is being reuploaded
        if (in_array('id_document', $requiredDocuments)) {
            $personalFields = ['applicant_name', 'applicant_dob', 'license_number', 'id_expiry', 'address'];
            $updatedPersonalFields = [];
            
            foreach ($personalFields as $field) {
                $value = $this->request->getPost($field);
                if ($value !== null && $value !== '') {
                    // Sanitize and validate the value
                    $value = trim($value);
                    
                    // Specific validations
                    if ($field === 'applicant_dob' || $field === 'id_expiry') {
                        // Validate date format
                        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                            $updateData[$field] = $value;
                            $updatedPersonalFields[] = $field;
                        }
                    } elseif ($field === 'applicant_name') {
                        // Validate name (letters, spaces, dots, hyphens, and apostrophes)
                        if (strlen($value) >= 2 && strlen($value) <= 255) {
                            $updateData[$field] = $value;
                            $updatedPersonalFields[] = $field;
                        }
                    } elseif ($field === 'license_number') {
                        // Validate license number format
                        if (strlen($value) >= 5 && strlen($value) <= 50) {
                            $updateData[$field] = strtoupper($value);
                            $updatedPersonalFields[] = $field;
                        }
                    } elseif ($field === 'address') {
                        // Validate address
                        if (strlen($value) >= 10 && strlen($value) <= 500) {
                            $updateData[$field] = $value;
                            $updatedPersonalFields[] = $field;
                        }
                    }
                }
            }
            
            if (!empty($updatedPersonalFields)) {
                log_message('info', "[REUPLOAD] Updated personal info fields: " . implode(', ', $updatedPersonalFields));
            }
        }

        // Update vehicle information fields if CR document is being reuploaded
        if (in_array('cr_document', $requiredDocuments)) {
            $vehicleFields = ['plate_number', 'vehicle_year', 'vehicle_make', 'vehicle_model', 'vehicle_color', 'vehicle_type'];
            $updatedVehicleFields = [];
            
            foreach ($vehicleFields as $field) {
                $value = $this->request->getPost($field);
                if ($value !== null && $value !== '') {
                    $value = trim($value);
                    
                    // Specific validations
                    if ($field === 'plate_number') {
                        // Validate plate number format
                        if (strlen($value) >= 6 && strlen($value) <= 15) {
                            // Check if plate number already exists (excluding current application)
                            $existingPlate = $this->vehiclePassModel
                                ->where('plate_number', strtoupper($value))
                                ->where('id !=', $applicationId)
                                ->first();
                            
                            if (!$existingPlate) {
                                $updateData[$field] = strtoupper($value);
                                $updatedVehicleFields[] = $field;
                            } else {
                                log_message('warning', "[REUPLOAD] Plate number {$value} already exists");
                            }
                        }
                    } elseif ($field === 'vehicle_year') {
                        // Validate year
                        $year = (int) $value;
                        if ($year >= 1900 && $year <= (date('Y') + 1)) {
                            $updateData[$field] = $year;
                            $updatedVehicleFields[] = $field;
                        }
                    } elseif ($field === 'vehicle_make' || $field === 'vehicle_model') {
                        // Validate make/model
                        if (strlen($value) >= 2 && strlen($value) <= 50) {
                            $updateData[$field] = $value;
                            $updatedVehicleFields[] = $field;
                        }
                    } elseif ($field === 'vehicle_color') {
                        // Validate color
                        if (strlen($value) >= 3 && strlen($value) <= 30) {
                            $updateData[$field] = $value;
                            $updatedVehicleFields[] = $field;
                        }
                    } elseif ($field === 'vehicle_type') {
                        // Validate vehicle type
                        if (in_array($value, ['motorcycle', '4_wheel'])) {
                            $updateData[$field] = $value;
                            $updatedVehicleFields[] = $field;
                        }
                    }
                }
            }
            
            if (!empty($updatedVehicleFields)) {
                log_message('info', "[REUPLOAD] Updated vehicle info fields: " . implode(', ', $updatedVehicleFields));
            }
        }

        // Update application with new documents, form fields, and clear resubmission flags
        $updateData['requires_resubmission'] = 0;
        $updateData['reupload_required_documents'] = null;
        $updateData['reupload_reason'] = null;
        $updateData['status'] = 'pending'; // Reset to pending for re-review
        $updateData['remarks'] = null; // Clear old remarks

        try {
            $this->vehiclePassModel->update($applicationId, $updateData);
            
            log_message('info', "[REUPLOAD] Student {$studentId} reuploaded documents for application {$applicationId}: " . implode(', ', $uploadedFiles));
            log_message('info', "[REUPLOAD] Updated fields: " . json_encode(array_keys($updateData)));
            
            // TODO: Send notification to GSU admins about document resubmission
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Documents uploaded successfully! Your application has been resubmitted for review.',
                'uploaded_files' => $uploadedFiles,
                'status_changed' => true
            ]);
            
        } catch (\Exception $e) {
            log_message('error', "[REUPLOAD] Error updating application {$applicationId}: " . $e->getMessage());
            
            // Delete uploaded files on failure
            foreach ($uploadedFiles as $filename) {
                if (file_exists($uploadDir . $filename)) {
                    @unlink($uploadDir . $filename);
                }
            }
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error saving documents. Please try again.'
            ])->setStatusCode(500);
        }
    }

    /**
     * Get user-friendly label for document field names
     */
    private function getDocumentLabel($fieldName)
    {
        $labels = [
            'or_document' => 'Official Receipt (OR)',
            'cr_document' => 'Certificate of Registration (CR)',
            'id_document' => 'Valid ID',
            'student_id_scan' => 'Student ID Scan',
            'sticker_placement_proof' => 'Sticker Placement Proof'
        ];
        
        return $labels[$fieldName] ?? ucfirst(str_replace('_', ' ', $fieldName));
    }

    /**
     * Process ID document OCR for auto-filling form fields
     */
    public function processIDOCR()
    {
        log_message('info', '[OCR-ID] Starting ID document OCR processing...');
        
        // Check authentication
        $authCheck = $this->checkAuth();
        if ($authCheck) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Authentication required'
            ])->setStatusCode(401);
        }

        // Check if file was uploaded
        $file = $this->request->getFile('id_document');
        
        if (!$file || !$file->isValid()) {
            log_message('error', '[OCR-ID] No valid file uploaded');
            return $this->response->setJSON([
                'success' => false,
                'message' => 'No valid file uploaded'
            ])->setStatusCode(400);
        }

        log_message('info', '[OCR-ID] File received: ' . $file->getName() . ' (' . $file->getSize() . ' bytes)');

        try {
            // Initialize OCR service
            $ocrService = new OCRService();
            
            // Temporary save the file for OCR processing
            $tempPath = WRITEPATH . 'uploads/temp/';
            if (!is_dir($tempPath)) {
                mkdir($tempPath, 0755, true);
            }
            
            $tempFile = $tempPath . 'ocr_' . time() . '_' . $file->getName();
            $file->move($tempPath, basename($tempFile));
            
            log_message('info', '[OCR-ID] File saved to temp location: ' . $tempFile);
            
            // Process OCR
            log_message('info', '[OCR-ID] Calling OCR service...');
            $ocrResult = $ocrService->extractDriversLicenseInfo($tempFile);
            
            log_message('info', '[OCR-ID] OCR processing complete. Result: ' . json_encode($ocrResult));
            
            // Clean up temp file
            if (file_exists($tempFile)) {
                @unlink($tempFile);
            }
            
            if ($ocrResult['success']) {
                log_message('info', '[OCR-ID] OCR extraction successful');
                
                // Return the extracted data
                return $this->response->setJSON([
                    'success' => true,
                    'name' => $ocrResult['name'] ?? '',
                    'dob' => $ocrResult['dob'] ?? '',
                    'expiry' => $ocrResult['expiry'] ?? '',
                    'license_number' => $ocrResult['license_number'] ?? '',
                    'address' => $ocrResult['address'] ?? '',
                    'message' => 'OCR extraction successful'
                ]);
            } else {
                log_message('error', '[OCR-ID] OCR extraction failed: ' . ($ocrResult['message'] ?? 'Unknown error'));
                
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $ocrResult['message'] ?? 'Failed to extract text from document. Please try another image or enter manually.'
                ])->setStatusCode(400);
            }
            
        } catch (\Exception $e) {
            log_message('error', '[OCR-ID] Exception during OCR processing: ' . $e->getMessage());
            log_message('error', '[OCR-ID] Stack trace: ' . $e->getTraceAsString());
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred while processing the document: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Process CR (Certificate of Registration) document OCR for auto-filling vehicle information
     * Extracts: plate_number, year_model, make (vehicle manufacturer)
     * Locks: plate_number, year_model, make fields after OCR
     */
    public function processCRWithOCR()
    {
        log_message('info', '[OCR-CR] Starting CR document OCR processing...');
        
        // Check authentication
        $authCheck = $this->checkAuth();
        if ($authCheck) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Authentication required'
            ])->setStatusCode(401);
        }

        // Check if file was uploaded
        $file = $this->request->getFile('cr_document');
        
        if (!$file || !$file->isValid()) {
            log_message('error', '[OCR-CR] No valid file uploaded');
            return $this->response->setJSON([
                'success' => false,
                'message' => 'No valid file uploaded'
            ])->setStatusCode(400);
        }

        log_message('info', '[OCR-CR] File received: ' . $file->getName() . ' (' . $file->getSize() . ' bytes)');

        try {
            // Initialize OCR service
            $ocrService = new OCRService();
            
            // Temporary save the file for OCR processing
            $tempPath = WRITEPATH . 'uploads/temp/';
            if (!is_dir($tempPath)) {
                mkdir($tempPath, 0755, true);
            }
            
            $tempFile = $tempPath . 'cr_ocr_' . time() . '_' . $file->getName();
            $file->move($tempPath, basename($tempFile));
            
            log_message('info', '[OCR-CR] File saved to temp location: ' . $tempFile);
            
            // Process OCR using the new extractFieldsFromCR method
            log_message('info', '[OCR-CR] Calling OCR service for CR extraction...');
            $ocrResult = $ocrService->extractFieldsFromCR($tempFile);
            
            log_message('info', '[OCR-CR] OCR processing complete. Result: ' . json_encode($ocrResult));
            
            // Clean up temp file
            if (file_exists($tempFile)) {
                @unlink($tempFile);
            }
            
            if ($ocrResult['success']) {
                log_message('info', '[OCR-CR] OCR extraction successful');
                
                // Return the extracted vehicle data
                return $this->response->setJSON([
                    'success' => true,
                    'plate_number' => $ocrResult['plate_number'] ?? '',
                    'year_model' => $ocrResult['year_model'] ?? '',
                    'make' => $ocrResult['make'] ?? '',
                    'series' => $ocrResult['series'] ?? '',
                    'body_type' => $ocrResult['body_type'] ?? '',
                    'engine_number' => $ocrResult['engine_number'] ?? '',
                    'chassis_number' => $ocrResult['chassis_number'] ?? '',
                    'mv_file_no' => $ocrResult['mv_file_no'] ?? '',
                    'confidence' => $ocrResult['confidence'] ?? 0,
                    'message' => 'CR OCR extraction successful',
                    'raw_text' => $ocrResult['raw_text'] ?? ''
                ]);
            } else {
                log_message('error', '[OCR-CR] OCR extraction failed: ' . ($ocrResult['message'] ?? 'Unknown error'));
                
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $ocrResult['message'] ?? 'Failed to extract text from CR document. Please try another image or enter manually.',
                    'raw_text' => $ocrResult['raw_text'] ?? ''
                ])->setStatusCode(400);
            }
            
        } catch (\Exception $e) {
            log_message('error', '[OCR-CR] Exception during OCR processing: ' . $e->getMessage());
            log_message('error', '[OCR-CR] Stack trace: ' . $e->getTraceAsString());
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred while processing the CR document: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

}