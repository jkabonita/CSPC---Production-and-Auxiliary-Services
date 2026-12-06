<?php

namespace App\Controllers\GSUAdmin;

use App\Controllers\BaseController;
use App\Models\VehiclePassModel;
use App\Models\StudentModel;
use App\Models\AdminModel;
use App\Services\ComprehensiveNotificationService;
use App\Services\VehiclePassEmailService;

class VehiclePassController extends BaseController
{
    protected $vehiclePassModel;
    protected $studentModel;
    protected $adminModel;
    protected $session;

    public function __construct()
    {
        helper(['dynamic_url']); // Load the dynamic URL helper
        $this->vehiclePassModel = new VehiclePassModel();
        $this->studentModel = new StudentModel();
        $this->adminModel = new AdminModel();
        $this->session = session();
    }

    /**
     * Check GSU Admin authentication
     * FIXED: Use SessionManager for consistency with GSUAdminAuthFilter to prevent redirect loops
     */
    private function checkAuth()
    {
        // Use SessionManager for consistency with filters (prevents redirect loop for partial access users)
        $sessionManager = new \App\Services\SessionManager();
        
        if (!$sessionManager->isUserLoggedIn('gsu_admin')) {
            return redirect()->to(base_url('gsu/login'));
        }

        // Get user session data from SessionManager
        $gsuAdminData = $sessionManager->getUserSession('gsu_admin');
        $gsuAdmin = $this->adminModel->find($gsuAdminData['id'] ?? 0);
        
        if (!$gsuAdmin) {
            $sessionManager->logoutUserType('gsu_admin');
            return redirect()->to(base_url('gsu/login'))->with('error', 'GSU Admin account not found.');
        }

        return null;
    }

    /**
     * Get current GSU admin access level (always fresh from database)
     * FIXED: Do NOT call setUserSession() to avoid clearing legacy session keys
     */
    private function getAccessLevel()
    {
        $sessionManager = new \App\Services\SessionManager();
        $gsuAdminData = $sessionManager->getUserSession('gsu_admin');
        
        if (!$gsuAdminData || !isset($gsuAdminData['id'])) {
            return 'partial'; // Default to partial if no session
        }
        
        // ALWAYS get fresh data from database for real-time access level checking
        $gsuAdmin = $this->adminModel->find($gsuAdminData['id']);
        
        if (!$gsuAdmin) {
            return 'partial'; // Default to partial if admin not found
        }
        
        // FIXED: Just return the access level without calling setUserSession()
        // Calling setUserSession() clears and resets legacy keys, causing redirect loops
        $freshAccessLevel = $gsuAdmin['access_level'] ?? 'partial';
        
        // Use simple session set instead (does not trigger legacy key reset)
        session()->set('gsu_access_level', $freshAccessLevel);
        
        return $freshAccessLevel;
    }

