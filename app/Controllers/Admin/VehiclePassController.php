<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\VehiclePassModel;
use App\Models\StudentModel;
use App\Models\AdminModel;
use App\Models\NotificationModel;
use App\Models\StickerTransferModel;

class VehiclePassController extends BaseController
{
    protected $vehiclePassModel;
    protected $studentModel;
    protected $adminModel;
    protected $notificationModel;
    protected $transferModel;
    protected $session;

    public function __construct()
    {
        helper(['dynamic_url']); // Load the dynamic URL helper
        $this->vehiclePassModel = new VehiclePassModel();
        $this->studentModel = new StudentModel();
        $this->adminModel = new AdminModel();
        $this->notificationModel = new NotificationModel();
        $this->transferModel = new StickerTransferModel();
        $this->session = session();
    }

    /**
     * Get pending vehicle pass applications count for sidebar badge
     */
    public function getPendingCount()
    {
        // Check if admin is logged in
        if (!$this->session->get('admin_logged_in')) {
            return $this->response->setJSON([
                'success' => false,
                'count' => 0
            ]);
        }

        try {
            // Count pending and under_review vehicle pass applications
            $count = $this->vehiclePassModel
                ->groupStart()
                    ->where('status', 'pending')
                    ->orWhere('status', 'under_review')
                ->groupEnd()
                ->countAllResults();

            return $this->response->setJSON([
                'success' => true,
                'count' => $count
            ]);
        } catch (\Exception $e) {
            log_message('error', '[VEHICLE-PASS-PENDING-COUNT] Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'count' => 0
            ]);
        }
    }

    /**
     * Main vehicle pass management page
     */
    public function index()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        $data = [
            'title' => 'Vehicle Pass Management - PRODAXSYS',
            'page_title' => 'Vehicle Pass Management'
        ];

        return view('admin/vehicle_passes/index', $data);
    }

    /**
     * Get vehicle pass applications data (AJAX endpoint)
     */
    public function getData()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        try {
            // Auto-expire any passes with expired QR codes or sticker validity (on-the-fly validation)
            $this->vehiclePassModel->runAllExpirationChecks();

            // Get filter parameters
            $status = $this->request->getGet('status');
            $stickerStatus = $this->request->getGet('sticker_status');
            $dateFrom = $this->request->getGet('date_from');
            $dateTo = $this->request->getGet('date_to');
            $search = $this->request->getGet('search');
            $page = max(1, (int)($this->request->getGet('page') ?: 1)); // Ensure page is at least 1
            $perPage = 10;
            $offset = ($page - 1) * $perPage; // This will now always be >= 0

            // Build query with joins
            $builder = $this->vehiclePassModel
                ->select('vehicle_passes.*, student_profiles.name as student_name, student_profiles.student_id_number, student_profiles.photo, student_profiles.google_photo, student_profiles.profile_photo, students_auth.email')
                ->join('student_profiles', 'student_profiles.student_id = vehicle_passes.student_id', 'left')
                ->join('students_auth', 'students_auth.id = vehicle_passes.student_id', 'left');

            // Apply filters
            if ($status && $status !== 'all') {
                $builder->where('vehicle_passes.status', $status);
            }

            // Sticker status filter
            if ($stickerStatus === 'assigned') {
                $builder->where('vehicle_passes.sticker_number IS NOT NULL')
                        ->where('vehicle_passes.sticker_number !=', '');
            } elseif ($stickerStatus === 'unassigned') {
                $builder->groupStart()
                        ->where('vehicle_passes.sticker_number IS NULL')
                        ->orWhere('vehicle_passes.sticker_number', '')
                        ->groupEnd();
            }

            if ($dateFrom) {
                $builder->where('vehicle_passes.created_at >=', $dateFrom . ' 00:00:00');
            }

            if ($dateTo) {
                $builder->where('vehicle_passes.created_at <=', $dateTo . ' 23:59:59');
            }

            if ($search) {
                $builder->groupStart()
                    ->like('vehicle_passes.application_number', $search)
                    ->orLike('student_profiles.name', $search)
                    ->orLike('student_profiles.student_id_number', $search)
                    ->orLike('vehicle_passes.vehicle_make', $search)
                    ->orLike('vehicle_passes.vehicle_model', $search)
                    ->orLike('vehicle_passes.plate_number', $search)
                    ->orLike('vehicle_passes.sticker_number', $search)
                    ->groupEnd();
            }

            // Get total count for pagination
            $totalCount = $builder->countAllResults(false);

            // Get paginated results
            $applications = $builder
                ->orderBy('vehicle_passes.created_at', 'DESC')
                ->limit($perPage, $offset)
                ->get()
                ->getResultArray();

            // Get statistics
            $stats = [
                'total' => $this->vehiclePassModel->countAll(),
                'pending' => $this->vehiclePassModel->where('status', 'pending')->orWhere('status', 'under_review')->countAllResults(false),
                'approved' => $this->vehiclePassModel->where('status', 'approved')->countAllResults(),
                'stickers_assigned' => $this->vehiclePassModel->where('sticker_number IS NOT NULL')->where('sticker_number !=', '')->countAllResults()
            ];

            return $this->response->setJSON([
                'success' => true,
                'data' => $applications,
                'stats' => $stats,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total_records' => $totalCount,
                    'total_pages' => ceil($totalCount / $perPage),
                    'from' => $offset + 1,
                    'to' => min($offset + $perPage, $totalCount)
                ]
            ]);

        } catch (\Exception $e) {
            log_message('error', '[VEHICLE-PASS-DATA] Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to load applications: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Get detailed vehicle pass application data for modal view
     * 
     * @param int $id Vehicle pass ID
     * @return \CodeIgniter\HTTP\Response
     */
    public function getApplicationDetails($id)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        try {
            if (!$id) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Application ID is required'
                ])->setStatusCode(400);
            }

            // Get comprehensive application details with joins
            $application = $this->vehiclePassModel
                ->select('vehicle_passes.*, 
                    student_profiles.name as student_name,
                    student_profiles.student_id_number,
                    student_profiles.college,
                    student_profiles.program,
                    student_profiles.phone as student_phone,
                    student_profiles.address as student_address,
                    student_profiles.photo,
                    student_profiles.google_photo,
                    student_profiles.profile_photo,
                    students_auth.email as student_email,
                    approved_admin.username as approved_by_name,
                    reviewed_admin.username as reviewed_by_name,
                    sticker_admin.username as sticker_assigned_by_name')
                ->join('student_profiles', 'student_profiles.student_id = vehicle_passes.student_id', 'left')
                ->join('students_auth', 'students_auth.id = vehicle_passes.student_id', 'left')
                ->join('admins as approved_admin', 'approved_admin.id = vehicle_passes.approved_by', 'left')
                ->join('admins as reviewed_admin', 'reviewed_admin.id = vehicle_passes.reviewed_by', 'left')
                ->join('admins as sticker_admin', 'sticker_admin.id = vehicle_passes.sticker_assigned_by', 'left')
                ->find($id);

            if (!$application) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Application not found'
                ])->setStatusCode(404);
            }

            // Add document URLs
            $application['id_document_url'] = $application['id_document'] 
                ? base_url('admin/vehicle-passes/view-document/' . $id . '/id_document') 
                : null;
            $application['or_document_url'] = $application['or_document'] 
                ? base_url('admin/vehicle-passes/view-document/' . $id . '/or_document') 
                : null;
            $application['cr_document_url'] = $application['cr_document'] 
                ? base_url('admin/vehicle-passes/view-document/' . $id . '/cr_document') 
                : null;
            $application['student_id_scan_url'] = $application['student_id_scan'] 
                ? base_url('admin/vehicle-passes/view-document/' . $id . '/student_id_scan') 
                : null;
            $application['qr_code_url'] = $application['qr_code'] 
                ? base_url($application['qr_code']) 
                : null;

            // Format dates for display
            $application['formatted_created_at'] = date('F j, Y \a\t g:i A', strtotime($application['created_at']));
            if ($application['approved_at']) {
                $application['formatted_approved_at'] = date('F j, Y \a\t g:i A', strtotime($application['approved_at']));
            }
            if ($application['reviewed_at']) {
                $application['formatted_reviewed_at'] = date('F j, Y \a\t g:i A', strtotime($application['reviewed_at']));
            }
            if ($application['sticker_assigned_at']) {
                $application['formatted_sticker_assigned_at'] = date('F j, Y \a\t g:i A', strtotime($application['sticker_assigned_at']));
            }
            if ($application['qr_expires_at']) {
                $application['formatted_qr_expires_at'] = date('F j, Y \a\t g:i A', strtotime($application['qr_expires_at']));
            }
            if ($application['payment_completed_at']) {
                $application['formatted_payment_completed_at'] = date('F j, Y \a\t g:i A', strtotime($application['payment_completed_at']));
            }
            if ($application['sticker_placement_verified_at']) {
                $application['formatted_sticker_placement_verified_at'] = date('F j, Y \a\t g:i A', strtotime($application['sticker_placement_verified_at']));
            }
            if ($application['cancelled_at']) {
                $application['formatted_cancelled_at'] = date('F j, Y \a\t g:i A', strtotime($application['cancelled_at']));
            }

            log_message('info', '[VEHICLE-PASS-DETAILS] Application details fetched for ID: ' . $id);

            return $this->response->setJSON([
                'success' => true,
                'application' => $application
            ]);

        } catch (\Exception $e) {
            log_message('error', '[VEHICLE-PASS-DETAILS] Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to load application details: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Assign sticker number (alias for updateStickerNumber)
     * Used by JavaScript frontend
     */
    public function assignSticker()
    {
        return $this->updateStickerNumber();
    }

    /**
     * Update/Edit sticker number for vehicle pass
     * Now with automatic generation based on applicant type
     */
    public function updateStickerNumber()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        // Check if request is POST
        if ($this->request->getMethod() !== 'POST') {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Invalid request method'
            ])->setStatusCode(405);
        }

        try {
            // Get input data
            $vehiclePassId = $this->request->getPost('vehicle_pass_id');
            $newStickerNumber = $this->request->getPost('sticker_number');
            $autoGenerate = $this->request->getPost('auto_generate'); // New parameter for auto-generation
            
            // If form data is empty, try JSON data
            if (!$vehiclePassId) {
                $input = $this->request->getJSON(true);
                if ($input) {
                    $vehiclePassId = $input['vehicle_pass_id'] ?? null;
                    $newStickerNumber = $input['sticker_number'] ?? null;
                    $autoGenerate = $input['auto_generate'] ?? false;
                }
            }
            
            $adminId = $this->session->get('admin_id');

            // Log received data for debugging
            log_message('info', '[ADMIN-STICKER-UPDATE] Received - vehicle_pass_id: ' . $vehiclePassId . ', auto_generate: ' . ($autoGenerate ? 'true' : 'false') . ', admin_id: ' . $adminId);

            // Validate required fields
            if (!$vehiclePassId) {
                log_message('error', '[ADMIN-STICKER-UPDATE] Missing vehicle_pass_id');
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Missing required field: vehicle_pass_id'
                ])->setStatusCode(400);
            }

            // Get the vehicle pass application with student details
            $application = $this->vehiclePassModel
                ->select('vehicle_passes.*, student_profiles.name as student_name, student_profiles.student_id_number')
                ->join('student_profiles', 'student_profiles.student_id = vehicle_passes.student_id')
                ->find($vehiclePassId);
                
            if (!$application) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Vehicle pass application not found'
                ])->setStatusCode(404);
            }

            $studentId = $application['student_id'];
            $applicationNumber = $application['application_number'];
            $oldStickerNumber = $application['sticker_number'];
            $applicantType = $application['applicant_type'] ?? 'student';

            // Check if vehicle pass is approved (can only edit sticker numbers for approved passes)
            if ($application['status'] !== 'approved') {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Can only assign/edit sticker numbers for approved vehicle passes'
                ])->setStatusCode(400);
            }

            // Check if consent is required (sticker already exists and being edited)
            if (!empty($oldStickerNumber) && $oldStickerNumber !== $newStickerNumber) {
                // Editing existing sticker - check for consent
                if (!$application['edit_consent_requested'] || $application['edit_consent_status'] !== 'granted') {
                    log_message('warning', '[ADMIN-STICKER-UPDATE] Consent required but not granted. Current status: ' . ($application['edit_consent_status'] ?? 'none'));
                    return $this->response->setJSON([
                        'success' => false,
                        'error' => 'Student consent is required to edit an existing sticker number. Please request consent first.',
                        'requires_consent' => true
                    ])->setStatusCode(403);
                }
                
                log_message('info', '[ADMIN-STICKER-UPDATE] Consent granted - proceeding with edit');
            }

            // AUTO-GENERATE sticker number if requested or if no sticker provided
            if ($autoGenerate || empty($newStickerNumber)) {
                log_message('info', '[ADMIN-STICKER-UPDATE] Auto-generating sticker for applicant type: ' . $applicantType);
                $newStickerNumber = $this->vehiclePassModel->generateStickerNumber($applicantType);
                log_message('info', '[ADMIN-STICKER-UPDATE] Generated sticker number: ' . $newStickerNumber);
            } else {
                // Validate manually entered sticker number format
                if (!preg_match('/^[A-Z0-9-]{1,20}$/', $newStickerNumber)) {
                    return $this->response->setJSON([
                        'success' => false,
                        'error' => 'Invalid sticker number format. Use uppercase letters, numbers, and hyphens only (max 20 characters)'
                    ])->setStatusCode(400);
                }
                
                // ============================================
                // STICKER TYPE VALIDATION (EMAIL DOMAIN CHECK)
                // ============================================
                // Check if manually entered sticker exists in pre-assigned pool with type
                $db = \Config\Database::connect();
                $preAssignedSticker = $db->table('pre_assigned_stickers')
                    ->where('sticker_number', strtoupper($newStickerNumber))
                    ->get()
                    ->getRowArray();
                
                if ($preAssignedSticker && !empty($preAssignedSticker['applicant_type'])) {
                    // Get applicant email
                    $studentAuth = $db->table('students_auth')
                        ->select('email')
                        ->where('id', $studentId)
                        ->get()
                        ->getRowArray();
                    
                    $applicantEmail = $studentAuth['email'] ?? null;
                    $stickerApplicantType = $preAssignedSticker['applicant_type'];
                    
                    // Validate sticker type matches email domain
                    $typeValidation = StickerNumbers::validateStickerTypeForEmail($stickerApplicantType, $applicantEmail);
                    
                    if (!$typeValidation['valid']) {
                        log_message('warning', "[ADMIN-STICKER-UPDATE] Type mismatch: Sticker {$newStickerNumber} is for {$stickerApplicantType}, but email {$applicantEmail} indicates {$typeValidation['expected_type']}");
                        
                        return $this->response->setJSON([
                            'success' => false,
                            'error' => $typeValidation['message'] . " Please select a sticker from the '{$typeValidation['expected_type']}' pool instead.",
                            'sticker_type' => $stickerApplicantType,
                            'expected_type' => $typeValidation['expected_type'],
                            'email' => $applicantEmail
                        ])->setStatusCode(400);
                    }
                    
                    log_message('info', "[ADMIN-STICKER-UPDATE] ✅ Sticker type '{$stickerApplicantType}' validated for email '{$applicantEmail}'");
                }
                // ============================================
            }

            // Check if new sticker number is different from current one
            if ($oldStickerNumber === $newStickerNumber) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'New sticker number is the same as current sticker number'
                ])->setStatusCode(400);
            }

            // Check if new sticker number is already used by another vehicle pass
            if ($this->vehiclePassModel->stickerNumberExists($newStickerNumber, $vehiclePassId)) {
                $existingSticker = $this->vehiclePassModel
                    ->where('sticker_number', $newStickerNumber)
                    ->where('id !=', $vehiclePassId)
                    ->whereNotIn('status', ['rejected', 'cancelled', 'invalid'])
                    ->first();
                    
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Sticker number "' . $newStickerNumber . '" is already assigned to another vehicle pass' . 
                              ($existingSticker ? ' (Application: ' . $existingSticker['application_number'] . ')' : '')
                ])->setStatusCode(409);
            }

            // Update sticker number
            $updateData = [
                'sticker_number' => $newStickerNumber,
                'sticker_updated_at' => date('Y-m-d H:i:s'),
                'sticker_updated_by' => $adminId,
                'updated_at' => date('Y-m-d H:i:s')
            ];

            // If this is the first time assigning sticker
            if (empty($oldStickerNumber)) {
                $updateData['sticker_assigned_at'] = date('Y-m-d H:i:s');
                $updateData['sticker_assigned_by'] = $adminId;
                // Update approval_stage to indicate sticker has been assigned
                // This is required BEFORE cashier can enter OR number
                $updateData['approval_stage'] = 'sticker_assigned';
                log_message('info', '[ADMIN-STICKER-UPDATE] Setting approval_stage to sticker_assigned - cashier can now enter OR');
            }

            $updated = $this->vehiclePassModel->update($vehiclePassId, $updateData);

            if (!$updated) {
                log_message('error', '[ADMIN-STICKER-UPDATE] Failed to update database');
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Failed to update sticker number in database'
                ])->setStatusCode(500);
            }

            // Log sticker change to history table (for tracking all changes)
            if (!empty($oldStickerNumber)) {
                try {
                    $db = \Config\Database::connect();
                    $historyBuilder = $db->table('vehicle_pass_sticker_history');
                    $historyBuilder->insert([
                        'vehicle_pass_id' => $vehiclePassId,
                        'old_sticker_number' => $oldStickerNumber,
                        'new_sticker_number' => $newStickerNumber,
                        'changed_by_type' => 'admin',
                        'changed_by_id' => $adminId,
                        'changed_by_name' => $this->session->get('admin_username') ?? 'Admin',
                        'change_reason' => $application['edit_consent_reason'] ?? null,
                        'consent_granted_at' => $application['edit_consent_decided_at'] ?? null,
                        'changed_at' => date('Y-m-d H:i:s')
                    ]);
                    log_message('info', '[ADMIN-STICKER-UPDATE] Sticker change logged to history');
                } catch (\Exception $e) {
                    log_message('error', '[ADMIN-STICKER-UPDATE] Failed to log history: ' . $e->getMessage());
                }
            }

            // IMPORTANT: Reset consent after successful edit
            // Admin can only edit once per consent approval - must request again for future edits
            if (!empty($oldStickerNumber)) {
                log_message('info', '[ADMIN-STICKER-UPDATE] Resetting consent after edit (one-time use)');
                $db = \Config\Database::connect();
                $consentBuilder = $db->table('vehicle_passes');
                $consentBuilder->where('id', $vehiclePassId)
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
                log_message('info', '[ADMIN-STICKER-UPDATE] Consent reset - admin must request again for future edits');
            }

            // Create notification for sticker number change
            try {
                $notificationData = [
                    'student_id' => $studentId,
                    'type' => 'vehicle_pass_sticker_updated',
                    'title' => empty($oldStickerNumber) ? 'Vehicle Pass Sticker Assigned' : 'Vehicle Pass Sticker Number Updated',
                    'message' => empty($oldStickerNumber) 
                        ? "Your vehicle pass sticker number \"$newStickerNumber\" has been assigned for application $applicationNumber. Please upload sticker placement proof to complete verification."
                        : "Your vehicle pass sticker number has been updated from \"$oldStickerNumber\" to \"$newStickerNumber\" for application $applicationNumber.",
                    'action_url' => '/student/vehicle-pass/view/' . $vehiclePassId, // Store relative path only
                    'action_text' => 'Upload Sticker Proof',
                    'is_read' => 0,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                
                $this->notificationModel->insert($notificationData);
                log_message('info', '[ADMIN-STICKER-UPDATE] Notification created for sticker update');
            } catch (\Exception $e) {
                log_message('error', '[ADMIN-STICKER-UPDATE] Failed to create notification: ' . $e->getMessage());
            }
            
            // Send email notification for sticker assignment (only for NEW assignments)
            if (empty($oldStickerNumber)) {
                try {
                    log_message('info', '[ADMIN-STICKER-UPDATE] Sending sticker assignment email to student ID: ' . $studentId);
                    
                    $db = \Config\Database::connect();
                    $student = $db->table('student_profiles sp')
                        ->select('sp.name, sa.email')
                        ->join('students_auth sa', 'sa.id = sp.student_id')
                        ->where('sp.student_id', $studentId)
                        ->get()
                        ->getRowArray();
                    
                    if ($student) {
                        $vehiclePassEmailService = new \App\Services\VehiclePassEmailService();
                        $emailSent = $vehiclePassEmailService->sendStickerAssignedEmail(
                            $student['email'],
                            $student['name'],
                            array_merge($application, [
                                'sticker_number' => $newStickerNumber,
                                'sticker_assigned_at' => date('Y-m-d H:i:s')
                            ])
                        );
                        
                        if ($emailSent) {
                            log_message('info', '[ADMIN-STICKER-UPDATE] ✅ Sticker assignment email sent successfully to ' . $student['email']);
                        } else {
                            log_message('error', '[ADMIN-STICKER-UPDATE] ❌ Sticker assignment email sending failed for ' . $student['email']);
                        }
                    } else {
                        log_message('error', '[ADMIN-STICKER-UPDATE] Student not found for ID: ' . $studentId);
                    }
                } catch (\Exception $e) {
                    log_message('error', '[ADMIN-STICKER-UPDATE] ❌ Exception sending sticker assignment email: ' . $e->getMessage());
                }
                
                // =====================================================
                // AUTO-SEND TO CASHIER after sticker assignment
                // This implements the optimized workflow:
                // User Submit > GSU Approve > QR Code > Admin Scan > 
                // Admin Assign Sticker > AUTO SEND TO CASHIER > 
                // Cashier Enter OR > User Upload Proof > GSU Full Approve
                // =====================================================
                try {
                    log_message('info', '[ADMIN-STICKER-UPDATE] AUTO-SENDING to cashier queue after sticker assignment');
                    
                    $cache = \Config\Services::cache();
                    
                    // Prepare queue data for cashier
                    $queueData = [
                        'id' => $vehiclePassId,
                        'application_number' => $applicationNumber,
                        'student_name' => $application['student_name'],
                        'student_id_number' => $application['student_id_number'],
                        'plate_number' => $application['plate_number'],
                        'vehicle_info' => trim(($application['vehicle_make'] ?? '') . ' ' . ($application['vehicle_model'] ?? '')),
                        'sticker_number' => $newStickerNumber,
                        'price' => $application['price'] ?? null,
                        'sent_at' => date('Y-m-d H:i:s'),
                        'sent_by' => 'admin_auto',
                        'type' => 'vehicle_pass'
                    ];
                    
                    // Store individual item with 24 hour expiry
                    $cache->save('cashier_queue_vp_' . $vehiclePassId, $queueData, 86400);
                    
                    // Update queue list
                    $queueList = $cache->get('cashier_vp_queue_list') ?? [];
                    if (!in_array($vehiclePassId, $queueList)) {
                        $queueList[] = $vehiclePassId;
                        $cache->save('cashier_vp_queue_list', $queueList, 86400);
                    }
                    
                    log_message('info', '[ADMIN-STICKER-UPDATE] ✅ Vehicle pass AUTO-SENT to cashier queue: ' . $applicationNumber);
                    
                } catch (\Exception $e) {
                    log_message('error', '[ADMIN-STICKER-UPDATE] ❌ Failed to auto-send to cashier: ' . $e->getMessage());
                    // Don't fail the sticker assignment if cashier queue fails
                }
            }

            // Determine sticker type from prefix
            $stickerTypeMap = [
                'STD' => 'Student',
                'EMP' => 'Employee',
                'VST' => 'Visitor'
            ];
            $stickerPrefix = explode('-', $newStickerNumber)[0] ?? '';
            $stickerType = $stickerTypeMap[$stickerPrefix] ?? 'Unknown';

            // Log successful sticker update
            log_message('info', "[ADMIN-STICKER-UPDATE] Admin ID $adminId " . (empty($oldStickerNumber) ? 'assigned' : 'updated') . 
                        " sticker number for application $applicationNumber from \"" . ($oldStickerNumber ?: 'Not Assigned') . 
                        "\" to \"$newStickerNumber\" (Type: $stickerType)");

            return $this->response->setJSON([
                'success' => true,
                'message' => empty($oldStickerNumber) 
                    ? 'Sticker number assigned successfully and sent to cashier for payment processing' 
                    : 'Sticker number updated successfully',
                'data' => [
                    'vehicle_pass_id' => $vehiclePassId,
                    'application_number' => $applicationNumber,
                    'applicant_type' => $applicantType,
                    'old_sticker_number' => $oldStickerNumber,
                    'new_sticker_number' => $newStickerNumber,
                    'sticker_type' => $stickerType,
                    'auto_generated' => $autoGenerate || empty($this->request->getPost('sticker_number')),
                    'sent_to_cashier' => empty($oldStickerNumber), // New sticker assignments are auto-sent
                    'updated_at' => $updateData['updated_at'],
                    'updated_by' => $adminId
                ]
            ]);

        } catch (\Exception $e) {
            log_message('error', '[ADMIN-STICKER-UPDATE] Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Internal server error: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }



    /**
     * Bulk update vehicle pass status
     */
    public function bulkUpdateStatus()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        try {
            $input = $this->request->getJSON(true);
            $applicationIds = $input['application_ids'] ?? [];
            $newStatus = $input['status'] ?? '';
            $adminId = $this->session->get('admin_id');

            if (empty($applicationIds) || empty($newStatus)) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Missing required fields: application_ids, status'
                ])->setStatusCode(400);
            }

            // Validate status
            $validStatuses = ['pending', 'approved', 'rejected', 'cancelled'];
            if (!in_array($newStatus, $validStatuses)) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Invalid status. Must be one of: ' . implode(', ', $validStatuses)
                ])->setStatusCode(400);
            }

            $results = [];
            $successCount = 0;
            $failureCount = 0;

            foreach ($applicationIds as $applicationId) {
                try {
                    // Get current application data
                    $application = $this->vehiclePassModel->find($applicationId);
                    if (!$application) {
                        $results[] = [
                            'application_id' => $applicationId,
                            'success' => false,
                            'error' => 'Application not found'
                        ];
                        $failureCount++;
                        continue;
                    }

                    // Update status
                    $updateData = [
                        'status' => $newStatus,
                        'updated_at' => date('Y-m-d H:i:s')
                    ];

                    // Add status-specific fields
                    if ($newStatus === 'approved') {
                        $updateData['approved_at'] = date('Y-m-d H:i:s');
                        $updateData['approved_by'] = $adminId;
                    } elseif ($newStatus === 'rejected') {
                        $updateData['rejected_at'] = date('Y-m-d H:i:s');
                        $updateData['rejected_by'] = $adminId;
                    } elseif ($newStatus === 'cancelled') {
                        $updateData['cancelled_at'] = date('Y-m-d H:i:s');
                    }

                    $updated = $this->vehiclePassModel->update($applicationId, $updateData);

                    if ($updated) {
                        $results[] = [
                            'application_id' => $applicationId,
                            'success' => true,
                            'message' => 'Status updated successfully'
                        ];
                        $successCount++;

                        // Create notification for student
                        try {
                            $notificationData = [
                                'student_id' => $application['student_id'],
                                'type' => 'vehicle_pass_status_update',
                                'title' => 'Vehicle Pass Status Updated',
                                'message' => "Your vehicle pass application ({$application['application_number']}) status has been updated to: " . ucfirst($newStatus),
                                'action_url' => '/student/vehicle-pass/view/' . $applicationId, // Store relative path only
                                'action_text' => 'View Application',
                                'is_read' => 0,
                                'created_at' => date('Y-m-d H:i:s'),
                                'updated_at' => date('Y-m-d H:i:s')
                            ];
                            
                            $this->notificationModel->insert($notificationData);
                        } catch (\Exception $e) {
                            log_message('error', '[BULK-STATUS-UPDATE] Failed to create notification: ' . $e->getMessage());
                        }
                    } else {
                        $results[] = [
                            'application_id' => $applicationId,
                            'success' => false,
                            'error' => 'Failed to update database'
                        ];
                        $failureCount++;
                    }
                } catch (\Exception $e) {
                    $results[] = [
                        'application_id' => $applicationId,
                        'success' => false,
                        'error' => 'Exception: ' . $e->getMessage()
                    ];
                    $failureCount++;
                }
            }

            return $this->response->setJSON([
                'success' => $successCount > 0,
                'message' => "Bulk update completed. Success: {$successCount}, Failed: {$failureCount}",
                'summary' => [
                    'total' => count($applicationIds),
                    'success' => $successCount,
                    'failed' => $failureCount
                ],
                'results' => $results
            ]);

        } catch (\Exception $e) {
            log_message('error', '[BULK-STATUS-UPDATE] Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Internal server error: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * View document in browser
     */
    public function viewDocument($applicationId, $documentType)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        log_message('info', '[ADMIN-VIEW-DOC] Request: App ID = ' . $applicationId . ', Doc Type = ' . $documentType);

        $application = $this->vehiclePassModel->find($applicationId);
        if (!$application) {
            log_message('error', '[ADMIN-VIEW-DOC] Application not found: ' . $applicationId);
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Application not found');
        }

        $validTypes = ['or_document', 'cr_document', 'id_document', 'student_id_scan'];
        if (!in_array($documentType, $validTypes)) {
            log_message('error', '[ADMIN-VIEW-DOC] Invalid document type: ' . $documentType);
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Invalid document type');
        }

        $filename = $application[$documentType];
        if (!$filename) {
            log_message('error', '[ADMIN-VIEW-DOC] Document filename is empty for type: ' . $documentType);
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Document not found');
        }

        $filePath = WRITEPATH . 'uploads/vehicle_pass_documents/' . $filename;
        log_message('info', '[ADMIN-VIEW-DOC] File path: ' . $filePath);
        
        if (!file_exists($filePath)) {
            log_message('error', '[ADMIN-VIEW-DOC] File not found at path: ' . $filePath);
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
        log_message('info', '[ADMIN-VIEW-DOC] MIME type: ' . $mimeType);

        // Set headers for inline viewing
        $this->response->setHeader('Content-Type', $mimeType);
        $this->response->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"');
        $this->response->setHeader('Content-Length', filesize($filePath));

        return $this->response->setBody(file_get_contents($filePath));
    }

    /**
     * Download document file
     */
    public function downloadDocument($applicationId, $documentType)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        log_message('info', '[ADMIN-DOWNLOAD-DOC] Request: App ID = ' . $applicationId . ', Doc Type = ' . $documentType);

        $application = $this->vehiclePassModel->find($applicationId);
        if (!$application) {
            log_message('error', '[ADMIN-DOWNLOAD-DOC] Application not found: ' . $applicationId);
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Application not found');
        }

        $validTypes = ['or_document', 'cr_document', 'id_document', 'student_id_scan'];
        if (!in_array($documentType, $validTypes)) {
            log_message('error', '[ADMIN-DOWNLOAD-DOC] Invalid document type: ' . $documentType);
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Invalid document type');
        }

        $filename = $application[$documentType];
        if (!$filename) {
            log_message('error', '[ADMIN-DOWNLOAD-DOC] Document filename is empty for type: ' . $documentType);
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Document not found');
        }

        $filePath = WRITEPATH . 'uploads/vehicle_pass_documents/' . $filename;
        
        if (!file_exists($filePath)) {
            log_message('error', '[ADMIN-DOWNLOAD-DOC] File not found at path: ' . $filePath);
            throw new \CodeIgniter\Exceptions\PageNotFoundException('File not found');
        }

        // Set headers for file download
        $this->response->setHeader('Content-Type', 'application/octet-stream');
        $this->response->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"');
        $this->response->setHeader('Content-Length', filesize($filePath));

        return $this->response->setBody(file_get_contents($filePath));
    }

    /**
     * Request edit consent from applicant
     */
    public function requestEditConsent($applicationId)
    {
        log_message('info', '[ADMIN-CONSENT-DEBUG] ========== REQUEST EDIT CONSENT STARTED ==========');
        log_message('info', '[ADMIN-CONSENT-DEBUG] Application ID: ' . $applicationId);
        
        $authCheck = $this->checkAuth();
        if ($authCheck) {
            log_message('error', '[ADMIN-CONSENT-DEBUG] Auth check failed');
            return $authCheck;
        }
        log_message('info', '[ADMIN-CONSENT-DEBUG] Auth check passed');

        // Get reason from JSON body (not form POST)
        try {
            $json = $this->request->getJSON();
            $reason = $json->reason ?? ''; // Make reason optional
            log_message('info', '[ADMIN-CONSENT-DEBUG] JSON object parsed successfully');
            log_message('info', '[ADMIN-CONSENT-DEBUG] Reason from JSON: ' . ($reason ?: 'EMPTY'));
        } catch (\Exception $e) {
            log_message('error', '[ADMIN-CONSENT-DEBUG] JSON parse error: ' . $e->getMessage());
            // Fallback to raw body parsing
            $rawBody = $this->request->getBody();
            log_message('info', '[ADMIN-CONSENT-DEBUG] Raw body: ' . $rawBody);
            $data = json_decode($rawBody, true);
            $reason = $data['reason'] ?? ''; // Make reason optional
        }
        
        log_message('info', '[ADMIN-CONSENT-DEBUG] Raw input: ' . $this->request->getBody());
        log_message('info', '[ADMIN-CONSENT-DEBUG] Reason validation passed (optional field)');

        $application = $this->vehiclePassModel->find($applicationId);
        log_message('info', '[ADMIN-CONSENT-DEBUG] Application lookup result: ' . ($application ? 'FOUND' : 'NOT FOUND'));
        
        if (!$application) {
            log_message('error', '[ADMIN-CONSENT-DEBUG] Application not found for ID: ' . $applicationId);
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Application not found'
            ]);
        }
        log_message('info', '[ADMIN-CONSENT-DEBUG] Application found: ' . $application['application_number']);
        log_message('info', '[ADMIN-CONSENT-DEBUG] Current consent status: ' . ($application['edit_consent_status'] ?: 'NULL'));
        log_message('info', '[ADMIN-CONSENT-DEBUG] Consent requested flag: ' . ($application['edit_consent_requested'] ? 'YES' : 'NO'));

        // Check if already has pending consent request
        if ($application['edit_consent_requested'] && $application['edit_consent_status'] === 'pending') {
            log_message('warning', '[ADMIN-CONSENT-DEBUG] Consent request already pending');
            return $this->response->setJSON([
                'success' => false,
                'message' => 'A consent request is already pending for this application'
            ]);
        }
        log_message('info', '[ADMIN-CONSENT-DEBUG] No pending consent request - proceeding');

        // Get admin info
        $adminId = $this->session->get('admin_id');
        $db = \Config\Database::connect();
        $admin = $db->table('admins')->where('id', $adminId)->get()->getRowArray();
        $adminName = $admin ? ($admin['full_name'] ?? $admin['name'] ?? 'Admin') : 'Admin';
        log_message('info', '[ADMIN-CONSENT-DEBUG] Admin name: ' . $adminName);

        // Update vehicle pass with consent request
        $updateData = [
            'edit_consent_requested' => 1,
            'edit_consent_requested_at' => date('Y-m-d H:i:s'),
            'edit_consent_reason' => $reason ?: null, // Allow empty reason
            'edit_consent_status' => 'pending',
            'edit_consent_requested_by_type' => 'admin',
            'edit_consent_requested_by_name' => $adminName
        ];
        log_message('info', '[ADMIN-CONSENT-DEBUG] Update data: ' . print_r($updateData, true));
        
        // Use query builder to avoid Model validation issues
        $updated = $db->table('vehicle_passes')
            ->where('id', $applicationId)
            ->update($updateData);
        log_message('info', '[ADMIN-CONSENT-DEBUG] Database update result: ' . ($updated ? 'SUCCESS' : 'FAILED'));

        if ($updated) {
            log_message('info', '[ADMIN-CONSENT-DEBUG] Creating notification for student ID: ' . $application['student_id']);
            
            // Send notification to student using direct notification creation
            $studentId = $application['student_id'];
            
            // Build notification message conditionally including reason
            $notificationMessage = "Admin ({$adminName}) has requested your consent to edit your vehicle pass sticker number.";
            if ($reason) {
                $notificationMessage .= " Reason: {$reason}";
            }
            
            try {
                $notificationResult = $this->notificationModel->createNotification(
                    $studentId,
                    'vehicle_pass_edit_consent_requested',
                    'Admin Request: Edit Consent for Sticker',
                    $notificationMessage,
                    [
                        'vehicle_pass_id' => $applicationId,
                        'application_number' => $application['application_number'],
                        'reason' => $reason ?: null,
                        'requester' => $adminName,
                        'requester_type' => 'Admin'
                    ],
                    base_url('student/vehicle-pass/view/' . $applicationId), // actionUrl - 6th parameter
                    'Respond to Request' // actionText - 7th parameter
                );
                log_message('info', '[ADMIN-CONSENT-DEBUG] Notification creation result: ' . json_encode($notificationResult));
            } catch (\Exception $e) {
                log_message('error', '[ADMIN-CONSENT-DEBUG] Notification exception: ' . $e->getMessage());
                log_message('error', '[ADMIN-CONSENT-DEBUG] Notification exception trace: ' . $e->getTraceAsString());
            }

            // Send email notification
            try {
                log_message('info', '[ADMIN-CONSENT-DEBUG] Sending email notification');
                
                // Get student email
                $student = $db->table('student_profiles sp')
                    ->select('sp.name, sa.email')
                    ->join('students_auth sa', 'sa.id = sp.student_id')
                    ->where('sp.student_id', $studentId)
                    ->get()
                    ->getRowArray();
                
                if ($student && !empty($student['email'])) {
                    $vehiclePassEmailService = new \App\Services\VehiclePassEmailService();
                    $emailSent = $vehiclePassEmailService->sendEditConsentRequestEmail(
                        $student['email'],
                        $student['name'],
                        $application,
                        $adminName,
                        'Admin',
                        $reason
                    );
                    
                    if ($emailSent) {
                        log_message('info', "[ADMIN-CONSENT-DEBUG] Email sent successfully to: {$student['email']}");
                    } else {
                        log_message('error', "[ADMIN-CONSENT-DEBUG] Email sending failed for: {$student['email']}");
                    }
                } else {
                    log_message('error', '[ADMIN-CONSENT-DEBUG] Student email not found');
                }
            } catch (\Exception $e) {
                log_message('error', '[ADMIN-CONSENT-DEBUG] Email exception: ' . $e->getMessage());
                log_message('error', '[ADMIN-CONSENT-DEBUG] Email exception trace: ' . $e->getTraceAsString());
            }

            // Log activity
            log_message('info', "[ADMIN-CONSENT-REQUEST] Admin '{$adminName}' (#" . $this->session->get('admin_id') . ") requested edit consent for application #{$applicationId}");
            log_message('info', '[ADMIN-CONSENT-DEBUG] ========== REQUEST SUCCESSFUL ==========');

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Consent request sent to applicant successfully'
            ]);
        }

        log_message('error', '[ADMIN-CONSENT-DEBUG] Database update failed - returning error');
        log_message('error', '[ADMIN-CONSENT-DEBUG] ========== REQUEST FAILED ==========');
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
     * Check Admin authentication
     */
    private function checkAuth()
    {
        $adminId = $this->session->get('admin_id');
        $adminLoggedIn = $this->session->get('admin_logged_in');

        if (!$adminId || !$adminLoggedIn) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Unauthorized access',
                'redirect' => base_url('admin/login')
            ])->setStatusCode(401);
        }

        return null;
    }

    /**
     * Sticker Transfer Requests Management Page
     */
    public function transferRequests()
    {
        if (!$this->session->get('admin_logged_in')) {
            return redirect()->to('/admin/login');
        }

        $data = [
            'title' => 'Sticker Transfer Requests',
            'page_title' => 'Sticker Transfer Requests'
        ];

        return view('admin/vehicle_passes/transfer_requests', $data);
    }

    /**
     * Get transfer requests data (AJAX) - for DataTables
     */
    public function getTransferData()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        $status = $this->request->getGet('status');
        $type = $this->request->getGet('type');

        $transfers = $this->transferModel->getAllTransfers($status, $type);

        return $this->response->setJSON([
            'success' => true,
            'data' => $transfers
        ]);
    }

    /**
     * View transfer request details (AJAX)
     */
    public function viewTransfer($transferId)
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        $transfer = $this->transferModel->getTransferDetails($transferId);

        if (!$transfer) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Transfer request not found'
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'transfer' => $transfer
        ]);
    }

    /**
     * Approve sticker transfer
     */
    public function approveTransfer()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        $transferId = $this->request->getPost('transfer_id');
        $adminNotes = $this->request->getPost('admin_notes');
        $adminId = $this->session->get('admin_id');

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            // Get transfer details
            $transfer = $this->transferModel->find($transferId);

            if (!$transfer) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Transfer request not found'
                ]);
            }

            if ($transfer['status'] != 'pending') {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Transfer request has already been processed'
                ]);
            }

            // Get vehicle passes
            $fromVehiclePass = $this->vehiclePassModel->find($transfer['from_vehicle_pass_id']);
            $toVehiclePass = $this->vehiclePassModel->find($transfer['to_vehicle_pass_id']);

            if (!$fromVehiclePass || !$toVehiclePass) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'One or both vehicle passes not found'
                ]);
            }

            // Verify sticker is still on source vehicle
            if ($fromVehiclePass['sticker_number'] != $transfer['sticker_number']) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Sticker is no longer assigned to the source vehicle'
                ]);
            }

            // Verify target vehicle doesn't have a sticker
            if (!empty($toVehiclePass['sticker_number'])) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Target vehicle already has a sticker assigned'
                ]);
            }

            // Perform the transfer
            // Remove sticker from source vehicle
            $this->vehiclePassModel->update($transfer['from_vehicle_pass_id'], [
                'sticker_number' => null,
                'sticker_assigned_at' => null,
                'sticker_assigned_by' => null
            ]);

            // Assign sticker to target vehicle
            $this->vehiclePassModel->update($transfer['to_vehicle_pass_id'], [
                'sticker_number' => $transfer['sticker_number'],
                'sticker_assigned_at' => date('Y-m-d H:i:s'),
                'sticker_assigned_by' => $adminId
            ]);

            // Update transfer request status
            $this->transferModel->update($transferId, [
                'status' => 'approved',
                'reviewed_by' => $adminId,
                'reviewed_at' => date('Y-m-d H:i:s'),
                'admin_notes' => $adminNotes
            ]);

            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Database transaction failed'
                ]);
            }

            log_message('info', "[TRANSFER-APPROVED] Transfer #{$transfer['transfer_number']} approved by admin {$adminId}. Sticker {$transfer['sticker_number']} transferred from vehicle pass {$transfer['from_vehicle_pass_id']} to {$transfer['to_vehicle_pass_id']}");

            // TODO: Send notification to student

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Sticker transfer approved successfully'
            ]);

        } catch (\Exception $e) {
            $db->transRollback();
            log_message('error', '[TRANSFER-APPROVE] Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred while approving the transfer: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Reject sticker transfer
     */
    public function rejectTransfer()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        $transferId = $this->request->getPost('transfer_id');
        $rejectionReason = $this->request->getPost('rejection_reason');
        $adminNotes = $this->request->getPost('admin_notes');
        $adminId = $this->session->get('admin_id');

        try {
            $transfer = $this->transferModel->find($transferId);

            if (!$transfer) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Transfer request not found'
                ]);
            }

            if ($transfer['status'] != 'pending') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Transfer request has already been processed'
                ]);
            }

            $this->transferModel->update($transferId, [
                'status' => 'rejected',
                'reviewed_by' => $adminId,
                'reviewed_at' => date('Y-m-d H:i:s'),
                'rejection_reason' => $rejectionReason,
                'admin_notes' => $adminNotes
            ]);

            log_message('info', "[TRANSFER-REJECTED] Transfer #{$transfer['transfer_number']} rejected by admin {$adminId}. Reason: {$rejectionReason}");

            // TODO: Send notification to student

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Transfer request rejected'
            ]);

        } catch (\Exception $e) {
            log_message('error', '[TRANSFER-REJECT] Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred while rejecting the transfer: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Lookup vehicle pass application by application number (for QR scanner)
     * 
     * @return \CodeIgniter\HTTP\Response
     */
    public function lookupApplication()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        try {
            // Get application number from POST or GET
            $jsonData = $this->request->getJSON(true);
            $applicationNumber = $this->request->getPost('application_number') 
                              ?? $this->request->getGet('application_number')
                              ?? (is_array($jsonData) && isset($jsonData['application_number']) ? $jsonData['application_number'] : null);

            if (!$applicationNumber) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Application number is required'
                ])->setStatusCode(400);
            }

            log_message('info', '[VEHICLE-PASS-LOOKUP] Looking up application: ' . $applicationNumber);

            // Get comprehensive application details with joins
            $application = $this->vehiclePassModel
                ->select('vehicle_passes.*, 
                    student_profiles.name as student_name,
                    student_profiles.student_id_number,
                    student_profiles.college,
                    student_profiles.program,
                    student_profiles.phone as student_phone,
                    student_profiles.address as student_address,
                    student_profiles.photo,
                    student_profiles.google_photo,
                    student_profiles.profile_photo,
                    students_auth.email as student_email,
                    approved_admin.username as approved_by_name,
                    reviewed_admin.username as reviewed_by_name,
                    sticker_admin.username as sticker_assigned_by_name,
                    verified_admin.username as verified_by_name')
                ->join('student_profiles', 'student_profiles.student_id = vehicle_passes.student_id', 'left')
                ->join('students_auth', 'students_auth.id = vehicle_passes.student_id', 'left')
                ->join('admins as approved_admin', 'approved_admin.id = vehicle_passes.approved_by', 'left')
                ->join('admins as reviewed_admin', 'reviewed_admin.id = vehicle_passes.reviewed_by', 'left')
                ->join('admins as sticker_admin', 'sticker_admin.id = vehicle_passes.sticker_assigned_by', 'left')
                ->join('admins as verified_admin', 'verified_admin.id = vehicle_passes.sticker_placement_verified_by', 'left')
                ->where('vehicle_passes.application_number', $applicationNumber)
                ->first();

            if (!$application) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Application not found',
                    'application_number' => $applicationNumber
                ])->setStatusCode(404);
            }

            // ========== CHECK QR CODE EXPIRATION ==========
            // If QR code has expired, automatically update status to expired/cancelled
            $isExpired = false;
            $expirationMessage = '';
            
            if ($application['qr_expires_at']) {
                $expirationDate = strtotime($application['qr_expires_at']);
                $currentDate = time();
                
                if ($currentDate > $expirationDate) {
                    $isExpired = true;
                    $daysPastExpiration = floor(($currentDate - $expirationDate) / 86400);
                    
                    log_message('warning', '[VEHICLE-PASS-LOOKUP] QR CODE EXPIRED for application ' . $applicationNumber . ' - expired ' . $daysPastExpiration . ' days ago');
                    
                    // Auto-update status to cancelled if still in partially_approved stage
                    if ($application['status'] === 'approved' && $application['approval_stage'] === 'partially_approved') {
                        $this->vehiclePassModel->update($application['id'], [
                            'status' => 'cancelled',
                            'approval_stage' => 'cancelled',
                            'remarks' => 'Automatically cancelled due to non-payment within 7 days of approval (detected during QR scan)',
                            'cancelled_at' => date('Y-m-d H:i:s'),
                            'updated_at' => date('Y-m-d H:i:s')
                        ]);
                        
                        $application['status'] = 'cancelled';
                        $application['approval_stage'] = 'cancelled';
                        
                        log_message('info', '[VEHICLE-PASS-LOOKUP] Application ' . $applicationNumber . ' automatically cancelled due to QR expiration');
                        
                        // Send notification to student
                        try {
                            $db = \Config\Database::connect();
                            $db->table('notifications')->insert([
                                'student_id' => $application['student_id'],
                                'admin_id' => null,
                                'related_id' => $application['id'],
                                'type' => 'vehicle_pass_update',
                                'title' => 'Vehicle Pass Cancelled',
                                'message' => "Your vehicle pass application #{$application['application_number']} has been automatically cancelled because payment was not completed within 7 days of approval.",
                                'data' => json_encode([
                                    'application_id' => $application['id'],
                                    'application_number' => $application['application_number'],
                                    'cancellation_reason' => 'Payment not completed within 7 days',
                                    'cancelled_at' => date('Y-m-d H:i:s')
                                ]),
                                'action_url' => '/student/vehicle-pass/view/' . $application['id'],
                                'action_text' => 'View Details',
                                'is_read' => 0,
                                'created_at' => date('Y-m-d H:i:s')
                            ]);
                        } catch (\Exception $e) {
                            log_message('error', '[VEHICLE-PASS-LOOKUP] Failed to send cancellation notification: ' . $e->getMessage());
                        }
                        
                        $expirationMessage = 'This vehicle pass application has been CANCELLED due to non-payment within 7 days. QR code expired ' . $daysPastExpiration . ' days ago.';
                    } else {
                        $expirationMessage = 'This QR code has EXPIRED ' . $daysPastExpiration . ' days ago on ' . date('F j, Y \a\t g:i A', $expirationDate);
                    }
                }
            }

            // Add document URLs
            $application['id_document_url'] = $application['id_document'] 
                ? base_url('admin/vehicle-passes/view-document/' . $application['id'] . '/id_document') 
                : null;
            $application['or_document_url'] = $application['or_document'] 
                ? base_url('admin/vehicle-passes/view-document/' . $application['id'] . '/or_document') 
                : null;
            $application['cr_document_url'] = $application['cr_document'] 
                ? base_url('admin/vehicle-passes/view-document/' . $application['id'] . '/cr_document') 
                : null;
            $application['student_id_scan_url'] = $application['student_id_scan'] 
                ? base_url('admin/vehicle-passes/view-document/' . $application['id'] . '/student_id_scan') 
                : null;
            $application['qr_code_url'] = $application['qr_code'] 
                ? base_url($application['qr_code']) 
                : null;

            // Format dates for display
            $application['formatted_created_at'] = date('F j, Y \a\t g:i A', strtotime($application['created_at']));
            if ($application['approved_at']) {
                $application['formatted_approved_at'] = date('F j, Y \a\t g:i A', strtotime($application['approved_at']));
            }
            if ($application['reviewed_at']) {
                $application['formatted_reviewed_at'] = date('F j, Y \a\t g:i A', strtotime($application['reviewed_at']));
            }
            if ($application['sticker_assigned_at']) {
                $application['formatted_sticker_assigned_at'] = date('F j, Y \a\t g:i A', strtotime($application['sticker_assigned_at']));
            }
            if ($application['qr_expires_at']) {
                $application['formatted_qr_expires_at'] = date('F j, Y \a\t g:i A', strtotime($application['qr_expires_at']));
            }
            if ($application['payment_completed_at']) {
                $application['formatted_payment_completed_at'] = date('F j, Y \a\t g:i A', strtotime($application['payment_completed_at']));
            }

            log_message('info', '[VEHICLE-PASS-LOOKUP] Application found: ' . $applicationNumber);

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Application found',
                'application' => $application,
                'is_expired' => $isExpired,
                'expiration_message' => $expirationMessage,
                'qr_expires_at' => $application['qr_expires_at'],
                'formatted_qr_expires_at' => $application['formatted_qr_expires_at'] ?? null
            ]);

        } catch (\Exception $e) {
            log_message('error', '[VEHICLE-PASS-LOOKUP] Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to lookup application: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }


    /**
     * Send vehicle pass to cashier for payment processing
     */
    public function sendToCashier()
    {
        $authCheck = $this->checkAuth();
        if ($authCheck) return $authCheck;

        try {
            $applicationId = $this->request->getJSON()->application_id ?? null;

            if (!$applicationId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Application ID is required'
                ])->setStatusCode(400);
            }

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

            log_message('info', '[ADMIN-VP] Vehicle pass sent to cashier: ' . $application['application_number']);

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Vehicle pass sent to cashier successfully'
            ]);

        } catch (\Exception $e) {
            log_message('error', '[ADMIN-VP] Send to cashier error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to send to cashier: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }
}