    /**
     * List all vehicle pass applications
     */
    public function index()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        // Check access level - block partial access users from main index
        $accessLevel = $this->getAccessLevel();
        if ($accessLevel === 'partial') {
            // Check if this is an AJAX request
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'error' => 'Access denied. Partial access users can only view approved applications.',
                    'access_level' => 'partial',
                    'redirect_url' => base_url('gsu/vehicle-pass/approved')
                ]);
            } else {
                // For regular page requests, redirect to approved applications
                return redirect()->to(base_url('gsu/vehicle-pass/approved'))
                    ->with('info', 'You have been redirected to approved applications (partial access)');
            }
        }

        // Get GSU admin data for layout (needed for notifications)
        $gsuAdmin = $this->adminModel->find($this->session->get('gsu_admin_id'));

        // Auto-expire any passes with expired QR codes or sticker validity (on-the-fly validation)
        $this->vehiclePassModel->runAllExpirationChecks();

        // Load ALL applications for client-side filtering
        $applications = $this->vehiclePassModel->getApplicationsWithStudentDetails();

        // Get statistics
        $statistics = $this->vehiclePassModel->getStatistics();

        $data = [
            'title' => 'Vehicle Pass Management - GSU Admin',
            'gsu_admin' => $gsuAdmin, // Add for notifications to work
            'access_level' => $accessLevel,
            'vehiclePassStats' => $statistics, // Add for notification badge
            'applications' => $applications,
            'statistics' => $statistics
        ];

        return view('gsu_admin/vehicle_pass/index', $data);
    }

    /**
     * List only approved vehicle pass applications (for partial access users)
     */
    public function approved()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        // Get GSU admin data for layout (needed for notifications)
        $gsuAdmin = $this->adminModel->find($this->session->get('gsu_admin_id'));
        $accessLevel = $this->getAccessLevel();

        // Auto-expire any passes with expired QR codes or sticker validity (on-the-fly validation)
        $this->vehiclePassModel->runAllExpirationChecks();

        // Load only approved applications
        $applications = $this->vehiclePassModel
            ->select('vehicle_passes.*, vehicle_passes.applicant_name as display_name, student_profiles.name as profile_name, students_auth.email, student_profiles.phone, student_profiles.student_id_number, student_profiles.college, student_profiles.program')
            ->join('student_profiles', 'student_profiles.student_id = vehicle_passes.student_id', 'left')
            ->join('students_auth', 'students_auth.id = vehicle_passes.student_id', 'left')
            ->where('vehicle_passes.status', 'approved')
            ->orderBy('vehicle_passes.updated_at', 'DESC')
            ->findAll();

        // Get approved-only statistics
        $statistics = [
            'total' => count($applications),
            'approved' => count($applications),
            'pending' => 0,
            'rejected' => 0,
            'under_review' => 0,
            'cancelled' => 0,
            'expired' => 0
        ];

        $data = [
            'title' => 'Approved Vehicle Passes - GSU Admin (Partial Access)',
            'gsu_admin' => $gsuAdmin,
            'access_level' => $accessLevel,
            'vehiclePassStats' => $statistics,
            'applications' => $applications,
            'statistics' => $statistics,
            'is_partial_access' => true
        ];

        return view('gsu_admin/vehicle_pass/approved', $data);
    }

    /**
     * API endpoint to get approved applications data for AJAX refresh
     * Returns JSON with table HTML and statistics
     */
    public function getApprovedApplications()
    {
        // Check authentication via SessionManager
        $sessionManager = new \App\Services\SessionManager();
        
        if (!$sessionManager->isUserLoggedIn('gsu_admin')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized access'
            ])->setStatusCode(401);
        }
        
        try {
            // Auto-expire any passes with expired QR codes or sticker validity
            $this->vehiclePassModel->runAllExpirationChecks();
            
            // Load only approved applications
            $applications = $this->vehiclePassModel
                ->select('vehicle_passes.*, vehicle_passes.applicant_name as display_name, student_profiles.name as profile_name, students_auth.email, student_profiles.phone, student_profiles.student_id_number, student_profiles.college, student_profiles.program')
                ->join('student_profiles', 'student_profiles.student_id = vehicle_passes.student_id', 'left')
                ->join('students_auth', 'students_auth.id = vehicle_passes.student_id', 'left')
                ->where('vehicle_passes.status', 'approved')
                ->orderBy('vehicle_passes.updated_at', 'DESC')
                ->findAll();
            
            // Calculate statistics
            $activePassesCount = count(array_filter($applications, function($app) {
                return !empty($app['sticker_number']) && ($app['sticker_valid_until'] ?? '') > date('Y-m-d');
            }));
            
            $withStickersCount = count(array_filter($applications, function($app) {
                return !empty($app['sticker_number']);
            }));
            
            $thisWeekCount = count(array_filter($applications, function($app) {
                return isset($app['approved_at']) && strtotime($app['approved_at']) >= strtotime('-1 week');
            }));
            
            // Generate table HTML
            $html = $this->generateApprovedTableHtml($applications);
            
            return $this->response->setJSON([
                'success' => true,
                'html' => $html,
                'stats' => [
                    'total_approved' => count($applications),
                    'active_passes' => $activePassesCount,
                    'with_stickers' => $withStickersCount,
                    'this_week' => $thisWeekCount
                ],
                'timestamp' => time()
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Error fetching approved applications: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error fetching data'
            ])->setStatusCode(500);
        }
    }
    
    /**
     * Generate HTML for approved applications table body
     */
    private function generateApprovedTableHtml($applications)
    {
        if (empty($applications)) {
            return '
                <tr>
                    <td colspan="8" class="px-4 py-8 text-center">
                        <div class="flex flex-col items-center">
                            <div class="w-12 h-12 bg-gray-2 rounded-full flex items-center justify-center mb-3">
                                <i class="fas fa-check-circle text-2xl text-bodydark"></i>
                            </div>
                            <p class="font-medium text-black">No Approved Applications</p>
                            <p class="text-xs text-bodydark mt-1">There are currently no approved vehicle pass applications.</p>
                        </div>
                    </td>
                </tr>';
        }
        
        $html = '';
        foreach ($applications as $app) {
            $vType = $app['vehicle_type'] ?? 'motorcycle';
            $vTypeIcon = $vType === '4_wheel' ? 'fa-car' : 'fa-motorcycle';
            $vTypeClass = $vType === '4_wheel' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800';
            $vTypeLabel = $vType === '4_wheel' ? '4W' : 'MC';
            
            // Approval stage config
            $approvalConfig = match($app['approval_stage'] ?? '') {
                'partially_approved' => ['bg-yellow-500 text-white', 'hourglass-half', 'Partially Approved'],
                'fully_approved' => ['bg-green-600 text-white', 'check-double', 'Fully Approved'],
                default => ['bg-blue-600 text-white', 'clock', 'Approved (Pending submission of Proof)']
            };
            
            // Valid until logic
            $validUntilHtml = '';
            if (!empty($app['sticker_valid_until'])) {
                $validUntil = strtotime($app['sticker_valid_until']);
                $isExpired = $validUntil < time();
                $daysLeft = ceil(($validUntil - time()) / (24 * 60 * 60));
                $dateFormatted = date('M j, Y', $validUntil);
                
                if ($isExpired) {
                    $colorClass = 'text-meta-1';
                    $badgeClass = 'bg-meta-1/10 text-meta-1';
                    $badgeIcon = 'fa-ban';
                    $badgeText = 'Expired';
                } elseif ($daysLeft <= 30) {
                    $colorClass = 'text-meta-6';
                    $badgeClass = 'bg-meta-6/10 text-meta-6';
                    $badgeIcon = 'fa-clock';
                    $badgeText = $daysLeft . 'd left';
                } else {
                    $colorClass = 'text-meta-3';
                    $badgeClass = 'bg-meta-3/10 text-meta-3';
                    $badgeIcon = 'fa-check';
                    $badgeText = 'Valid';
                }
                
                $validUntilHtml = '
                    <div class="font-medium text-xs ' . $colorClass . '">' . $dateFormatted . '</div>
                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-medium mt-0.5 ' . $badgeClass . '">
                        <i class="fas ' . $badgeIcon . ' text-xs mr-1"></i>' . $badgeText . '
                    </span>';
            } else {
                $validUntilHtml = '<span class="text-bodydark text-xs">No expiry</span>';
            }
            
            // Sticker HTML
            $stickerHtml = '';
            if (!empty($app['sticker_number'])) {
                $stickerHtml = '
                    <div class="inline-flex items-center px-2 py-1 bg-meta-3 text-white rounded font-semibold">
                        <i class="fas fa-tag text-xs mr-1"></i>' . esc($app['sticker_number']) . '
                    </div>';
                if (!empty($app['sticker_assigned_at'])) {
                    $stickerHtml .= '<div class="text-xs text-bodydark mt-0.5">' . date('M j, Y', strtotime($app['sticker_assigned_at'])) . '</div>';
                }
            } else {
                $stickerHtml = '
                    <span class="inline-flex items-center px-2 py-1 bg-meta-6 text-white rounded text-xs font-semibold">
                        <i class="fas fa-exclamation-triangle text-xs mr-1"></i>Not Assigned
                    </span>';
            }
            
            $html .= '
                <tr class="hover:bg-gray-2 transition-colors group" data-app-id="' . $app['id'] . '" data-approved-date="' . (!empty($app['approved_at']) ? date('Y-m-d', strtotime($app['approved_at'])) : '') . '" data-has-sticker="' . (empty($app['sticker_number']) ? '0' : '1') . '" data-searchable="' . esc(strtolower(($app['applicant_name'] ?? '') . ' ' . ($app['display_name'] ?? '') . ' ' . ($app['email'] ?? '') . ' ' . ($app['application_number'] ?? '') . ' ' . ($app['plate_number'] ?? '') . ' ' . ($app['sticker_number'] ?? '') . ' ' . ($app['vehicle_make'] ?? '') . ' ' . ($app['vehicle_model'] ?? ''))) . '">
                    <td class="px-3 py-2.5">
                        <div class="font-semibold text-primary">' . esc($app['application_number'] ?? 'N/A') . '</div>
                        <div class="text-xs text-bodydark md:hidden">' . esc($app['applicant_name'] ?? $app['display_name'] ?? 'N/A') . '</div>
                    </td>
                    <td class="px-3 py-2.5 hidden md:table-cell">
                        <div class="font-medium text-black">' . esc($app['applicant_name'] ?? $app['display_name'] ?? 'N/A') . '</div>
                        <div class="text-xs text-bodydark truncate max-w-[200px]">' . esc($app['email'] ?? $app['student_email'] ?? 'N/A') . '</div>
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-medium bg-primary/10 text-primary mt-0.5">' . ucfirst($app['applicant_type'] ?? 'student') . '</span>
                    </td>
                    <td class="px-3 py-2.5">
                        <div class="font-medium text-black">
                            <span class="inline-flex items-center px-1 py-0.5 rounded text-xs font-medium ' . $vTypeClass . ' mr-1" title="' . ($vType === '4_wheel' ? '4-Wheel Vehicle' : 'Motorcycle') . '">
                                <i class="fas ' . $vTypeIcon . ' mr-0.5"></i>' . $vTypeLabel . '
                            </span>
                            ' . esc(($app['vehicle_make'] ?? '') . ' ' . ($app['vehicle_model'] ?? '')) . '
                        </div>
                        <div class="text-xs text-bodydark">' . esc(($app['vehicle_year'] ?? '') . ' • ' . ($app['vehicle_color'] ?? '')) . '</div>
                        <div class="inline-flex items-center px-1.5 py-0.5 bg-black text-white rounded text-xs font-medium mt-0.5">' . esc($app['plate_number'] ?? 'N/A') . '</div>
                    </td>
                    <td class="px-3 py-2.5">' . $stickerHtml . '</td>
                    <td class="px-3 py-2.5">
                        <span class="inline-flex items-center px-3 py-1.5 rounded-full text-sm font-semibold ' . $approvalConfig[0] . '">
                            <i class="fas fa-' . $approvalConfig[1] . ' mr-2"></i>' . $approvalConfig[2] . '
                        </span>
                    </td>
                    <td class="px-3 py-2.5 hidden md:table-cell">
                        <div class="font-medium text-black text-xs">' . (!empty($app['approved_at']) ? date('M j, Y', strtotime($app['approved_at'])) : 'N/A') . '</div>
                        <div class="text-xs text-bodydark">' . (!empty($app['approved_at']) ? date('g:i A', strtotime($app['approved_at'])) : '') . '</div>
                    </td>
                    <td class="px-3 py-2.5 hidden lg:table-cell">' . $validUntilHtml . '</td>
                </tr>';
        }
        
        return $html;
    }

    /**
     * View single application details
     */
    public function view($applicationId)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        // Get GSU admin data for layout (needed for notifications)
        $gsuAdmin = $this->adminModel->find($this->session->get('gsu_admin_id'));
        
        // Check access level
        $accessLevel = $this->getAccessLevel();

        // Check expiration status first and update if needed
        $this->vehiclePassModel->checkAndGetPass((int)$applicationId);

        // Get application with student details
        $application = $this->vehiclePassModel
            ->select('vehicle_passes.*, student_profiles.name, students_auth.email, student_profiles.phone, student_profiles.student_id_number, student_profiles.college, student_profiles.program')
            ->join('student_profiles', 'student_profiles.student_id = vehicle_passes.student_id')
            ->join('students_auth', 'students_auth.id = vehicle_passes.student_id')
            ->find($applicationId);

        if (!$application) {
            $redirectUrl = $accessLevel === 'partial' ? 'gsu/vehicle-pass/approved' : 'gsu/vehicle-pass';
            return redirect()->to(base_url($redirectUrl))
                ->with('error', 'Vehicle pass application not found.');
        }
        
        // Partial access users can only view approved applications
        if ($accessLevel === 'partial' && $application['status'] !== 'approved') {
            return redirect()->to(base_url('gsu/vehicle-pass/approved'))
                ->with('error', 'You can only view approved applications.');
        }

        // Get reviewer/approver details if available
        $reviewedBy = null;
        $approvedBy = null;

        if ($application['reviewed_by']) {
            $reviewedBy = $this->adminModel->find($application['reviewed_by']);
        }

        if ($application['approved_by']) {
            $approvedBy = $this->adminModel->find($application['approved_by']);
        }

        // Get submission history
        $submissionHistory = $this->getSubmissionHistory($applicationId);

        // Get statistics for notification badge in layout
        $statistics = $this->vehiclePassModel->getStatistics();

        $data = [
            'title' => 'Vehicle Pass Application Details',
            'gsu_admin' => $gsuAdmin, // Add for notifications to work
            'vehiclePassStats' => $statistics, // Add for notification badge
            'application' => $application,
            'reviewedBy' => $reviewedBy,
            'approvedBy' => $approvedBy,
            'submissionHistory' => $submissionHistory
        ];

        return view('gsu_admin/vehicle_pass/view', $data);
    }

    /**
     * Update application status with comprehensive notifications
     */
    public function updateStatus()
    {
        
        log_message('info', '🔵 [GSU-UPDATE-STATUS] ==================== METHOD CALLED ====================');
        log_message('info', '🔵 [GSU-UPDATE-STATUS] Request Method: ' . $this->request->getMethod());
        log_message('info', '🔵 [GSU-UPDATE-STATUS] Is AJAX: ' . ($this->request->isAJAX() ? 'YES' : 'NO'));
        log_message('info', '🔵 [GSU-UPDATE-STATUS] Content-Type: ' . $this->request->getHeaderLine('Content-Type'));
        log_message('info', '🔵 [GSU-UPDATE-STATUS] X-Requested-With: ' . $this->request->getHeaderLine('X-Requested-With'));
        log_message('info', '🔵 [GSU-UPDATE-STATUS] Raw Body: ' . $this->request->getBody());
        log_message('info', '🔵 [GSU-UPDATE-STATUS] Raw POST Data: ' . json_encode($this->request->getPost()));
        
        $authCheck = $this->checkAuth();
        if ($authCheck) {
            log_message('error', '❌ [GSU-UPDATE-STATUS] Authentication failed');
            
            // Return JSON for AJAX, redirect for normal requests
            if ($this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Authentication failed'
                ])->setStatusCode(401);
            }
            return $authCheck;
        }
        
        log_message('info', '✅ [GSU-UPDATE-STATUS] Authentication successful');
        
        // Check access level - block partial access users from modifying applications
        $accessLevel = $this->getAccessLevel();
        if ($accessLevel === 'partial') {
            log_message('warning', '⚠️ [GSU-UPDATE-STATUS] Partial access user tried to update status');
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Access denied. Partial access users cannot modify applications.',
                    'redirect_url' => base_url('gsu/vehicle-pass/approved')
                ])->setStatusCode(403);
            }
            return redirect()->to(base_url('gsu/vehicle-pass/approved'))
                ->with('error', 'Access denied. Partial access users cannot modify applications.');
        }

        if ($this->request->getMethod() !== 'POST') {
            log_message('error', '❌ [GSU-UPDATE-STATUS] Invalid request method: ' . $this->request->getMethod());
            
            // Return JSON for AJAX, redirect for normal requests
            if ($this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Invalid request method'
                ])->setStatusCode(400);
            }
            return redirect()->back()->with('error', 'Invalid request method.');
        }

        // Parse JSON body if content-type is application/json
        $isJson = strpos($this->request->getHeaderLine('Content-Type'), 'application/json') !== false;
        log_message('info', '🔵 [GSU-UPDATE-STATUS] Is JSON request: ' . ($isJson ? 'YES' : 'NO'));
        
        if ($isJson) {
            $jsonData = json_decode($this->request->getBody(), true);
            log_message('info', '🔵 [GSU-UPDATE-STATUS] Parsed JSON data: ' . json_encode($jsonData));
            
            $applicationId = $jsonData['application_id'] ?? null;
            $status = $jsonData['status'] ?? null;
            $remarks = $jsonData['remarks'] ?? null;
            $requireResubmission = ($jsonData['require_resubmission'] ?? '0') == '1';
            $resubmitDocuments = $jsonData['resubmit_documents'] ?? []; // Get selected documents
        } else {
            // Regular POST form data
            $applicationId = $this->request->getPost('application_id');
            $status = $this->request->getPost('status');
            $remarks = $this->request->getPost('remarks');
            $requireResubmission = $this->request->getPost('require_resubmission') == '1';
            $resubmitDocuments = $this->request->getPost('resubmit_documents') ?? []; // Get selected documents
        }
        
        $gsuAdminId = $this->session->get('gsu_admin_id');

        log_message('info', "🔵 [GSU-UPDATE-STATUS] Processing: App ID = {$applicationId}, Status = {$status}, GSU Admin = {$gsuAdminId}");
        log_message('info', "🔵 [GSU-UPDATE-STATUS] Require Resubmission: " . ($requireResubmission ? 'YES' : 'NO'));
        log_message('info', "🔵 [GSU-UPDATE-STATUS] Resubmit Documents: " . json_encode($resubmitDocuments));
        log_message('info', "🔵 [GSU-UPDATE-STATUS] Remarks: " . ($remarks ?: 'None'));

        // Validate inputs
        if (!$applicationId || !$status) {
            log_message('error', '❌ [GSU-UPDATE-STATUS] Missing required data');
            
            // Return JSON for AJAX, redirect for normal requests
            if ($this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Invalid request data'
                ])->setStatusCode(400);
            }
            return redirect()->back()->with('error', 'Invalid request data.');
        }

        $validStatuses = ['pending', 'under_review', 'approved', 'rejected'];
        if (!in_array($status, $validStatuses)) {
            log_message('error', '❌ [GSU-UPDATE-STATUS] Invalid status: ' . $status);
            
            // Return JSON for AJAX, redirect for normal requests
            if ($this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Invalid status'
                ])->setStatusCode(400);
            }
            return redirect()->back()->with('error', 'Invalid status.');
        }

        // Get application
        $application = $this->vehiclePassModel->find($applicationId);
        if (!$application) {
            log_message('error', '❌ [GSU-UPDATE-STATUS] Application not found: ' . $applicationId);
            
            // Return JSON for AJAX, redirect for normal requests
            if ($this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Application not found'
                ])->setStatusCode(404);
            }
            return redirect()->back()->with('error', 'Application not found.');
        }

        log_message('info', "✅ [GSU-UPDATE-STATUS] Application found: ID={$application['id']}, Student={$application['student_id']}, Current Status={$application['status']}");

        // ========== NEW APPROVAL FLOW: GSU Approved as First Stage ==========
        // WORKFLOW: 
        //   1. GSU Approve → status='approved', approval_stage='gsu_approved'
        //   2. Admin Scan QR & Assign Sticker → approval_stage='sticker_assigned'
        //   3. Cashier Enter OR → approval_stage='payment_completed'
        //   4. User Upload Proof → GSU Full Approve → approval_stage='fully_approved'
        
        $updateData = [
            'status' => $status,
            'remarks' => $remarks,
            'reviewed_by' => $gsuAdminId,
            'reviewed_at' => date('Y-m-d H:i:s')
        ];
        
        // If approving, set to GSU approved stage (waiting for Admin to assign sticker)
        if ($status === 'approved') {
            $updateData['approval_stage'] = 'gsu_approved';
            $updateData['approved_by'] = $gsuAdminId;
            $updateData['approved_at'] = date('Y-m-d H:i:s');
            // Set QR code expiration to 7 days from approval
            $updateData['qr_expires_at'] = date('Y-m-d H:i:s', strtotime('+7 days'));
            log_message('info', "🔵 [GSU-UPDATE-STATUS] Setting approval_stage to 'gsu_approved' - Admin must assign sticker next");
            log_message('info', "🔵 [GSU-UPDATE-STATUS] Setting QR code expiration to 7 days: " . $updateData['qr_expires_at']);
        }
        
        // If rejecting, reset approval stage
        if ($status === 'rejected') {
            $updateData['approval_stage'] = 'pending';
        }
        
        // Handle resubmission requirement
        $isUpdatingResubmission = false; // Track if this is updating an existing request
        if ($requireResubmission) {
            // Check if this is an UPDATE to an existing resubmission request
            if (!empty($application['requires_resubmission']) && !empty($application['reupload_required_documents'])) {
                $isUpdatingResubmission = true;
                log_message('info', "🔵 [GSU-UPDATE-STATUS] UPDATING existing resubmission request");
                log_message('info', "🔵 [GSU-UPDATE-STATUS] Previous documents: {$application['reupload_required_documents']}");
                log_message('info', "🔵 [GSU-UPDATE-STATUS] Previous reason: " . ($application['reupload_reason'] ?? 'None'));
            } else {
                log_message('info', "🔵 [GSU-UPDATE-STATUS] CREATING new resubmission request");
            }
            
            $updateData['requires_resubmission'] = 1;
            // Store selected documents as JSON
            if (!empty($resubmitDocuments)) {
                $updateData['reupload_required_documents'] = json_encode($resubmitDocuments);
                log_message('info', "🔵 [GSU-UPDATE-STATUS] Storing resubmit documents: " . $updateData['reupload_required_documents']);
            }
            // Store the reason in reupload_reason field (not remarks)
            if (!empty($remarks)) {
                $updateData['reupload_reason'] = $remarks;
                log_message('info', "🔵 [GSU-UPDATE-STATUS] Storing resubmit reason: " . $remarks);
            }
        }

        // Update status with resubmission flag
        log_message('info', "🔵 [GSU-UPDATE-STATUS] Attempting to update status from '{$application['status']}' to '{$status}'");
        $updated = $this->vehiclePassModel->update($applicationId, $updateData);
        
        if ($updated) {
            log_message('info', "✅ [GSU-UPDATE-STATUS] Status update successful");
        } else {
            log_message('error', "❌ [GSU-UPDATE-STATUS] Status update failed");
        }
        
        // If resubmission is required, save the current submission and mark it
        if ($updated && $requireResubmission && ($status === 'rejected' || $status === 'under_review')) {
            log_message('info', "🔵 [GSU-UPDATE-STATUS] Creating submission history for resubmission");
            $this->createSubmissionHistory($applicationId, $application, $gsuAdminId, $remarks, 'resubmission_required');
        }
        
        // Generate QR code FIRST when approved, so it's available for the email
        // QR code will contain price information for scanning
        if ($updated && $status === 'approved') {
            log_message('info', "[GSU-UPDATE-STATUS] Generating QR code for approved application (partially_approved stage) - payment required");
            $this->generateVehiclePassQR($applicationId);
            
            // Re-fetch application data to include the newly generated QR code
            $application = $this->vehiclePassModel->find($applicationId);
            log_message('info', "[GSU-UPDATE-STATUS] Re-fetched application data with QR code: " . ($application['qr_code'] ?? 'NULL'));
        }
        
        // Send notification and email to student (AFTER QR code generation so email includes QR)
        if ($updated) {
            try {
                $this->sendVehiclePassNotificationsAsync($applicationId, $application['student_id'], $status, $remarks, $requireResubmission, $application, $resubmitDocuments, $isUpdatingResubmission);
            } catch (\Exception $e) {
                log_message('error', '[GSU-UPDATE-STATUS] Notification failed but continuing: ' . $e->getMessage());
                // Don't fail the whole operation if notification fails
            }
        }

        if ($updated) {
            $statusText = ucfirst(str_replace('_', ' ', $status));
            log_message('info', '[GSU-UPDATE-STATUS] Status updated successfully to: ' . $status);
            
            // Check if this is an AJAX request
            if ($this->request->isAJAX()) {
                log_message('info', '✅ [GSU-UPDATE-STATUS] AJAX request detected, returning JSON response');
                
                // ========== COMPREHENSIVE DEBUGGING FOR RESPONSE ==========
                log_message('info', '🔍 [GSU-UPDATE-STATUS-RESPONSE] ========== PREPARING JSON RESPONSE ==========');
                log_message('info', '🔍 [GSU-UPDATE-STATUS-RESPONSE] $result variable value: ' . var_export($result ?? 'NOT SET', true));
                log_message('info', '🔍 [GSU-UPDATE-STATUS-RESPONSE] isset($result): ' . (isset($result) ? 'YES' : 'NO'));
                log_message('info', '🔍 [GSU-UPDATE-STATUS-RESPONSE] $result ? $result : false = ' . (isset($result) ? ($result ? 'true' : 'false') : 'false (not set)'));
                log_message('info', '🔍 [GSU-UPDATE-STATUS-RESPONSE] Final notification_sent value will be: ' . var_export(isset($result) ? $result : false, true));
                
                $responseData = [
                    'success' => true,
                    'message' => "Application status updated to {$statusText} successfully. Student has been notified.",
                    'status' => $status,
                    'application_id' => $applicationId,
                    'notification_sent' => isset($result) ? $result : false  // FIXED: Use actual result from service, not hardcoded true
                ];
                
                log_message('info', '🔍 [GSU-UPDATE-STATUS-RESPONSE] Complete response data: ' . json_encode($responseData));
                log_message('info', '🔍 [GSU-UPDATE-STATUS-RESPONSE] ========== SENDING JSON RESPONSE TO BROWSER ==========');
                
                return $this->response->setJSON($responseData);
            }
            
            // Regular form submission - redirect
            return redirect()->to(dynamic_site_url("gsu/vehicle-pass/view/{$applicationId}"))
                ->with('success', "Application status updated to {$statusText} successfully. Student has been notified.");
        } else {
            log_message('error', '[GSU-UPDATE-STATUS] Failed to update status');
            
            // Check if this is an AJAX request
            if ($this->request->isAJAX()) {
                log_message('info', '❌ [GSU-UPDATE-STATUS] AJAX request detected, returning JSON error response');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update application status.'
                ])->setStatusCode(400);
            }
            
            // Regular form submission - redirect with error
            return redirect()->back()->with('error', 'Failed to update application status.');
        }
    }
    
    /**
     * Assign sticker to approved vehicle pass application
     * UPDATED: Now includes sticker type validation based on email domain
     */
    public function assignSticker()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;
        
        // Check access level - block partial access users from assigning stickers
        $accessLevel = $this->getAccessLevel();
        if ($accessLevel === 'partial') {
            return redirect()->to(base_url('gsu/vehicle-pass/approved'))
                ->with('error', 'Access denied. Partial access users cannot assign stickers.');
        }

        if ($this->request->getMethod() !== 'POST') {
            return redirect()->back()->with('error', 'Invalid request method.');
        }

        $applicationId = $this->request->getPost('application_id');
        $stickerNumber = $this->request->getPost('sticker_number');
        $gsuAdminId = $this->session->get('gsu_admin_id');

        // Validate inputs
        if (!$applicationId || !$stickerNumber) {
            return redirect()->back()->with('error', 'Invalid request data.');
        }

        // Get application
        $application = $this->vehiclePassModel->find($applicationId);
        if (!$application) {
            return redirect()->back()->with('error', 'Application not found.');
        }

        // Check if application is approved
        if ($application['status'] !== 'approved') {
            return redirect()->back()->with('error', 'Can only assign stickers to approved applications.');
        }

        // Check if sticker already assigned
        if (!empty($application['sticker_number'])) {
            return redirect()->back()->with('error', 'Sticker already assigned to this application.');
        }
        
        // ============================================
        // STICKER TYPE VALIDATION (EMAIL DOMAIN CHECK)
        // ============================================
        $db = \Config\Database::connect();
        
        // Check if sticker exists in pre-assigned pool with type
        $preAssignedSticker = $db->table('pre_assigned_stickers')
            ->where('sticker_number', strtoupper($stickerNumber))
            ->get()
            ->getRowArray();
        
        if ($preAssignedSticker && !empty($preAssignedSticker['applicant_type'])) {
            // Get applicant email
            $studentAuth = $db->table('students_auth')
                ->select('email')
                ->where('id', $application['student_id'])
                ->get()
                ->getRowArray();
            
            $applicantEmail = $studentAuth['email'] ?? null;
            $stickerApplicantType = $preAssignedSticker['applicant_type'];
            
            // Validate sticker type matches email domain
            $typeValidation = \App\Controllers\Admin\StickerNumbers::validateStickerTypeForEmail($stickerApplicantType, $applicantEmail);
            
            if (!$typeValidation['valid']) {
                log_message('warning', "[GSU-ASSIGN-STICKER] Type mismatch: Sticker {$stickerNumber} is for {$stickerApplicantType}, but email {$applicantEmail} indicates {$typeValidation['expected_type']}");
                
                return redirect()->back()->with('error', $typeValidation['message'] . " Please select a sticker from the '{$typeValidation['expected_type']}' pool instead.");
            }
            
            log_message('info', "[GSU-ASSIGN-STICKER] ✅ Sticker type '{$stickerApplicantType}' validated for email '{$applicantEmail}'");
        }
        // ============================================

        // Update application with sticker number and 2-year validity
        $updateData = [
            'sticker_number' => $stickerNumber,
            'sticker_assigned_at' => date('Y-m-d H:i:s'),
            'sticker_assigned_by' => $gsuAdminId,
            'sticker_valid_until' => date('Y-m-d', strtotime('+2 years')), // 2-year validity per policy
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $updated = $this->vehiclePassModel->update($applicationId, $updateData);

        if ($updated) {
            // Send sticker assignment notification using comprehensive service
            try {
                $comprehensiveNotificationService = new ComprehensiveNotificationService();
                
                // Create a special notification for sticker assignment
                $additionalData = [
                    'sticker_number' => $stickerNumber,
                    'assigned_at' => date('Y-m-d H:i:s')
                ];
                
                // Use vehicle pass update with special status for sticker
                $result = $comprehensiveNotificationService->notifyStudentVehiclePassUpdate(
                    $applicationId,
                    $application['student_id'],
                    'ready_for_pickup', // Status indicating sticker is ready
                    $additionalData
                );
                
                if ($result) {
                    log_message('info', "[GSU-ASSIGN-STICKER] Comprehensive sticker assignment notification sent for application {$applicationId}");
                }
                
            } catch (\Exception $e) {
                log_message('error', '[GSU-ASSIGN-STICKER] Failed to create comprehensive sticker assignment notification: ' . $e->getMessage());
            }

            log_message('info', "[GSU-ASSIGN-STICKER] Sticker {$stickerNumber} assigned to application {$applicationId}");
            return redirect()->to(dynamic_site_url("gsu/vehicle-pass/view/{$applicationId}"))
                ->with('success', "Sticker #{$stickerNumber} assigned successfully. Student has been notified.");
        } else {
            return redirect()->back()->with('error', 'Failed to assign sticker.');
        }
    }

    /**
     * Download document file
     */
    public function downloadDocument($applicationId, $documentType)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        // Debug: Log the request
        log_message('info', '[GSU-DOWNLOAD-DOC] Request: App ID = ' . $applicationId . ', Doc Type = ' . $documentType);

        $application = $this->vehiclePassModel->find($applicationId);
        if (!$application) {
            log_message('error', '[GSU-DOWNLOAD-DOC] Application not found: ' . $applicationId);
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Application not found');
        }

        // Debug: Log application data
        log_message('info', '[GSU-DOWNLOAD-DOC] Application found: ' . json_encode($application));

        $validTypes = ['or_document', 'cr_document', 'id_document', 'student_id_scan'];
        if (!in_array($documentType, $validTypes)) {
            log_message('error', '[GSU-DOWNLOAD-DOC] Invalid document type: ' . $documentType);
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Invalid document type');
        }

        $filename = $application[$documentType];
        if (!$filename) {
            log_message('error', '[GSU-DOWNLOAD-DOC] Document filename is empty for type: ' . $documentType);
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Document not found');
        }

        // Debug: Log filename
        log_message('info', '[GSU-DOWNLOAD-DOC] Filename: ' . $filename);

        $filePath = WRITEPATH . 'uploads/vehicle_pass_documents/' . $filename;
        log_message('info', '[GSU-DOWNLOAD-DOC] File path: ' . $filePath);
        
        if (!file_exists($filePath)) {
            log_message('error', '[GSU-DOWNLOAD-DOC] File not found at path: ' . $filePath);
            // List files in directory for debugging
            $files = scandir(WRITEPATH . 'uploads/vehicle_pass_documents/');
            log_message('info', '[GSU-DOWNLOAD-DOC] Files in directory: ' . json_encode($files));
            throw new \CodeIgniter\Exceptions\PageNotFoundException('File not found');
        }

        log_message('info', '[GSU-DOWNLOAD-DOC] File exists, preparing download');

        // Set headers for file download
        $this->response->setHeader('Content-Type', 'application/octet-stream');
        $this->response->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"');
        $this->response->setHeader('Content-Length', filesize($filePath));

        return $this->response->setBody(file_get_contents($filePath));
    }

    /**
     * View document in browser
     */
    public function viewDocument($applicationId, $documentType)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        // Debug: Log the request
        log_message('info', '[GSU-VIEW-DOC] Request: App ID = ' . $applicationId . ', Doc Type = ' . $documentType);

        $application = $this->vehiclePassModel->find($applicationId);
        if (!$application) {
            log_message('error', '[GSU-VIEW-DOC] Application not found: ' . $applicationId);
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Application not found');
        }

        // Debug: Log application data
        log_message('info', '[GSU-VIEW-DOC] Application found: ' . json_encode($application));

        $validTypes = ['or_document', 'cr_document', 'id_document', 'student_id_scan'];
        if (!in_array($documentType, $validTypes)) {
            log_message('error', '[GSU-VIEW-DOC] Invalid document type: ' . $documentType);
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Invalid document type');
        }

        $filename = $application[$documentType];
        if (!$filename) {
            log_message('error', '[GSU-VIEW-DOC] Document filename is empty for type: ' . $documentType);
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Document not found');
        }

        // Debug: Log filename
        log_message('info', '[GSU-VIEW-DOC] Filename: ' . $filename);

        $filePath = WRITEPATH . 'uploads/vehicle_pass_documents/' . $filename;
        log_message('info', '[GSU-VIEW-DOC] File path: ' . $filePath);
        
        if (!file_exists($filePath)) {
            log_message('error', '[GSU-VIEW-DOC] File not found at path: ' . $filePath);
            // List files in directory for debugging
            $files = scandir(WRITEPATH . 'uploads/vehicle_pass_documents/');
            log_message('info', '[GSU-VIEW-DOC] Files in directory: ' . json_encode($files));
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
        log_message('info', '[GSU-VIEW-DOC] MIME type: ' . $mimeType);

        // Set headers for inline viewing
        $this->response->setHeader('Content-Type', $mimeType);
        $this->response->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"');
        $this->response->setHeader('Content-Length', filesize($filePath));

        return $this->response->setBody(file_get_contents($filePath));
    }

    /**
     * Export vehicle pass applications to PDF - OPTIMIZED WITH PDFS SERVICE
     */
    public function export()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;
        
        // Check access level - block partial access users from exporting
        $accessLevel = $this->getAccessLevel();
        if ($accessLevel === 'partial') {
            return redirect()->to(base_url('gsu/vehicle-pass/approved'))
                ->with('error', 'Access denied. Partial access users cannot export data.');
        }

        // Set maximum resources for PDF generation
        ini_set('memory_limit', '2048M');
        ini_set('max_execution_time', 600);
        set_time_limit(600);

        try {
            log_message('info', '[GSU-EXPORT-PDF] Starting PDF export using PDFService');
            
            // Get applications data
            $allApplications = $this->vehiclePassModel->getApplicationsWithStudentDetails();
            
            // Limit to reasonable number for PDF generation
            $maxRecords = 100;
            $applications = array_slice($allApplications, 0, $maxRecords);
            
            if (count($allApplications) > $maxRecords) {
                log_message('info', '[GSU-EXPORT-PDF] Limited export to ' . $maxRecords . ' of ' . count($allApplications) . ' total records');
            }
            
            log_message('info', '[GSU-EXPORT-PDF] Exporting ' . count($applications) . ' applications');
            
            // Get statistics
            $statistics = $this->vehiclePassModel->getStatistics();
            
            // Format data for PDFService
            $formattedApplications = [];
            foreach ($applications as $app) {
                $formattedApplications[] = [
                    'Application Number' => $app['application_number'] ?? 'N/A',
                    'Student Name' => $app['name'] ?? $app['student_name'] ?? 'N/A',
                    'Email' => $app['email'] ?? $app['student_email'] ?? 'N/A',
                    'Student ID' => $app['student_id_number'] ?? 'N/A',
                    'Department' => $app['department'] ?? 'N/A',
                    'Phone' => $app['phone'] ?? 'N/A',
                    'Applicant Type' => ucfirst($app['applicant_type'] ?? 'student'),
                    'Vehicle Manufacturer' => $app['vehicle_make'] ?? 'N/A',
                    'Vehicle Model' => $app['vehicle_model'] ?? 'N/A',
                    'Vehicle Year' => $app['vehicle_year'] ?? 'N/A',
                    'Vehicle Color' => $app['vehicle_color'] ?? 'N/A',
                    'Plate Number' => $app['plate_number'] ?? 'N/A',
                    'Sticker Number' => $app['sticker_number'] ?? 'N/A',
                    'Status' => ucfirst(str_replace('_', ' ', $app['status'] ?? 'pending')),
                    'Applied Date' => $app['created_at'] ? date('M j, Y', strtotime($app['created_at'])) : 'N/A',
                    'Reviewed Date' => $app['reviewed_at'] ? date('M j, Y', strtotime($app['reviewed_at'])) : 'N/A',
                    'Approved Date' => $app['approved_at'] ? date('M j, Y', strtotime($app['approved_at'])) : 'N/A',
                    'QR Code Expiry' => $app['qr_expires_at'] ? date('M j, Y', strtotime($app['qr_expires_at'])) : 'Permanent',
                    'Remarks' => $app['remarks'] ?? 'N/A'
                ];
            }
            
            // Use PDFService to generate the report
            $pdfService = new \App\Services\PDFService();
            return $pdfService->generateVehiclePassReport($formattedApplications, $statistics);
            
        } catch (\Exception $e) {
            log_message('error', '[GSU-EXPORT-PDF] PDF export failed: ' . $e->getMessage());
            
            // Fallback to CSV if PDF fails
            return $this->generateCSVFallback($applications ?? [], $statistics ?? null, 'PDF generation failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Generate comprehensive HTML for PDF with professional layout
     */
    private function generateComprehensiveHTML($applications, $statistics)
    {
        $generatedDate = date('F j, Y \\a\\t g:i A');
        $totalApplications = count($applications);
        $approvalRate = $statistics['total_applications'] > 0 
            ? round(($statistics['approved'] / $statistics['total_applications']) * 100, 1) 
            : 0;
        
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Vehicle Pass Applications Report</title>
    <style>
        @page { 
            margin: 15mm;
            size: A4 landscape;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body { 
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 9px;
            line-height: 1.3;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            padding: 15px;
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: white;
            border-radius: 5px;
        }
        .header h1 {
            font-size: 20px;
            margin-bottom: 5px;
        }
        .header h2 {
            font-size: 14px;
            margin-bottom: 5px;
            font-weight: normal;
        }
        .header p {
            font-size: 10px;
            opacity: 0.9;
        }
        .stats-summary {
            display: table;
            width: 100%;
            margin-bottom: 15px;
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 5px;
        }
        .stats-row {
            display: table-row;
        }
        .stats-cell {
            display: table-cell;
            padding: 8px 12px;
            text-align: center;
            border-right: 1px solid #dee2e6;
            font-weight: bold;
        }
        .stats-cell:last-child {
            border-right: none;
        }
        .stats-label {
            font-size: 8px;
            color: #666;
            font-weight: normal;
        }
        .stats-value {
            font-size: 12px;
            color: #2563eb;
            display: block;
            margin-top: 2px;
        }
        .section-title {
            font-size: 12px;
            font-weight: bold;
            color: #1f2937;
            margin: 15px 0 8px 0;
            padding-bottom: 3px;
            border-bottom: 2px solid #2563eb;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 8px;
        }
        .data-table th {
            background: #f1f5f9;
            color: #374151;
            padding: 6px 4px;
            text-align: left;
            border: 1px solid #d1d5db;
            font-weight: bold;
            font-size: 7px;
        }
        .data-table td {
            padding: 4px 3px;
            border: 1px solid #d1d5db;
            vertical-align: top;
            font-size: 7px;
        }
        .data-table tbody tr:nth-child(even) {
            background: #f9fafb;
        }
        .data-table tbody tr:hover {
            background: #e5e7eb;
        }
        .status-approved { 
            color: #059669; 
            background: #d1fae5; 
            padding: 1px 4px; 
            border-radius: 2px; 
            font-size: 6px;
        }
        .status-rejected { 
            color: #dc2626; 
            background: #fee2e2; 
            padding: 1px 4px; 
            border-radius: 2px; 
            font-size: 6px;
        }
        .status-pending { 
            color: #d97706; 
            background: #fef3c7; 
            padding: 1px 4px; 
            border-radius: 2px; 
            font-size: 6px;
        }
        .status-under-review { 
            color: #0369a1; 
            background: #dbeafe; 
            padding: 1px 4px; 
            border-radius: 2px; 
            font-size: 6px;
        }
        .nowrap {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 60px;
        }
        .footer {
            margin-top: 20px;
            text-align: center;
            color: #6b7280;
            font-size: 8px;
            border-top: 1px solid #d1d5db;
            padding-top: 10px;
        }
        .page-break {
            page-break-before: always;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Vehicle Pass Applications Report</h1>
        <h2>Camarines Sur Polytechnic Colleges - GSU Office</h2>
        <p>Generated: ' . $generatedDate . '</p>
    </div>

    <div class="stats-summary">
        <div class="stats-row">
            <div class="stats-cell">
                <div class="stats-label">Total Applications</div>
                <div class="stats-value">' . $statistics['total_applications'] . '</div>
            </div>
            <div class="stats-cell">
                <div class="stats-label">Approved</div>
                <div class="stats-value" style="color: #059669;">' . $statistics['approved'] . '</div>
            </div>
            <div class="stats-cell">
                <div class="stats-label">Rejected</div>
                <div class="stats-value" style="color: #dc2626;">' . $statistics['rejected'] . '</div>
            </div>
            <div class="stats-cell">
                <div class="stats-label">Pending</div>
                <div class="stats-value" style="color: #d97706;">' . $statistics['pending'] . '</div>
            </div>
            <div class="stats-cell">
                <div class="stats-label">Under Review</div>
                <div class="stats-value" style="color: #0369a1;">' . $statistics['under_review'] . '</div>
            </div>
            <div class="stats-cell">
                <div class="stats-label">Approval Rate</div>
                <div class="stats-value">' . $approvalRate . '%</div>
            </div>
        </div>
    </div>

    <div class="section-title">Vehicle Pass Applications (' . $totalApplications . ' records)</div>';
        
        if (empty($applications)) {
            $html .= '<p style="text-align: center; color: #6b7280; font-style: italic; padding: 30px;">No vehicle pass applications found.</p>';
        } else {
            $html .= '<table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 8%;">App Number</th>
                        <th style="width: 12%;">Student Name</th>
                        <th style="width: 8%;">Student ID</th>
                        <th style="width: 12%;">Email</th>
                        <th style="width: 8%;">Type</th>
                        <th style="width: 10%;">Vehicle</th>
                        <th style="width: 8%;">Plate No.</th>
                        <th style="width: 8%;">Status</th>
                        <th style="width: 8%;">Applied</th>
                        <th style="width: 8%;">Approved</th>
                        <th style="width: 6%;">Sticker</th>
                        <th style="width: 8%;">Valid Until</th>
                    </tr>
                </thead>
                <tbody>';
            
            foreach ($applications as $app) {
                $status = strtolower($app['status'] ?? 'pending');
                $statusClass = 'status-' . str_replace('_', '-', $status);
                $statusText = ucfirst(str_replace('_', ' ', $app['status'] ?? 'pending'));
                
                $vehicleInfo = trim(($app['vehicle_make'] ?? '') . ' ' . ($app['vehicle_model'] ?? ''));
                if (empty($vehicleInfo)) $vehicleInfo = 'N/A';
                
                $html .= '<tr>
                    <td class="nowrap">' . htmlspecialchars($app['application_number'] ?? 'N/A') . '</td>
                    <td class="nowrap">' . htmlspecialchars($app['name'] ?? 'N/A') . '</td>
                    <td class="nowrap">' . htmlspecialchars($app['student_id_number'] ?? 'N/A') . '</td>
                    <td class="nowrap">' . htmlspecialchars($app['email'] ?? 'N/A') . '</td>
                    <td>' . htmlspecialchars(ucfirst($app['applicant_type'] ?? 'student')) . '</td>
                    <td class="nowrap">' . htmlspecialchars($vehicleInfo) . '</td>
                    <td>' . htmlspecialchars($app['plate_number'] ?? 'N/A') . '</td>
                    <td><span class="' . $statusClass . '">' . htmlspecialchars($statusText) . '</span></td>
                    <td>' . htmlspecialchars($app['created_at'] ? date('M j, Y', strtotime($app['created_at'])) : 'N/A') . '</td>
                    <td>' . htmlspecialchars($app['approved_at'] ? date('M j, Y', strtotime($app['approved_at'])) : 'N/A') . '</td>
                    <td>' . htmlspecialchars($app['sticker_number'] ?? 'N/A') . '</td>
                    <td>' . htmlspecialchars($app['qr_expires_at'] ? date('M j, Y', strtotime($app['qr_expires_at'])) : 'Permanent') . '</td>
                </tr>';
            }
            
            $html .= '</tbody>
            </table>';
        }
        
        $html .= '
    <div class="footer">
        <p><strong>Vehicle Pass Applications Report</strong> | Generated on ' . $generatedDate . '</p>
        <p>Camarines Sur Polytechnic Colleges - GSU Office | PRODAXSYS v1.0</p>
        <p>Total Records: ' . $totalApplications . ' | Approval Rate: ' . $approvalRate . '%</p>
    </div>
</body>
</html>';
        
        return $html;
    }
    
    /**
     * Generate CSV fallback with comprehensive error information
     */
    private function generateCSVFallback($applications = [], $statistics = null, $errorMessage = null)
    {
        log_message('info', '[GSU-CSV-FALLBACK] Generating CSV fallback' . ($errorMessage ? ' due to: ' . $errorMessage : ''));
        
        // Get data if not provided
        if (empty($applications)) {
            try {
                $applications = $this->vehiclePassModel->getApplicationsWithStudentDetails();
                $applications = array_slice($applications, 0, 1000); // Limit for safety
            } catch (\Exception $e) {
                log_message('error', '[GSU-CSV-FALLBACK] Failed to get applications: ' . $e->getMessage());
                $applications = [];
            }
        }
        
        if ($statistics === null) {
            try {
                $statistics = $this->vehiclePassModel->getStatistics();
            } catch (\Exception $e) {
                log_message('error', '[GSU-CSV-FALLBACK] Failed to get statistics: ' . $e->getMessage());
                $statistics = [
                    'total_applications' => count($applications),
                    'approved' => 0,
                    'rejected' => 0,
                    'pending' => 0,
                    'under_review' => 0
                ];
            }
        }
        
        $filename = 'Vehicle_Pass_Applications_' . date('Y-m-d_H-i-s') . '.csv';
        
        // Set CSV response headers
        $this->response->setHeader('Content-Type', 'text/csv; charset=utf-8');
        $this->response->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"');
        $this->response->setHeader('Cache-Control', 'no-cache, must-revalidate');
        
        // Generate CSV content
        $csvContent = "\xEF\xBB\xBF"; // UTF-8 BOM for Excel compatibility
        
        // Add header information
        $csvContent .= '"Vehicle Pass Applications Report"' . "\n";
        $csvContent .= '"Camarines Sur Polytechnic Colleges - GSU Office"' . "\n";
        $csvContent .= '"Generated: ' . date('Y-m-d H:i:s') . '"' . "\n";
        
        if ($errorMessage) {
            $csvContent .= '"Note: PDF generation failed - ' . str_replace('"', '""', $errorMessage) . '"' . "\n";
        }
        
        $csvContent .= "\n";
        
        // Add statistics
        $csvContent .= '"Statistics Summary"' . "\n";
        $csvContent .= '"Total Applications","' . $statistics['total_applications'] . '"' . "\n";
        $csvContent .= '"Approved","' . $statistics['approved'] . '"' . "\n";
        $csvContent .= '"Rejected","' . $statistics['rejected'] . '"' . "\n";
        $csvContent .= '"Pending","' . $statistics['pending'] . '"' . "\n";
        $csvContent .= '"Under Review","' . $statistics['under_review'] . '"' . "\n";
        $csvContent .= "\n";
        
        // Add column headers
        $csvContent .= '"Application Number","Student Name","Student ID","Email","Department","Applicant Type","Vehicle Manufacturer","Vehicle Model","Vehicle Year","Vehicle Color","Plate Number","Sticker Number","Status","Applied Date","Reviewed Date","Approved Date","QR Code Expiry","Remarks"' . "\n";
        
        // Add data rows
        foreach ($applications as $app) {
            $row = [
                $app['application_number'] ?? 'N/A',
                $app['name'] ?? 'N/A',
                $app['student_id_number'] ?? 'N/A',
                $app['email'] ?? 'N/A',
                $app['department'] ?? 'N/A',
                ucfirst($app['applicant_type'] ?? 'student'),
                $app['vehicle_make'] ?? 'N/A',
                $app['vehicle_model'] ?? 'N/A',
                $app['vehicle_year'] ?? 'N/A',
                $app['vehicle_color'] ?? 'N/A',
                $app['plate_number'] ?? 'N/A',
                $app['sticker_number'] ?? 'N/A',
                ucfirst(str_replace('_', ' ', $app['status'] ?? 'pending')),
                $app['created_at'] ? date('Y-m-d H:i:s', strtotime($app['created_at'])) : 'N/A',
                $app['reviewed_at'] ? date('Y-m-d H:i:s', strtotime($app['reviewed_at'])) : 'N/A',
                $app['approved_at'] ? date('Y-m-d H:i:s', strtotime($app['approved_at'])) : 'N/A',
                $app['qr_expires_at'] ? date('Y-m-d', strtotime($app['qr_expires_at'])) : 'Permanent',
                !empty($app['remarks']) ? substr($app['remarks'], 0, 100) : 'N/A'
            ];
            
            // Escape and format CSV row
            $csvRow = [];
            foreach ($row as $field) {
                $csvRow[] = '"' . str_replace('"', '""', $field) . '"';
            }
            $csvContent .= implode(',', $csvRow) . "\n";
        }
        
        return $this->response->setBody($csvContent);
    }



    /**
     * Send vehicle pass notifications and email synchronously
     * Note: fastcgi_finish_request() removed for shared hosting compatibility (unaux.com)
     * 
     * @param int $applicationId Application ID
     * @param int $studentId Student ID
     * @param string $status New status (approved, rejected, under_review)
     * @param string|null $remarks Admin remarks/reason
     * @param bool $requireResubmission Whether resubmission is required
     * @param array $application Application data including valid dates
     * @param array $resubmitDocuments Array of document types to resubmit
     * @param bool $isUpdatingResubmission Whether this is updating an existing resubmission request
     * @return void
     */
    private function sendVehiclePassNotificationsAsync(int $applicationId, int $studentId, string $status, ?string $remarks, bool $requireResubmission, array $application, array $resubmitDocuments = [], bool $isUpdatingResubmission = false): void
    {
        // NOTE: fastcgi_finish_request() removed - shared hosting (unaux.com HTTPS) doesn't support
        // background processing after HTTP connection closes. Emails now sent synchronously.
        
        log_message('info', "[VEHICLE-PASS-NOTIFY] Starting notification/email for application {$applicationId}, status {$status}");
        log_message('info', "[VEHICLE-PASS-NOTIFY] Is updating existing resubmission request: " . ($isUpdatingResubmission ? 'YES' : 'NO'));
        
        // Send in-app notification to student
        try {
            log_message('info', "[VEHICLE-PASS-NOTIFY] Creating in-app notification for student {$studentId}");
            
            $comprehensiveNotificationService = new ComprehensiveNotificationService();
            $additionalData = [
                'remarks' => $remarks, 
                'reason' => $remarks, 
                'requires_resubmission' => $requireResubmission,
                'is_updated_request' => $isUpdatingResubmission
            ];
            
            // Note: valid_from and valid_until fields no longer exist in vehicle_passes table
            // Vehicle passes are now permanently valid once approved
            if ($status === 'approved') {
                $additionalData['valid_permanently'] = true;
            }
            
            $result = $comprehensiveNotificationService->notifyStudentVehiclePassUpdate($applicationId, $studentId, $status, $additionalData);
            
            if ($result) {
                log_message('info', "[VEHICLE-PASS-NOTIFY] ✅ In-app notification created successfully");
            } else {
                log_message('warning', "[VEHICLE-PASS-NOTIFY] ⚠️ In-app notification creation returned false (student may not receive notification)");
            }
        } catch (\Exception $e) {
            log_message('error', "[VEHICLE-PASS-NOTIFY] ❌ Exception creating in-app notification (non-critical): " . $e->getMessage());
            log_message('error', "[VEHICLE-PASS-NOTIFY] Stack trace: " . $e->getTraceAsString());
            // Continue execution - notification failure should not break the update
        }
        
        // Send email notification to student
        try {
            log_message('info', "[VEHICLE-PASS-NOTIFY] Fetching student details for email");
            
            $db = \Config\Database::connect();
            $student = $db->table('student_profiles sp')
                ->select('sp.name, sa.email')
                ->join('students_auth sa', 'sa.id = sp.student_id')
                ->where('sp.student_id', $studentId)
                ->get()
                ->getRowArray();
            
            if (!$student) {
                log_message('error', "[VEHICLE-PASS-NOTIFY] Student not found for ID {$studentId}");
                return;
            }
            
            log_message('info', "[VEHICLE-PASS-NOTIFY] Sending email to {$student['email']}");
            
            $vehiclePassEmailService = new VehiclePassEmailService();
            $emailSent = false;
            
            // Send specific email based on status and resubmission requirement
            if ($requireResubmission && ($status === 'rejected' || $status === 'under_review')) {
                // Resubmission required - send UPDATED or INITIAL resubmission email
                if ($isUpdatingResubmission) {
                    log_message('info', "[VEHICLE-PASS-NOTIFY] Sending UPDATED resubmission email for status {$status}");
                } else {
                    log_message('info', "[VEHICLE-PASS-NOTIFY] Sending INITIAL resubmission email for status {$status}");
                }
                
                // Add resubmit_documents and update flag to application data for email template
                if (!empty($resubmitDocuments)) {
                    $application['reupload_required_documents'] = json_encode($resubmitDocuments);
                    log_message('info', '[VEHICLE-PASS-NOTIFY] Resubmit documents added to email data: ' . $application['reupload_required_documents']);
                }
                $application['is_updated_request'] = $isUpdatingResubmission; // Pass flag to email template
                
                $emailSent = $vehiclePassEmailService->sendVehiclePassResubmissionEmail($student['email'], $student['name'], $application);
            } else {
                // Regular status update email
                switch ($status) {
                    case 'approved':
                        log_message('info', "[VEHICLE-PASS-NOTIFY] Sending APPROVED email");
                        $emailSent = $vehiclePassEmailService->sendVehiclePassApprovedEmail($student['email'], $student['name'], $application);
                        break;
                    case 'rejected':
                        log_message('info', "[VEHICLE-PASS-NOTIFY] Sending REJECTED email");
                        $emailSent = $vehiclePassEmailService->sendVehiclePassRejectedEmail($student['email'], $student['name'], $application);
                        break;
                    case 'under_review':
                        log_message('info', "[VEHICLE-PASS-NOTIFY] Sending UNDER REVIEW email");
                        $emailSent = $vehiclePassEmailService->sendVehiclePassUnderReviewEmail($student['email'], $student['name'], $application);
                        break;
                    default:
                        log_message('warning', "[VEHICLE-PASS-NOTIFY] Unknown status '{$status}' - no email template available");
                        break;
                }
            }
            
            if ($emailSent) {
                log_message('info', "[VEHICLE-PASS-NOTIFY] ✅ Email sent successfully to {$student['email']}");
            } else {
                log_message('error', "[VEHICLE-PASS-NOTIFY] ❌ Email sending failed for {$student['email']}");
            }
        } catch (\Exception $e) {
            log_message('error', "[VEHICLE-PASS-NOTIFY] ❌ Exception sending email: " . $e->getMessage());
            log_message('error', "[VEHICLE-PASS-NOTIFY] Stack trace: " . $e->getTraceAsString());
        }
        
        log_message('info', "[VEHICLE-PASS-NOTIFY] Processing complete for application {$applicationId}");
    }

    /**
     * Generate QR code for approved vehicle pass
     * QR code contains only the application number (e.g., "VP20250006") for simplicity
     */
    private function generateVehiclePassQR(int $applicationId): array
    {
        try {
            // Get the updated application data
            $application = $this->vehiclePassModel->find($applicationId);
            if (!$application) {
                throw new \Exception('Application not found');
            }

            // Use QRCodeService to generate QR code with simple application number string
            $qrService = new \App\Services\QRCodeService();
            $result = $qrService->generateQRCode($application['application_number']); // Simple string QR

            if ($result['success']) {
                // Calculate QR expiration (7 days from now for payment)
                $qrExpiresAt = date('Y-m-d H:i:s', strtotime('+7 days'));
                
                // Update the vehicle pass record with QR information - same format as orders
                // Note: generateQRCode() returns 'filename' while generateOrderQR() returns 'file_name'
                $fileName = $result['filename'] ?? $result['file_name'] ?? basename($result['file_path']);
                $this->vehiclePassModel->update($applicationId, [
                    'qr_code' => 'uploads/qr_codes/' . $fileName, // Store full path like orders
                    'qr_generated_at' => date('Y-m-d H:i:s'),
                    'qr_expires_at' => $qrExpiresAt
                ]);

                log_message('info', '[GSU-QR-GEN] QR code generated for vehicle pass: ' . $applicationId);
                return $result;
            } else {
                log_message('error', '[GSU-QR-GEN] Failed to generate QR: ' . ($result['error'] ?? 'Unknown error'));
                return $result;
            }

        } catch (\Exception $e) {
            log_message('error', '[GSU-QR-GEN] Exception generating QR for application ' . $applicationId . ': ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Create submission history record
     */
    private function createSubmissionHistory($applicationId, $application, $reviewedBy, $remarks, $submissionStatus)
    {
        try {
            $db = \Config\Database::connect();
            
            // Get current submission number
            $currentSubmissionNumber = $db->table('vehicle_pass_submissions')
                ->where('vehicle_pass_id', $applicationId)
                ->selectMax('submission_number')
                ->get()
                ->getRow()->submission_number ?? 0;
            
            $newSubmissionNumber = $currentSubmissionNumber + 1;
            
            // Create submission history record
            $submissionData = [
                'vehicle_pass_id' => $applicationId,
                'submission_number' => $newSubmissionNumber,
                'or_document' => $application['or_document'],
                'cr_document' => $application['cr_document'],
                'id_document' => $application['id_document'],
                'student_id_scan' => $application['student_id_scan'],
                'status' => $submissionStatus,
                'remarks' => $remarks,
                'reviewed_by' => $reviewedBy,
                'reviewed_at' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $db->table('vehicle_pass_submissions')->insert($submissionData);
            
            log_message('info', "[GSU-SUBMISSION-HISTORY] Created submission #{$newSubmissionNumber} for application {$applicationId}");
            
            return true;
            
        } catch (\Exception $e) {
            log_message('error', '[GSU-SUBMISSION-HISTORY] Error creating submission history: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get submission history for an application
     */
    private function getSubmissionHistory($applicationId)
    {
        try {
            $db = \Config\Database::connect();
            
            // Check if the vehicle_pass_submissions table exists
            $tableExists = $db->query("SHOW TABLES LIKE 'vehicle_pass_submissions'")->getNumRows() > 0;
            
            if (!$tableExists) {
                log_message('info', '[GSU-SUBMISSION-HISTORY] vehicle_pass_submissions table does not exist yet');
                return [];
            }
            
            $result = $db->table('vehicle_pass_submissions vps')
                ->select('vps.*, a.name as reviewed_by_name')
                ->join('admins a', 'vps.reviewed_by = a.id', 'left')
                ->where('vps.vehicle_pass_id', $applicationId)
                ->orderBy('vps.submission_number', 'ASC')
                ->get();
            
            if ($result === false) {
                log_message('error', '[GSU-SUBMISSION-HISTORY] Query failed for application ' . $applicationId);
                return [];
            }
            
            return $result->getResultArray();
            
        } catch (\Exception $e) {
            log_message('error', '[GSU-SUBMISSION-HISTORY] Error getting submission history: ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Test statistics calculation (for debugging) - Remove in production
     */
    public function testStatistics()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        // Get statistics using the optimized method
        $statistics = $this->vehiclePassModel->getStatistics();
        
        // Get raw database counts for comparison
        $db = \Config\Database::connect();
        $rawCounts = [];
        
        // Total count
        $totalResult = $db->query("SELECT COUNT(*) as count FROM vehicle_passes")->getRow();
        $rawCounts['total'] = (int)$totalResult->count;
        
        // Status counts
        $statusResults = $db->query("SELECT status, COUNT(*) as count FROM vehicle_passes GROUP BY status")->getResultArray();
        foreach ($statusResults as $row) {
            $rawCounts['status_' . $row['status']] = (int)$row['count'];
        }
        
        // Type counts
        $typeResults = $db->query("SELECT applicant_type, COUNT(*) as count FROM vehicle_passes GROUP BY applicant_type")->getResultArray();
        foreach ($typeResults as $row) {
            $rawCounts['type_' . $row['applicant_type']] = (int)$row['count'];
        }
        
        // Return as JSON for easy viewing
        $response = [
            'timestamp' => date('Y-m-d H:i:s'),
            'optimized_statistics' => $statistics,
            'raw_database_counts' => $rawCounts,
            'matches' => [
                'total' => $statistics['total_applications'] === $rawCounts['total'],
                'approved' => $statistics['approved'] === ($rawCounts['status_approved'] ?? 0),
                'rejected' => $statistics['rejected'] === ($rawCounts['status_rejected'] ?? 0)
            ]
        ];
        
        log_message('info', '[GSU-STATISTICS-TEST] Test results: ' . json_encode($response));
        
        return $this->response->setJSON($response);
    }
    
    /**
     * Emergency notification creation method
     * Creates notification directly in database when service fails
     */
    private function createEmergencyNotification($applicationId, $studentId, $status, $remarks, $application)
    {
        try {
            log_message('info', "[GSU-EMERGENCY] Creating emergency notification for app {$applicationId}, student {$studentId}, status {$status}");
            
            $db = \Config\Database::connect();
            $applicationNumber = $application['application_number'] ?? '#' . $application['id'];
            $vehicleInfo = trim(($application['vehicle_make'] ?? '') . ' ' . ($application['vehicle_model'] ?? ''));
            $plateNumber = $application['plate_number'] ?? 'N/A';
            
            // Get status-specific notification content
            switch ($status) {
                case 'approved':
                    $title = '🎉 Vehicle Pass Approved';
                    $message = "Congratulations! Your vehicle pass application {$applicationNumber} has been approved!";
                    if ($vehicleInfo && $plateNumber !== 'N/A') {
                        $message .= " You can now bring your {$vehicleInfo} ({$plateNumber}) to campus.";
                    }
                    $actionText = 'View Vehicle Pass';
                    $priority = 'high';
                    break;
                    
                case 'rejected':
                    $title = '⚠️ Vehicle Pass Needs Attention';
                    $reason = $remarks ?: 'Requirements not met';
                    $message = "Your vehicle pass application {$applicationNumber} requires attention. Reason: {$reason}. Please review and resubmit if needed.";
                    $actionText = 'View Details';
                    $priority = 'high';
                    break;
                    
                case 'under_review':
                    $title = '👀 Vehicle Pass Under Review';
                    $message = "Your vehicle pass application {$applicationNumber} is now under review by the GSU office. We'll notify you once it's processed.";
                    $actionText = 'Check Status';
                    $priority = 'normal';
                    break;
                    
                default:
                    $title = '🚗 Vehicle Pass Update';
                    $message = "Your vehicle pass application {$applicationNumber} status has been updated to: " . ucfirst(str_replace('_', ' ', $status));
                    $actionText = 'View Details';
                    $priority = 'normal';
                    break;
            }
            
            $insertData = [
                'user_id' => $studentId,
                'type' => 'vehicle_pass_update',
                'title' => $title,
                'message' => $message,
                'data' => json_encode([
                    'application_id' => $applicationId,
                    'application_number' => $applicationNumber,
                    'status' => $status,
                    'vehicle_info' => $vehicleInfo,
                    'plate_number' => $plateNumber,
                    'priority' => $priority,
                    'remarks' => $remarks,
                    'emergency_created' => true,
                    'notification_source' => 'gsu_to_student',
                    'status_changed_at' => date('Y-m-d H:i:s')
                ]),
                'action_url' => '/student/vehicle-pass/view/' . $applicationId,
                'action_text' => $actionText,
                'is_read' => 0,
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $result = $db->table('notifications')->insert($insertData);
            
            if ($result) {
                log_message('info', "[GSU-EMERGENCY] ✅ Emergency notification created successfully (ID: {$result})");
                return true;
            } else {
                log_message('error', "[GSU-EMERGENCY] ❌ Emergency notification insertion failed");
                $dbError = $db->error();
                log_message('error', "[GSU-EMERGENCY] Database error: " . json_encode($dbError));
                return false;
            }
            
        } catch (\Exception $e) {
            log_message('error', '[GSU-EMERGENCY] Exception: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Test PDF generation with minimal data (for debugging)
     */
    public function testPDF()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        // Set memory and time limits
        ini_set('memory_limit', '256M');
        ini_set('max_execution_time', 60);

        try {
            log_message('info', '[GSU-TEST-PDF] Starting PDF test...');
            
            // Test PDFService instantiation
            $pdfService = new \App\Services\PDFService();
            log_message('info', '[GSU-TEST-PDF] PDFService created successfully');
            
            // Create minimal test data
            $testData = [
                [
                    'Application Number' => 'VP20250001',
                    'Student Name' => 'Test Student',
                    'Email' => 'test@cspc.edu.ph',
                    'Student ID' => '2025-0001',
                    'Department' => 'IT Department',
                    'Phone' => '09123456789',
                    'Applicant Type' => 'Student',
                    'Vehicle Manufacturer' => 'Toyota',
                    'Vehicle Model' => 'Vios',
                    'Vehicle Year' => '2020',
                    'Vehicle Color' => 'White',
                    'Plate Number' => 'ABC123',
                    'Sticker Number' => 'ST001',
                    'Status' => 'Approved',
                    'Applied Date' => 'Jan 15, 2025',
                    'Reviewed Date' => 'Jan 16, 2025',
                    'Approved Date' => 'Jan 16, 2025',
                    'Valid From' => 'Jan 16, 2025',
                    'Valid Until' => 'Jan 16, 2026',
                    'Remarks' => 'Test application'
                ]
            ];
            
            // Test statistics
            $testStats = [
                'total_applications' => 1,
                'pending' => 0,
                'under_review' => 0,
                'approved' => 1,
                'rejected' => 0,
                'expired' => 0
            ];
            
            log_message('info', '[GSU-TEST-PDF] Test data prepared, generating PDF...');
            
            // Generate PDF
            return $pdfService->generateVehiclePassReport($testData, $testStats);
            
        } catch (\Exception $e) {
            log_message('error', '[GSU-TEST-PDF] PDF test failed: ' . $e->getMessage());
            log_message('error', '[GSU-TEST-PDF] Stack trace: ' . $e->getTraceAsString());
            
            return $this->response->setJSON([
                'success' => false,
                'error' => 'PDF test failed: ' . $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ])->setStatusCode(500);
        }
    }
    
    /**
     * API endpoint to check for real-time access level changes
     * FIXED: Do NOT call setUserSession() to avoid clearing legacy keys and causing redirect loops
     */
    public function checkAccessLevel()
    {
        // Use SessionManager for authentication check
        $sessionManager = new \App\Services\SessionManager();
        
        // Check authentication
        if (!$sessionManager->isUserLoggedIn('gsu_admin')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized access'
            ])->setStatusCode(401);
        }
        
        try {
            // Get current session data
            $gsuAdminData = $sessionManager->getUserSession('gsu_admin');
            $currentSessionAccessLevel = $gsuAdminData['access_level'] ?? 'full';
            $adminId = $gsuAdminData['id'] ?? 0;
            
            if (!$adminId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Admin ID not found in session'
                ])->setStatusCode(400);
            }
            
            // Get current access level from database
            $admin = $this->adminModel->find($adminId);
            if (!$admin) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Admin not found in database'
                ])->setStatusCode(404);
            }
            
            $currentDbAccessLevel = $admin['access_level'] ?? 'full';
            
            // Check if access level has changed
            $accessLevelChanged = ($currentSessionAccessLevel !== $currentDbAccessLevel);
            
            // FIXED: Do NOT call setUserSession() here - it clears legacy keys causing redirect loops
            // Just use simple session set for the access level (does not trigger legacy key reset)
            if ($accessLevelChanged) {
                log_message('info', 'GSU Admin access level changed for user ID ' . $adminId . ' from ' . $currentSessionAccessLevel . ' to ' . $currentDbAccessLevel);
            }
            session()->set('gsu_access_level', $currentDbAccessLevel);
            
            return $this->response->setJSON([
                'success' => true,
                'access_level' => $currentDbAccessLevel,
                'previous_access_level' => $currentSessionAccessLevel,
                'access_level_changed' => $accessLevelChanged,
                'redirect_needed' => $accessLevelChanged,
                'redirect_url' => $currentDbAccessLevel === 'full' ? base_url('gsu/vehicle-pass') : base_url('gsu/vehicle-pass/approved'),
                'timestamp' => time()
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Error checking access level: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error checking access level'
            ])->setStatusCode(500);
        }
    }

    /**
     * Request edit consent from applicant
     */
    public function requestEditConsent($applicationId)
    {
        log_message('info', '[GSU-CONSENT-DEBUG] ========== REQUEST EDIT CONSENT STARTED ==========');
        log_message('info', '[GSU-CONSENT-DEBUG] Application ID: ' . $applicationId);
        
        $authCheck = $this->checkAuth();
        if ($authCheck) {
            log_message('error', '[GSU-CONSENT-DEBUG] Auth check failed');
            return $authCheck;
        }
        log_message('info', '[GSU-CONSENT-DEBUG] Auth check passed');

        // Get reason from JSON body (not form POST)
        try {
            $json = $this->request->getJSON();
            $reason = $json->reason ?? ''; // Make reason optional
            log_message('info', '[GSU-CONSENT-DEBUG] JSON object parsed successfully');
            log_message('info', '[GSU-CONSENT-DEBUG] Reason from JSON: ' . ($reason ?: 'EMPTY'));
        } catch (\Exception $e) {
            log_message('error', '[GSU-CONSENT-DEBUG] JSON parse error: ' . $e->getMessage());
            // Fallback to raw body parsing
            $rawBody = $this->request->getBody();
            log_message('info', '[GSU-CONSENT-DEBUG] Raw body: ' . $rawBody);
            $data = json_decode($rawBody, true);
            $reason = $data['reason'] ?? ''; // Make reason optional
        }
        
        log_message('info', '[GSU-CONSENT-DEBUG] Raw input: ' . $this->request->getBody());
        log_message('info', '[GSU-CONSENT-DEBUG] Reason validation passed (optional field)');

        $application = $this->vehiclePassModel->find($applicationId);
        log_message('info', '[GSU-CONSENT-DEBUG] Application lookup result: ' . ($application ? 'FOUND' : 'NOT FOUND'));
        
        if (!$application) {
            log_message('error', '[GSU-CONSENT-DEBUG] Application not found for ID: ' . $applicationId);
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Application not found'
            ]);
        }
        log_message('info', '[GSU-CONSENT-DEBUG] Application found: ' . $application['application_number']);
        log_message('info', '[GSU-CONSENT-DEBUG] Current consent status: ' . ($application['edit_consent_status'] ?: 'NULL'));
        log_message('info', '[GSU-CONSENT-DEBUG] Consent requested flag: ' . ($application['edit_consent_requested'] ? 'YES' : 'NO'));

        // Check if already has pending consent request
        if ($application['edit_consent_requested'] && $application['edit_consent_status'] === 'pending') {
            log_message('warning', '[GSU-CONSENT-DEBUG] Consent request already pending');
            return $this->response->setJSON([
                'success' => false,
                'message' => 'A consent request is already pending for this application'
            ]);
        }
        log_message('info', '[GSU-CONSENT-DEBUG] No pending consent request - proceeding');

        // Get GSU admin info
        $gsuId = $this->session->get('gsu_admin_id');
        $db = \Config\Database::connect();
        $gsuAdmin = $db->table('admins')->where('id', $gsuId)->get()->getRowArray();
        $gsuName = $gsuAdmin ? ($gsuAdmin['full_name'] ?? $gsuAdmin['name'] ?? 'GSU Admin') : 'GSU Admin';
        log_message('info', '[GSU-CONSENT-DEBUG] GSU Admin name: ' . $gsuName);

        // Update vehicle pass with consent request
        $updateData = [
            'edit_consent_requested' => 1,
            'edit_consent_requested_at' => date('Y-m-d H:i:s'),
            'edit_consent_reason' => $reason ?: null, // Allow empty reason
            'edit_consent_status' => 'pending',
            'edit_consent_requested_by_type' => 'gsu',
            'edit_consent_requested_by_name' => $gsuName
        ];
        log_message('info', '[GSU-CONSENT-DEBUG] Update data: ' . print_r($updateData, true));
        
        // Use query builder to avoid Model validation issues
        $db = \Config\Database::connect();
        $updated = $db->table('vehicle_passes')
            ->where('id', $applicationId)
            ->update($updateData);
        log_message('info', '[GSU-CONSENT-DEBUG] Database update result: ' . ($updated ? 'SUCCESS' : 'FAILED'));

        if ($updated) {
            log_message('info', '[GSU-CONSENT-DEBUG] Creating notification for student ID: ' . $application['student_id']);
            
            // Send notification to student using direct notification creation
            $studentId = $application['student_id'];
            $notificationModel = new \App\Models\NotificationModel();
            
            // Build notification message conditionally including reason
            $notificationMessage = "GSU Admin ({$gsuName}) has requested your consent to edit your vehicle pass sticker number.";
            if ($reason) {
                $notificationMessage .= " Reason: {$reason}";
            }
            
            try {
                $notificationResult = $notificationModel->createNotification(
                    $studentId,
                    'vehicle_pass_edit_consent_requested',
                    'GSU Request: Edit Consent for Sticker',
                    $notificationMessage,
                    [
                        'vehicle_pass_id' => $applicationId,
                        'application_number' => $application['application_number'],
                        'reason' => $reason ?: null,
                        'requester' => $gsuName,
                        'requester_type' => 'GSU Admin',
                        'action_url' => base_url('student/vehicle-pass')
                    ]
                );
                log_message('info', '[GSU-CONSENT-DEBUG] Notification creation result: ' . ($notificationResult ? 'SUCCESS' : 'FAILED'));
            } catch (\Exception $e) {
                log_message('error', '[GSU-CONSENT-DEBUG] Notification exception: ' . $e->getMessage());
                log_message('error', '[GSU-CONSENT-DEBUG] Notification exception trace: ' . $e->getTraceAsString());
            }

            // Send email notification
            try {
                log_message('info', '[GSU-CONSENT-DEBUG] Sending email notification');
                
                // Get student email
                $db = \Config\Database::connect();
                $student = $db->table('student_profiles sp')
                    ->select('sp.name, sa.email')
                    ->join('students_auth sa', 'sa.id = sp.student_id')
                    ->where('sp.student_id', $studentId)
                    ->get()
                    ->getRowArray();
                
                if ($student && !empty($student['email'])) {
                    $vehiclePassEmailService = new VehiclePassEmailService();
                    $emailSent = $vehiclePassEmailService->sendEditConsentRequestEmail(
                        $student['email'],
                        $student['name'],
                        $application,
                        $gsuName,
                        'GSU Admin',
                        $reason
                    );
                    
                    if ($emailSent) {
                        log_message('info', "[GSU-CONSENT-DEBUG] Email sent successfully to: {$student['email']}");
                    } else {
                        log_message('error', "[GSU-CONSENT-DEBUG] Email sending failed for: {$student['email']}");
                    }
                } else {
                    log_message('error', '[GSU-CONSENT-DEBUG] Student email not found');
                }
            } catch (\Exception $e) {
                log_message('error', '[GSU-CONSENT-DEBUG] Email exception: ' . $e->getMessage());
                log_message('error', '[GSU-CONSENT-DEBUG] Email exception trace: ' . $e->getTraceAsString());
            }

            // Log activity
            log_message('info', "[GSU-CONSENT-REQUEST] GSU Admin '{$gsuName}' (#" . $this->session->get('gsu_admin_id') . ") requested edit consent for application #{$applicationId}");
            log_message('info', '[GSU-CONSENT-DEBUG] ========== REQUEST SUCCESSFUL ==========');

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Consent request sent to applicant successfully'
            ]);
        }

        log_message('error', '[GSU-CONSENT-DEBUG] Database update failed - returning error');
        log_message('error', '[GSU-CONSENT-DEBUG] ========== REQUEST FAILED ==========');
        return $this->response->setJSON([
            'success' => false,
            'message' => 'Failed to send consent request'
        ]);
    }

    /**
     * Cancel edit consent request
     */
    public function cancelConsentRequest($applicationId)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        // Use query builder directly to set NULL values
        $db = \Config\Database::connect();
        $builder = $db->table('vehicle_passes');
        
        $updated = $builder->where('id', $applicationId)
            ->update([
                'edit_consent_requested' => 0,
                'edit_consent_requested_at' => null,
                'edit_consent_requested_by_type' => null,
                'edit_consent_requested_by_name' => null,
                'edit_consent_reason' => null,
                'edit_consent_status' => null,
                'edit_consent_decided_at' => null,
                'edit_consent_decided_by' => null,
                'edit_consent_notes' => null
            ]);

        if ($updated) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Consent request cancelled'
            ]);
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => 'Failed to cancel consent request'
        ]);
    }

    /**
     * Verify sticker placement proof and set application to fully approved
     */
    public function verifyStickerProof()
    {
        log_message('info', '[VERIFY-STICKER-PROOF] ========== METHOD CALLED ==========');
        log_message('info', '[VERIFY-STICKER-PROOF] Request Method: ' . $this->request->getMethod());
        log_message('info', '[VERIFY-STICKER-PROOF] Is AJAX: ' . ($this->request->isAJAX() ? 'YES' : 'NO'));
        log_message('info', '[VERIFY-STICKER-PROOF] Content-Type: ' . $this->request->getHeaderLine('Content-Type'));
        log_message('info', '[VERIFY-STICKER-PROOF] Raw Body: ' . $this->request->getBody());
        
        // Check authentication - return JSON for AJAX requests
        if (!$this->session->get('gsu_admin_logged_in')) {
            log_message('error', '[VERIFY-STICKER-PROOF] Authentication failed - not logged in');
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Authentication required'
            ])->setStatusCode(401);
        }
        log_message('info', '[VERIFY-STICKER-PROOF] Authentication successful');

        if ($this->request->getMethod() !== 'POST') {
            log_message('error', '[VERIFY-STICKER-PROOF] Invalid request method: ' . $this->request->getMethod());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request method'
            ])->setStatusCode(400);
        }

        // Parse JSON body if content-type is application/json
        $isJson = strpos($this->request->getHeaderLine('Content-Type'), 'application/json') !== false;
        log_message('info', '[VERIFY-STICKER-PROOF] Is JSON request: ' . ($isJson ? 'YES' : 'NO'));
        
        if ($isJson) {
            $jsonData = json_decode($this->request->getBody(), true);
            log_message('info', '[VERIFY-STICKER-PROOF] Parsed JSON data: ' . json_encode($jsonData));
            
            $applicationId = $jsonData['application_id'] ?? null;
            $action = $jsonData['action'] ?? null;
            $notes = $jsonData['notes'] ?? '';
            $reuploadDocs = $jsonData['reupload_documents'] ?? [];
            $reuploadReason = $jsonData['reupload_reason'] ?? $notes;
        } else {
            // Regular POST form data
            $applicationId = $this->request->getPost('application_id');
            $action = $this->request->getPost('action');
            $notes = $this->request->getPost('notes') ?? '';
            $reuploadDocs = $this->request->getPost('reupload_documents') ?? [];
            $reuploadReason = $this->request->getPost('reupload_reason') ?? $notes;
        }
        
        $gsuAdminId = $this->session->get('gsu_admin_id');

        log_message('info', "[VERIFY-STICKER-PROOF] App ID = {$applicationId}, Action = {$action}, GSU Admin = {$gsuAdminId}");
        log_message('info', "[VERIFY-STICKER-PROOF] Notes: " . ($notes ?: 'None'));
        log_message('info', "[VERIFY-STICKER-PROOF] Reupload Docs: " . json_encode($reuploadDocs));

        // Validate application
        $application = $this->vehiclePassModel->find($applicationId);
        
        if (!$application) {
            log_message('error', '[VERIFY-STICKER-PROOF] Application not found: ' . $applicationId);
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Application not found'
            ])->setStatusCode(404);
        }
        
        log_message('info', "[VERIFY-STICKER-PROOF] Application found: ID={$application['id']}, Student={$application['student_id']}, Status={$application['status']}, Stage={$application['approval_stage']}");

        // Check if application is in a valid state for sticker proof verification
        // Valid stages: sticker_assigned (after admin assigns sticker) or payment_completed (after cashier enters OR)
        // The student can upload sticker proof after getting their sticker, which happens after admin assigns it
        $validStages = ['sticker_assigned', 'payment_completed'];
        if ($application['status'] !== 'approved' || !in_array($application['approval_stage'], $validStages)) {
            log_message('error', '[VERIFY-STICKER-PROOF] Invalid application state: status=' . $application['status'] . ', stage=' . $application['approval_stage']);
            log_message('info', '[VERIFY-STICKER-PROOF] Valid stages for sticker proof verification are: ' . implode(', ', $validStages));
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Application must be approved with sticker assigned before verifying sticker placement proof. Current stage: ' . ($application['approval_stage'] ?? 'pending')
            ])->setStatusCode(400);
        }

        // Check if sticker proof has been uploaded
        if (!$application['sticker_placement_proof']) {
            log_message('error', '[VERIFY-STICKER-PROOF] No sticker proof uploaded yet');
            return $this->response->setJSON([
                'success' => false,
                'message' => 'No sticker proof has been uploaded yet'
            ])->setStatusCode(400);
        }

        try {
            if ($action === 'approve') {
                log_message('info', '[VERIFY-STICKER-PROOF] Processing APPROVE action');
                
                // Approve the sticker proof and set to fully approved
                $updateData = [
                    'sticker_placement_verified' => 1,
                    'sticker_placement_verified_by' => $gsuAdminId,
                    'sticker_placement_verified_at' => date('Y-m-d H:i:s'),
                    'sticker_placement_notes' => $notes,
                    'approval_stage' => 'fully_approved'
                ];

                log_message('info', '[VERIFY-STICKER-PROOF] Update data: ' . json_encode($updateData));
                $updated = $this->vehiclePassModel->update($applicationId, $updateData);

                if ($updated) {
                    log_message('info', "[VERIFY-STICKER-PROOF] ✅ GSU Admin {$gsuAdminId} approved sticker proof for application {$applicationId}");
                    
                    // Now generate QR code for fully approved application
                    $this->generateVehiclePassQR($applicationId);
                    
                    // Send approval email and notification asynchronously
                    log_message('info', '[VERIFY-STICKER-PROOF] Sending approval email and notification...');
                    $this->sendProofApprovalNotifications($applicationId, $application['student_id'], $notes, $application);
                    
                    return $this->response->setJSON([
                        'success' => true,
                        'message' => 'Sticker proof verified and application fully approved. Student has been notified via email.'
                    ]);
                }

            } elseif ($action === 'reject') {
                log_message('info', '[VERIFY-STICKER-PROOF] Processing REJECT action');
                
                if (empty($reuploadDocs)) {
                    log_message('error', '[VERIFY-STICKER-PROOF] No documents selected for reupload');
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Please select at least one document to reupload'
                    ])->setStatusCode(400);
                }
                
                // Validate document types
                $allowedDocs = ['or_document', 'cr_document', 'id_document', 'student_id_scan', 'sticker_placement_proof'];
                foreach ($reuploadDocs as $doc) {
                    if (!in_array($doc, $allowedDocs)) {
                        log_message('error', '[VERIFY-STICKER-PROOF] Invalid document type: ' . $doc);
                        return $this->response->setJSON([
                            'success' => false,
                            'message' => 'Invalid document type selected: ' . $doc
                        ])->setStatusCode(400);
                    }
                }
                
                log_message('info', '[VERIFY-STICKER-PROOF] Rejecting proof and requesting reupload of: ' . implode(', ', $reuploadDocs));
                
                // Reject the sticker proof and request resubmission
                $updateData = [
                    'sticker_placement_verified' => 0,
                    'sticker_placement_verified_by' => null,
                    'sticker_placement_verified_at' => null,
                    'sticker_placement_notes' => $notes,
                    'status' => 'pending', // Send back to pending
                    'approval_stage' => 'pending',
                    'requires_resubmission' => 1,
                    'reupload_required_documents' => json_encode($reuploadDocs),
                    'reupload_reason' => $reuploadReason,
                    'reviewed_by' => $gsuAdminId,
                    'reviewed_at' => date('Y-m-d H:i:s')
                ];
                
                // Clear the documents that need to be reuploaded
                foreach ($reuploadDocs as $doc) {
                    $updateData[$doc] = null;
                }

                log_message('info', '[VERIFY-STICKER-PROOF] Update data: ' . json_encode($updateData));
                $updated = $this->vehiclePassModel->update($applicationId, $updateData);

                if ($updated) {
                    log_message('info', "[VERIFY-STICKER-PROOF] ✅ GSU Admin {$gsuAdminId} rejected proof for application {$applicationId}");
                    
                    // Send rejection email and notification asynchronously
                    log_message('info', '[VERIFY-STICKER-PROOF] Sending rejection email and notification...');
                    $this->sendProofRejectionNotifications($applicationId, $application['student_id'], $reuploadReason, $reuploadDocs, $application);
                    
                    return $this->response->setJSON([
                        'success' => true,
                        'message' => 'Application sent back to pending. Student has been notified via email to reupload selected documents.'
                    ]);
                }

            } else {
                log_message('error', '[VERIFY-STICKER-PROOF] Invalid action: ' . $action);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Invalid action. Use "approve" or "reject"'
                ])->setStatusCode(400);
            }

            log_message('error', '[VERIFY-STICKER-PROOF] Failed to update application');
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to update application'
            ])->setStatusCode(500);

        } catch (\Exception $e) {
            log_message('error', "[VERIFY-STICKER-PROOF] Exception: " . $e->getMessage());
            log_message('error', "[VERIFY-STICKER-PROOF] Trace: " . $e->getTraceAsString());
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error processing verification: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Send approval notifications and email for sticker proof verification
     */
    private function sendProofApprovalNotifications($applicationId, $studentId, $notes, $application)
    {
        // Close HTTP connection immediately if possible
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
            log_message('info', '[PROOF-APPROVAL-ASYNC] HTTP connection closed, continuing background processing');
        }
        
        log_message('info', "[PROOF-APPROVAL-ASYNC] Starting async notifications for application {$applicationId}, student {$studentId}");
        
        // Send in-app notification
        try {
            log_message('info', "[PROOF-APPROVAL-ASYNC] Creating in-app notification");
            
            $comprehensiveNotificationService = new ComprehensiveNotificationService();
            $additionalData = [
                'notes' => $notes,
                'approval_stage' => 'fully_approved',
                'valid_permanently' => true  // Vehicle passes are now permanently valid
            ];
            
            $result = $comprehensiveNotificationService->notifyStudentVehiclePassUpdate(
                $applicationId, 
                $studentId, 
                'fully_approved', 
                $additionalData
            );
            
            if ($result) {
                log_message('info', "[PROOF-APPROVAL-ASYNC] ✅ In-app notification created successfully");
            } else {
                log_message('warning', "[PROOF-APPROVAL-ASYNC] ⚠️ In-app notification creation returned false");
            }
        } catch (\Exception $e) {
            log_message('error', "[PROOF-APPROVAL-ASYNC] ❌ Exception creating in-app notification: " . $e->getMessage());
        }
        
        // Send email notification
        try {
            log_message('info', "[PROOF-APPROVAL-ASYNC] Fetching student details for email");
            
            $db = \Config\Database::connect();
            $student = $db->table('student_profiles sp')
                ->select('sp.name, sa.email')
                ->join('students_auth sa', 'sa.id = sp.student_id')
                ->where('sp.student_id', $studentId)
                ->get()
                ->getRowArray();
            
            if (!$student) {
                log_message('error', "[PROOF-APPROVAL-ASYNC] Student not found for ID {$studentId}");
                return;
            }
            
            log_message('info', "[PROOF-APPROVAL-ASYNC] Sending approval email to {$student['email']}");
            
            $vehiclePassEmailService = new VehiclePassEmailService();
            $emailSent = $vehiclePassEmailService->sendVehiclePassFullyApprovedEmail(
                $student['email'], 
                $student['name'], 
                $application
            );
            
            if ($emailSent) {
                log_message('info', "[PROOF-APPROVAL-ASYNC] ✅ Approval email sent successfully to {$student['email']}");
            } else {
                log_message('error', "[PROOF-APPROVAL-ASYNC] ❌ Approval email sending failed for {$student['email']}");
            }
        } catch (\Exception $e) {
            log_message('error', "[PROOF-APPROVAL-ASYNC] ❌ Exception sending approval email: " . $e->getMessage());
        }
        
        log_message('info', "[PROOF-APPROVAL-ASYNC] Async processing complete for application {$applicationId}");
    }

    /**
     * Send rejection notifications and email for sticker proof verification
     */
    private function sendProofRejectionNotifications($applicationId, $studentId, $reason, $reuploadDocs, $application)
    {
        // Close HTTP connection immediately if possible
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
            log_message('info', '[PROOF-REJECTION-ASYNC] HTTP connection closed, continuing background processing');
        }
        
        log_message('info', "[PROOF-REJECTION-ASYNC] Starting async notifications for application {$applicationId}, student {$studentId}");
        
        // Send in-app notification
        try {
            log_message('info', "[PROOF-REJECTION-ASYNC] Creating in-app notification");
            
            $comprehensiveNotificationService = new ComprehensiveNotificationService();
            $additionalData = [
                'reason' => $reason,
                'requires_resubmission' => true,
                'reupload_documents' => $reuploadDocs
            ];
            
            $result = $comprehensiveNotificationService->notifyStudentVehiclePassUpdate(
                $applicationId, 
                $studentId, 
                'rejected', 
                $additionalData
            );
            
            if ($result) {
                log_message('info', "[PROOF-REJECTION-ASYNC] ✅ In-app notification created successfully");
            } else {
                log_message('warning', "[PROOF-REJECTION-ASYNC] ⚠️ In-app notification creation returned false");
            }
        } catch (\Exception $e) {
            log_message('error', "[PROOF-REJECTION-ASYNC] ❌ Exception creating in-app notification: " . $e->getMessage());
        }
        
        // Send email notification
        try {
            log_message('info', "[PROOF-REJECTION-ASYNC] Fetching student details for email");
            
            $db = \Config\Database::connect();
            $student = $db->table('student_profiles sp')
                ->select('sp.name, sa.email')
                ->join('students_auth sa', 'sa.id = sp.student_id')
                ->where('sp.student_id', $studentId)
                ->get()
                ->getRowArray();
            
            if (!$student) {
                log_message('error', "[PROOF-REJECTION-ASYNC] Student not found for ID {$studentId}");
                return;
            }
            
            log_message('info', "[PROOF-REJECTION-ASYNC] Sending rejection email to {$student['email']}");
            
            // Add reupload documents to application data for email template
            $application['reupload_required_documents'] = json_encode($reuploadDocs);
            $application['reupload_reason'] = $reason;
            
            $vehiclePassEmailService = new VehiclePassEmailService();
            $emailSent = $vehiclePassEmailService->sendVehiclePassResubmissionEmail(
                $student['email'], 
                $student['name'], 
                $application
            );
            
            if ($emailSent) {
                log_message('info', "[PROOF-REJECTION-ASYNC] ✅ Rejection email sent successfully to {$student['email']}");
            } else {
                log_message('error', "[PROOF-REJECTION-ASYNC] ❌ Rejection email sending failed for {$student['email']}");
            }
        } catch (\Exception $e) {
            log_message('error', "[PROOF-REJECTION-ASYNC] ❌ Exception sending rejection email: " . $e->getMessage());
        }
        
        log_message('info', "[PROOF-REJECTION-ASYNC] Async processing complete for application {$applicationId}");
    }

    /**
     * View sticker placement proof image
     */
    public function viewStickerProof($applicationId)
    {
        $authCheck = $this->checkGSUAdminAuth();
        if ($authCheck) return $authCheck;

        // Get application
        $application = $this->vehiclePassModel->find($applicationId);
        
        if (!$application) {
            return redirect()->to(base_url('gsu-admin/vehicle-passes'))
                ->with('error', 'Application not found');
        }

        if (!$application['sticker_placement_proof']) {
            return redirect()->to(base_url('gsu-admin/vehicle-passes'))
                ->with('error', 'No sticker proof uploaded for this application');
        }

        $filePath = WRITEPATH . 'uploads/sticker_proof/' . $application['sticker_placement_proof'];
        
        if (!file_exists($filePath)) {
            return redirect()->to(base_url('gsu-admin/vehicle-passes'))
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
     * Get list of applications pending sticker proof verification
     */
    public function getPendingVerification()
    {
        $authCheck = $this->checkGSUAdminAuth();
        if ($authCheck) return $authCheck;

        // Get applications that have sticker assigned (or payment completed) with sticker proof uploaded but not verified
        // Valid stages for sticker proof verification: sticker_assigned, payment_completed
        $applications = $this->vehiclePassModel
            ->where('status', 'approved')
            ->whereIn('approval_stage', ['sticker_assigned', 'payment_completed'])
            ->where('sticker_placement_proof IS NOT NULL')
            ->where('sticker_placement_verified', 0)
            ->orderBy('created_at', 'DESC')
            ->findAll();

        return $this->response->setJSON([
            'success' => true,
            'count' => count($applications),
            'applications' => $applications
        ]);
    }

    /**
     * Display vehicle pass statistics page
     * OPTIMIZED: Single query with conditional aggregation for all statistics
     */
    public function statistics()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;
        
        // Check access level - block partial access users from statistics
        $accessLevel = $this->getAccessLevel();
        if ($accessLevel === 'partial') {
            return redirect()->to(base_url('gsu/vehicle-pass/approved'))
                ->with('info', 'You have been redirected to approved applications (partial access)');
        }

        try {
            $db = \Config\Database::connect();
            $currentYear = date('Y');
            
            // OPTIMIZED: Single query to get ALL statistics at once using conditional aggregation
            // This replaces 3 separate queries with 1 comprehensive query
            $query = $db->query("
                SELECT 
                    /* Total and Status Counts */
                    COUNT(*) as total_applications,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'under_review' THEN 1 ELSE 0 END) as under_review,
                    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
                    SUM(CASE WHEN status = 'expired' THEN 1 ELSE 0 END) as expired,
                    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                    
                    /* Applicant Type Counts */
                    SUM(CASE WHEN applicant_type = 'student' OR applicant_type IS NULL OR applicant_type = '' THEN 1 ELSE 0 END) as type_student,
                    SUM(CASE WHEN applicant_type = 'employee' THEN 1 ELSE 0 END) as type_employee,
                    SUM(CASE WHEN applicant_type = 'non_cspcean' OR applicant_type = 'visitor' THEN 1 ELSE 0 END) as type_non_cspcean,
                    
                    /* Monthly Counts for Current Year */
                    SUM(CASE WHEN YEAR(created_at) = ? AND MONTH(created_at) = 1 THEN 1 ELSE 0 END) as month_1,
                    SUM(CASE WHEN YEAR(created_at) = ? AND MONTH(created_at) = 2 THEN 1 ELSE 0 END) as month_2,
                    SUM(CASE WHEN YEAR(created_at) = ? AND MONTH(created_at) = 3 THEN 1 ELSE 0 END) as month_3,
                    SUM(CASE WHEN YEAR(created_at) = ? AND MONTH(created_at) = 4 THEN 1 ELSE 0 END) as month_4,
                    SUM(CASE WHEN YEAR(created_at) = ? AND MONTH(created_at) = 5 THEN 1 ELSE 0 END) as month_5,
                    SUM(CASE WHEN YEAR(created_at) = ? AND MONTH(created_at) = 6 THEN 1 ELSE 0 END) as month_6,
                    SUM(CASE WHEN YEAR(created_at) = ? AND MONTH(created_at) = 7 THEN 1 ELSE 0 END) as month_7,
                    SUM(CASE WHEN YEAR(created_at) = ? AND MONTH(created_at) = 8 THEN 1 ELSE 0 END) as month_8,
                    SUM(CASE WHEN YEAR(created_at) = ? AND MONTH(created_at) = 9 THEN 1 ELSE 0 END) as month_9,
                    SUM(CASE WHEN YEAR(created_at) = ? AND MONTH(created_at) = 10 THEN 1 ELSE 0 END) as month_10,
                    SUM(CASE WHEN YEAR(created_at) = ? AND MONTH(created_at) = 11 THEN 1 ELSE 0 END) as month_11,
                    SUM(CASE WHEN YEAR(created_at) = ? AND MONTH(created_at) = 12 THEN 1 ELSE 0 END) as month_12
                FROM vehicle_passes
            ", [
                $currentYear, $currentYear, $currentYear, $currentYear,
                $currentYear, $currentYear, $currentYear, $currentYear,
                $currentYear, $currentYear, $currentYear, $currentYear
            ]);
            
            $result = $query->getRowArray();
            
            // Build statistics array from single query result
            $statistics = [
                'total_applications' => (int)($result['total_applications'] ?? 0),
                'pending' => (int)($result['pending'] ?? 0),
                'under_review' => (int)($result['under_review'] ?? 0),
                'approved' => (int)($result['approved'] ?? 0),
                'rejected' => (int)($result['rejected'] ?? 0),
                'expired' => (int)($result['expired'] ?? 0),
                'cancelled' => (int)($result['cancelled'] ?? 0)
            ];
            
            // Build monthly stats array from single query result
            $monthlyStats = [];
            for ($i = 1; $i <= 12; $i++) {
                $monthlyStats[$i] = (int)($result['month_' . $i] ?? 0);
            }
            
            // Build type stats array from single query result
            $typeStats = [
                'student' => (int)($result['type_student'] ?? 0),
                'employee' => (int)($result['type_employee'] ?? 0),
                'non_cspcean' => (int)($result['type_non_cspcean'] ?? 0)
            ];

            // Get GSU admin data
            $gsuAdmin = $this->adminModel->find($this->session->get('gsu_admin_id'));
            $accessLevel = $this->getAccessLevel();

            $data = [
                'title' => 'Vehicle Pass Statistics - GSU Admin',
                'gsu_admin' => $gsuAdmin,
                'access_level' => $accessLevel,
                'vehiclePassStats' => $statistics,
                'statistics' => $statistics,
                'monthlyStats' => $monthlyStats,
                'typeStats' => $typeStats
            ];

            return view('gsu_admin/vehicle_pass/statistics', $data);
            
        } catch (\Exception $e) {
            log_message('error', '[GSU-STATISTICS] Error: ' . $e->getMessage());
            log_message('error', '[GSU-STATISTICS] Trace: ' . $e->getTraceAsString());
            
            return redirect()->to(base_url('gsu/vehicle-pass'))
                ->with('error', 'Failed to load statistics: ' . $e->getMessage());
        }
    }

    /**
     * Update sticker number after edit consent is granted
     * UPDATED: Now includes sticker type validation based on email domain
     */
    public function updateStickerNumber($id)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck !== null) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized access - please log in'
            ])->setStatusCode(401);
        }

        try {
            // Get JSON input
            $json = $this->request->getJSON();
            $newStickerNumber = $json->new_sticker_number ?? '';

            // Validate input
            if (empty($newStickerNumber)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'New sticker number is required'
                ]);
            }

            // Get the application
            $application = $this->vehiclePassModel->find($id);
            if (!$application) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Application not found'
                ]);
            }

            // Verify edit consent is granted
            if ($application['edit_consent_status'] !== 'granted') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Edit consent has not been granted by the student'
                ]);
            }

            // Verify new sticker is different from current
            if ($newStickerNumber === $application['sticker_number']) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'New sticker number must be different from the current one'
                ]);
            }
            
            // ============================================
            // STICKER TYPE VALIDATION (EMAIL DOMAIN CHECK)
            // ============================================
            $db = \Config\Database::connect();
            
            // Check if new sticker exists in pre-assigned pool with type
            $preAssignedSticker = $db->table('pre_assigned_stickers')
                ->where('sticker_number', strtoupper($newStickerNumber))
                ->get()
                ->getRowArray();
            
            if ($preAssignedSticker && !empty($preAssignedSticker['applicant_type'])) {
                // Get applicant email
                $studentAuth = $db->table('students_auth')
                    ->select('email')
                    ->where('id', $application['student_id'])
                    ->get()
                    ->getRowArray();
                
                $applicantEmail = $studentAuth['email'] ?? null;
                $stickerApplicantType = $preAssignedSticker['applicant_type'];
                
                // Validate sticker type matches email domain
                $typeValidation = \App\Controllers\Admin\StickerNumbers::validateStickerTypeForEmail($stickerApplicantType, $applicantEmail);
                
                if (!$typeValidation['valid']) {
                    log_message('warning', "[GSU-STICKER-UPDATE] Type mismatch: Sticker {$newStickerNumber} is for {$stickerApplicantType}, but email {$applicantEmail} indicates {$typeValidation['expected_type']}");
                    
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => $typeValidation['message'],
                        'sticker_type' => $stickerApplicantType,
                        'expected_type' => $typeValidation['expected_type'],
                        'email' => $applicantEmail,
                        'suggestion' => "Please select a sticker from the '{$typeValidation['expected_type']}' pool instead."
                    ]);
                }
                
                log_message('info', "[GSU-STICKER-UPDATE] ✅ Sticker type '{$stickerApplicantType}' validated for email '{$applicantEmail}'");
            }
            // ============================================

            // Update the sticker number and RESET ALL consent fields (one-time edit only)
            // Use direct query builder to ensure NULL values are set properly
            $db = \Config\Database::connect();
            $updated = $db->table('vehicle_passes')
                ->where('id', $id)
                ->update([
                    'sticker_number' => $newStickerNumber,
                    'sticker_assigned_at' => date('Y-m-d H:i:s'),
                    'sticker_valid_until' => date('Y-m-d', strtotime('+2 years')), // 2-year validity per §6 policy
                    // Reset ALL consent-related fields after successful edit
                    // This forces a new consent request for any future edits
                    'edit_consent_requested' => 0,
                    'edit_consent_requested_at' => null,
                    'edit_consent_requested_by_type' => null,
                    'edit_consent_requested_by_name' => null,
                    'edit_consent_reason' => null,
                    'edit_consent_status' => null,
                    'edit_consent_decided_at' => null,
                    'edit_consent_decided_by' => null,
                    'edit_consent_notes' => null
                ]);

            if ($updated) {
                log_message('info', "[GSU-STICKER-UPDATE] Sticker updated for application #{$id}: {$application['sticker_number']} → {$newStickerNumber}");
                
                // Send notification and email to student
                try {
                    $studentId = $application['student_id'];
                    $oldStickerNumber = $application['sticker_number'];
                    
                    log_message('info', "[GSU-STICKER-UPDATE] Starting notification process for student #{$studentId}");
                    log_message('info', "[GSU-STICKER-UPDATE] Old sticker: {$oldStickerNumber}, New sticker: {$newStickerNumber}");
                    
                    // Get student details using find() method
                    $student = $this->studentModel->find($studentId);
                    log_message('info', "[GSU-STICKER-UPDATE] Student data retrieved: " . ($student ? json_encode($student) : 'NULL'));
                    
                    if ($student) {
                        // Prepare notification data
                        $notificationData = [
                            'old_sticker' => $oldStickerNumber,
                            'new_sticker' => $newStickerNumber,
                            'application_number' => $application['application_number'],
                            'updated_at' => date('Y-m-d H:i:s')
                        ];
                        
                        log_message('info', "[GSU-STICKER-UPDATE] Notification data prepared: " . json_encode($notificationData));
                        
                        // Send in-app notification
                        log_message('info', "[GSU-STICKER-UPDATE] Calling ComprehensiveNotificationService...");
                        $notificationService = new ComprehensiveNotificationService();
                        $notifResult = $notificationService->notifyStudentVehiclePassUpdate(
                            $id,
                            $studentId,
                            'sticker_updated',
                            $notificationData
                        );
                        log_message('info', "[GSU-STICKER-UPDATE] Notification service result: " . ($notifResult ? 'SUCCESS' : 'FAILED'));
                        
                        // Send email notification
                        log_message('info', "[GSU-STICKER-UPDATE] Preparing email data...");
                        $emailService = new VehiclePassEmailService();
                        $emailData = [
                            'student_name' => $student['name'] ?? ($student['first_name'] . ' ' . $student['last_name']),
                            'application_number' => $application['application_number'],
                            'old_sticker' => $oldStickerNumber,
                            'new_sticker' => $newStickerNumber,
                            'view_url' => dynamic_site_url('student/vehicle-pass/view/' . $id)
                        ];
                        
                        log_message('info', "[GSU-STICKER-UPDATE] Email data: " . json_encode($emailData));
                        log_message('info', "[GSU-STICKER-UPDATE] Sending email to: {$student['email']}");
                        
                        $emailResult = $emailService->sendStickerUpdateNotification(
                            $student['email'],
                            $emailData
                        );
                        
                        log_message('info', "[GSU-STICKER-UPDATE] Email service result: " . ($emailResult ? 'SUCCESS' : 'FAILED'));
                        log_message('info', "[GSU-STICKER-UPDATE] ✅ Notification and email process completed for student #{$studentId}");
                    } else {
                        log_message('error', "[GSU-STICKER-UPDATE] Student not found for ID #{$studentId}");
                    }
                } catch (\Exception $e) {
                    log_message('error', '[GSU-STICKER-UPDATE] ❌ Exception in notification/email: ' . $e->getMessage());
                    log_message('error', '[GSU-STICKER-UPDATE] Trace: ' . $e->getTraceAsString());
                    // Don't fail the update if notification fails
                }
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Sticker number updated successfully'
                ]);
            } else {
                log_message('error', "[GSU-STICKER-UPDATE] Failed to update sticker for application #{$id}");
                
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update sticker number. Please try again.'
                ]);
            }

        } catch (\Exception $e) {
            log_message('error', '[GSU-STICKER-UPDATE] Error: ' . $e->getMessage());
            log_message('error', '[GSU-STICKER-UPDATE] Trace: ' . $e->getTraceAsString());
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred while updating the sticker number'
            ]);
        }
    }

    /**
     * Check GSU Admin authentication (alternative method name)
     */
    private function checkGSUAdminAuth()
    {
        return $this->checkAuth();
    }

    /**
     * Lookup vehicle pass by control/application number (for QR Scanner)
     * Supports partial access users - only returns approved applications
     * 
     * @return \CodeIgniter\HTTP\Response
     */
    public function lookupVehiclePass()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Authentication required'
            ])->setStatusCode(401);
        }

        try {
            // Get JSON body
            $json = $this->request->getJSON();
            $controlNumber = $json->control_number ?? '';

            if (empty($controlNumber)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Control number is required'
                ])->setStatusCode(400);
            }

            log_message('info', '[GSU-QR-LOOKUP] Looking up vehicle pass: ' . $controlNumber);

            // Get access level to determine what applications to return
            $accessLevel = $this->getAccessLevel();

            // Build query
            $query = $this->vehiclePassModel
                ->select('vehicle_passes.id, vehicle_passes.application_number, vehicle_passes.status, vehicle_passes.plate_number')
                ->where('vehicle_passes.application_number', $controlNumber);

            // Partial access users can only see approved applications
            if ($accessLevel === 'partial') {
                $query->where('vehicle_passes.status', 'approved');
            }

            $application = $query->first();

            if (!$application) {
                $message = $accessLevel === 'partial' 
                    ? 'Vehicle pass not found or not approved.' 
                    : 'Vehicle pass not found.';
                    
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $message
                ]);
            }

            log_message('info', '[GSU-QR-LOOKUP] Vehicle pass found: ID=' . $application['id'] . ', Status=' . $application['status']);

            return $this->response->setJSON([
                'success' => true,
                'application_id' => $application['id'],
                'application_number' => $application['application_number'],
                'status' => $application['status'],
                'plate_number' => $application['plate_number']
            ]);

        } catch (\Exception $e) {
            log_message('error', '[GSU-QR-LOOKUP] Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error looking up vehicle pass'
            ])->setStatusCode(500);
        }
    }

    /**
     * Send vehicle pass to cashier for payment processing
     * 
     * @param int $applicationId Vehicle pass application ID
     * @return \CodeIgniter\HTTP\Response
     */
    public function sendToCashier($applicationId)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        try {
            if (!$applicationId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Application ID is required'
                ])->setStatusCode(400);
            }

            log_message('info', '[GSU-VP-CASHIER] Sending vehicle pass to cashier: ' . $applicationId);

            // Get application details
            $application = $this->vehiclePassModel
                ->select('vehicle_passes.*, student_profiles.name as student_name, student_profiles.student_id_number')
                ->join('student_profiles', 'student_profiles.student_id = vehicle_passes.student_id')
                ->find($applicationId);

            if (!$application) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Vehicle pass application not found'
                ])->setStatusCode(404);
            }

            // Check if already paid
            if (!empty($application['or_number']) && !empty($application['payment_completed_at'])) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'This vehicle pass has already been paid'
                ]);
            }

            // Check if approved
            if ($application['status'] !== 'approved') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Vehicle pass must be approved before sending to cashier'
                ]);
            }

            // Store in cache for cashier access
            $cache = \Config\Services::cache();
            
            // Add to cashier queue
            $queueData = [
                'id' => $application['id'],
                'application_number' => $application['application_number'],
                'student_name' => $application['student_name'],
                'student_id_number' => $application['student_id_number'],
                'plate_number' => $application['plate_number'],
                'vehicle_info' => trim(($application['vehicle_make'] ?? '') . ' ' . ($application['vehicle_model'] ?? '')),
                'price' => $application['price'],
                'sent_at' => date('Y-m-d H:i:s'),
                'sent_by' => 'GSU Admin',
                'type' => 'vehicle_pass'
            ];

            // Store individual item with 24 hour expiry
            $cache->save('cashier_queue_vp_' . $application['id'], $queueData, 86400);

            // Update queue list
            $queueList = $cache->get('cashier_vp_queue_list') ?? [];
            if (!in_array($application['id'], $queueList)) {
                $queueList[] = $application['id'];
                $cache->save('cashier_vp_queue_list', $queueList, 86400);
            }

            log_message('info', '[GSU-VP-CASHIER] Vehicle pass sent to cashier successfully: ' . $application['application_number']);

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Vehicle pass sent to cashier queue successfully'
            ]);

        } catch (\Exception $e) {
            log_message('error', '[GSU-VP-CASHIER] Send to cashier error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to send to cashier: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Lookup sticker by sticker number (for QR scanning - partial access users)
     * Accepts sticker numbers in format like SN00001, STD-2025-0001, etc.
     * UPDATED: Now includes sticker type from pre_assigned_stickers table
     * 
     * @return \CodeIgniter\HTTP\Response
     */
    public function lookupSticker()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        try {
            // Get JSON input
            $input = $this->request->getJSON(true);
            $stickerNumber = $input['sticker_number'] ?? '';
            
            if (empty($stickerNumber)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Sticker number is required'
                ])->setStatusCode(400);
            }

            log_message('info', '[GSU-STICKER-LOOKUP] Looking up sticker: ' . $stickerNumber);

            // First, check if sticker exists in pre_assigned_stickers table to get the sticker type
            $db = \Config\Database::connect();
            $preAssignedSticker = $db->table('pre_assigned_stickers')
                ->where('sticker_number', strtoupper($stickerNumber))
                ->get()
                ->getRowArray();
            
            // Get sticker type from pre_assigned_stickers (Employee, Student, Visitor)
            $stickerType = $preAssignedSticker['applicant_type'] ?? null;
            $stickerStatus = $preAssignedSticker['status'] ?? null;
            $stickerCreatedAt = $preAssignedSticker['created_at'] ?? null;

            // Search for vehicle pass with this sticker number
            $application = $this->vehiclePassModel
                ->select('vehicle_passes.*, student_profiles.name as student_name, student_profiles.student_id_number, student_profiles.college, student_profiles.program, student_profiles.phone, students_auth.email as student_email')
                ->join('student_profiles', 'student_profiles.student_id = vehicle_passes.student_id', 'left')
                ->join('students_auth', 'students_auth.id = vehicle_passes.student_id', 'left')
                ->where('vehicle_passes.sticker_number', $stickerNumber)
                ->first();

            if ($application) {
                // Sticker is assigned to an application
                log_message('info', '[GSU-STICKER-LOOKUP] Sticker ' . $stickerNumber . ' found - assigned to application #' . $application['application_number'] . ' (Type: ' . ($stickerType ?? 'unknown') . ')');
                
                return $this->response->setJSON([
                    'success' => true,
                    'is_assigned' => true,
                    'sticker_type' => $stickerType, // Add sticker type (Employee/Student/Visitor)
                    'sticker_status' => $stickerStatus,
                    'application' => [
                        'id' => $application['id'],
                        'application_number' => $application['application_number'],
                        'applicant_name' => $application['applicant_name'] ?? $application['student_name'] ?? 'N/A',
                        'name' => $application['applicant_name'] ?? $application['student_name'] ?? 'N/A',
                        'student_name' => $application['student_name'],
                        'student_id_number' => $application['student_id_number'],
                        'college' => $application['college'],
                        'program' => $application['program'],
                        'email' => $application['student_email'],
                        'phone' => $application['phone'],
                        'vehicle_make' => $application['vehicle_make'],
                        'vehicle_model' => $application['vehicle_model'],
                        'vehicle_type' => $application['vehicle_type'],
                        'vehicle_year' => $application['vehicle_year'],
                        'vehicle_color' => $application['vehicle_color'],
                        'plate_number' => $application['plate_number'],
                        'sticker_number' => $application['sticker_number'],
                        'sticker_assigned_at' => $application['sticker_assigned_at'],
                        'sticker_valid_until' => $application['sticker_valid_until'],
                        'status' => $application['status'],
                        'approval_stage' => $application['approval_stage'],
                        'applicant_type' => $application['applicant_type'],
                        'or_number' => $application['or_number'],
                        'price' => $application['price']
                    ]
                ]);
            } else if ($preAssignedSticker) {
                // Sticker exists in pre-assigned pool but not assigned to any application
                log_message('info', '[GSU-STICKER-LOOKUP] Sticker ' . $stickerNumber . ' found in pool - Type: ' . ($stickerType ?? 'unknown') . ', Status: ' . $stickerStatus);
                
                return $this->response->setJSON([
                    'success' => true,
                    'is_assigned' => false,
                    'sticker_type' => $stickerType,
                    'sticker_status' => ucfirst($stickerStatus ?? 'Available'),
                    'created_at' => $stickerCreatedAt ? date('M d, Y', strtotime($stickerCreatedAt)) : 'N/A',
                    'message' => 'This sticker exists but is not yet assigned to any application.'
                ]);
            } else {
                // Sticker not found in the system
                log_message('info', '[GSU-STICKER-LOOKUP] Sticker ' . $stickerNumber . ' not found in system');
                
                return $this->response->setJSON([
                    'success' => true,
                    'is_assigned' => false,
                    'sticker_type' => null,
                    'sticker_status' => 'Not Found',
                    'message' => 'This sticker number is not registered in the system.'
                ]);
            }

        } catch (\Exception $e) {
            log_message('error', '[GSU-STICKER-LOOKUP] Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error looking up sticker'
            ])->setStatusCode(500);
        }
    }

}
