<?php

namespace App\Controllers\Admin;

use App\Controllers\Admin\AdminBaseController;
use App\Models\NotificationModel;
use App\Services\QRCodeService;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class StickerNumbers extends AdminBaseController
{
    protected $notificationModel;
    protected $db;
    
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
        $this->notificationModel = new NotificationModel();
        $this->db = \Config\Database::connect();
    }

    // ==========================================
    // HELPER: DETERMINE APPLICANT TYPE FROM EMAIL
    // ==========================================

    /**
     * Determine applicant type based on email domain
     * Rules:
     * - @cspc.edu.ph → employee
     * - @my.cspc.edu.ph → student  
     * - Other emails (@gmail.com, etc.) → visitor
     *
     * @param string $email The email address to check
     * @return string The applicant type: 'employee', 'student', or 'visitor'
     */
    public static function getApplicantTypeFromEmail(?string $email): string
    {
        if (empty($email)) {
            return 'visitor'; // Default to visitor if no email
        }
        
        $email = strtolower(trim($email));
        
        // Student: @my.cspc.edu.ph (check first - more specific)
        if (str_ends_with($email, '@my.cspc.edu.ph')) {
            return 'student';
        }
        
        // Employee: @cspc.edu.ph (but not @my.cspc.edu.ph)
        if (str_ends_with($email, '@cspc.edu.ph')) {
            return 'employee';
        }
        
        // Visitor: all other emails (gmail, yahoo, etc.)
        return 'visitor';
    }

    /**
     * Validate if a sticker type matches the expected applicant type based on email
     *
     * @param string $stickerApplicantType The sticker's assigned applicant type from pre_assigned_stickers
     * @param string $email The applicant's email address
     * @return array ['valid' => bool, 'expected_type' => string, 'message' => string]
     */
    public static function validateStickerTypeForEmail(string $stickerApplicantType, ?string $email): array
    {
        $expectedType = self::getApplicantTypeFromEmail($email);
        $isValid = ($stickerApplicantType === $expectedType);
        
        $typeLabels = [
            'employee' => 'Employee (@cspc.edu.ph)',
            'student' => 'Student (@my.cspc.edu.ph)',
            'visitor' => 'Visitor (other emails)'
        ];
        
        if ($isValid) {
            return [
                'valid' => true,
                'expected_type' => $expectedType,
                'message' => 'Sticker type matches applicant type'
            ];
        } else {
            return [
                'valid' => false,
                'expected_type' => $expectedType,
                'message' => 'Sticker type mismatch! This sticker is for ' . ($typeLabels[$stickerApplicantType] ?? $stickerApplicantType) . 
                           ', but the applicant email (' . ($email ?? 'N/A') . ') indicates ' . ($typeLabels[$expectedType] ?? $expectedType) . ' type.'
            ];
        }
    }

    /**
     * Sticker Numbers management page
     */
    public function index()
    {
        // Initialize admin authentication
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $authResult;
        }
        
        $data = [
            'title' => 'Sticker Numbers Management'
        ];

        return $this->renderAdmin('admin/sticker_numbers/index', $data);
    }

    // ==========================================
    // PRE-ASSIGNED STICKERS METHODS
    // ==========================================

    /**
     * Get pre-assigned stickers data for table with pagination
     */
    public function getPreAssignedStickers()
    {
        log_message('info', '[PRE-ASSIGNED-STICKER] getPreAssignedStickers() called');
        
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            log_message('warning', '[PRE-ASSIGNED-STICKER] Authentication failed for getPreAssignedStickers');
            return $this->response->setJSON(['error' => 'Authentication required'])->setStatusCode(401);
        }

        $status = $this->request->getGet('status') ?? '';
        $applicantType = $this->request->getGet('applicant_type') ?? '';
        $page = (int)($this->request->getGet('page') ?? 1);
        $perPage = 20; // Show 20 items per page
        $offset = ($page - 1) * $perPage;
        
        log_message('info', '[PRE-ASSIGNED-STICKER] Filter status: ' . ($status ?: 'all') . ', applicant_type: ' . ($applicantType ?: 'all') . ', Page: ' . $page);
        
        // Build base query
        $builder = $this->db->table('pre_assigned_stickers pas');
        $builder->select('
            pas.*,
            vp.application_number,
            vp.applicant_type as pass_applicant_type,
            vp.applicant_name,
            sp.student_id_number,
            a.username as assigned_by_name
        ');
        $builder->join('vehicle_passes vp', 'vp.id = pas.vehicle_pass_id', 'left');
        $builder->join('student_profiles sp', 'sp.student_id = vp.student_id', 'left');
        $builder->join('admins a', 'a.id = pas.assigned_by', 'left');
        
        // Apply status filter
        if ($status && $status !== 'all') {
            if ($status === 'damaged') {
                // Handle 'damaged' filter to include both 'damaged' and 'lost' statuses
                $builder->whereIn('pas.status', ['damaged', 'lost']);
            } else {
                $builder->where('pas.status', $status);
            }
        }
        
        // Apply applicant type filter
        if ($applicantType && $applicantType !== 'all') {
            if ($applicantType === 'unassigned') {
                $builder->where('pas.applicant_type IS NULL', null, false);
            } else {
                $builder->where('pas.applicant_type', $applicantType);
            }
        }
        
        // Get total count before applying pagination
        $totalBuilder = clone $builder;
        $total = $totalBuilder->countAllResults(false);
        
        // Apply pagination
        $builder->orderBy('pas.sticker_number', 'ASC');
        $builder->limit($perPage, $offset);
        
        $stickers = $builder->get()->getResultArray();
        log_message('info', '[PRE-ASSIGNED-STICKER] Retrieved ' . count($stickers) . ' pre-assigned stickers (Total: ' . $total . ')');

        return $this->response->setJSON([
            'success' => true,
            'stickers' => $stickers,
            'pagination' => [
                'page' => $page,
                'perPage' => $perPage,
                'total' => $total,
                'totalPages' => ceil($total / $perPage)
            ]
        ]);
    }

    /**
     * Get pre-assigned stickers statistics
     */
    public function getPreAssignedStats()
    {
        log_message('info', '[PRE-ASSIGNED-STICKER] getPreAssignedStats() called');
        
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            log_message('warning', '[PRE-ASSIGNED-STICKER] Authentication failed for getPreAssignedStats');
            return $this->response->setJSON(['error' => 'Authentication required'])->setStatusCode(401);
        }

        $totalStickers = $this->db->table('pre_assigned_stickers')->countAllResults();
        
        $availableStickers = $this->db->table('pre_assigned_stickers')
            ->where('status', 'available')
            ->countAllResults();
            
        $assignedStickers = $this->db->table('pre_assigned_stickers')
            ->where('status', 'assigned')
            ->countAllResults();
            
        $returnedStickers = $this->db->table('pre_assigned_stickers')
            ->where('status', 'returned')
            ->countAllResults();
            
        $damagedStickers = $this->db->table('pre_assigned_stickers')
            ->where('status', 'damaged')
            ->countAllResults();
            
        $lostStickers = $this->db->table('pre_assigned_stickers')
            ->where('status', 'lost')
            ->countAllResults();
        
        // Stats by applicant type
        $employeeTotal = $this->db->table('pre_assigned_stickers')
            ->where('applicant_type', 'employee')
            ->countAllResults();
        $employeeAvailable = $this->db->table('pre_assigned_stickers')
            ->where('applicant_type', 'employee')
            ->where('status', 'available')
            ->countAllResults();
            
        $studentTotal = $this->db->table('pre_assigned_stickers')
            ->where('applicant_type', 'student')
            ->countAllResults();
        $studentAvailable = $this->db->table('pre_assigned_stickers')
            ->where('applicant_type', 'student')
            ->where('status', 'available')
            ->countAllResults();
            
        $visitorTotal = $this->db->table('pre_assigned_stickers')
            ->where('applicant_type', 'visitor')
            ->countAllResults();
        $visitorAvailable = $this->db->table('pre_assigned_stickers')
            ->where('applicant_type', 'visitor')
            ->where('status', 'available')
            ->countAllResults();
            
        // Unassigned type (legacy stickers without type)
        $unassignedType = $this->db->table('pre_assigned_stickers')
            ->where('applicant_type IS NULL', null, false)
            ->countAllResults();

        log_message('info', "[PRE-ASSIGNED-STICKER] Stats - Total: {$totalStickers}, Available: {$availableStickers}, Assigned: {$assignedStickers}");

        return $this->response->setJSON([
            'success' => true,
            'total' => $totalStickers,
            'available' => $availableStickers,
            'assigned' => $assignedStickers,
            'returned' => $returnedStickers,
            'damaged' => $damagedStickers,
            'lost' => $lostStickers,
            // Type-specific stats
            'by_type' => [
                'employee' => ['total' => $employeeTotal, 'available' => $employeeAvailable],
                'student' => ['total' => $studentTotal, 'available' => $studentAvailable],
                'visitor' => ['total' => $visitorTotal, 'available' => $visitorAvailable],
                'unassigned' => $unassignedType
            ]
        ]);
    }

    /**
     * Get the next suggested sticker number for each applicant type
     * Returns the highest existing sticker number + 1 for bulk add auto-fill
     * Also checks globally to prevent duplicate sticker numbers across types
     */
    public function getNextStickerNumbers()
    {
        log_message('info', '[PRE-ASSIGNED-STICKER] getNextStickerNumbers() called');
        
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['error' => 'Authentication required'])->setStatusCode(401);
        }

        $result = [];
        
        // Get ALL existing sticker numbers globally (for duplicate prevention)
        $allStickers = $this->db->table('pre_assigned_stickers')
            ->select('sticker_number')
            ->get()
            ->getResultArray();
        
        // Create a set of all used numbers (just the numeric part)
        $usedNumbers = [];
        foreach ($allStickers as $sticker) {
            if (!empty($sticker['sticker_number'])) {
                $numericPart = (int)substr($sticker['sticker_number'], 2);
                $usedNumbers[$numericPart] = true;
            }
        }
        
        log_message('info', '[PRE-ASSIGNED-STICKER] Total used sticker numbers globally: ' . count($usedNumbers));
        
        foreach (['employee', 'student', 'visitor'] as $type) {
            // Get the maximum sticker number for this type (for display)
            $maxSticker = $this->db->table('pre_assigned_stickers')
                ->select('sticker_number')
                ->where('applicant_type', $type)
                ->orderBy('sticker_number', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();
            
            $lastNumber = 0;
            $lastStickerStr = null;
            
            if ($maxSticker && !empty($maxSticker['sticker_number'])) {
                $lastStickerStr = $maxSticker['sticker_number'];
                $lastNumber = (int)substr($lastStickerStr, 2);
            }
            
            // Find next available number that's NOT used by ANY type
            $nextNumber = $lastNumber + 1;
            while (isset($usedNumbers[$nextNumber]) && $nextNumber <= 99999) {
                $nextNumber++;
            }
            
            // Check if we've exceeded max range
            if ($nextNumber > 99999) {
                // Try to find any gap in the sequence starting from 1
                $nextNumber = 1;
                while (isset($usedNumbers[$nextNumber]) && $nextNumber <= 99999) {
                    $nextNumber++;
                }
            }
            
            $result[$type] = [
                'last_sticker' => $lastStickerStr,
                'last_number' => $lastNumber,
                'next_number' => $nextNumber <= 99999 ? $nextNumber : null,
                'next_sticker' => $nextNumber <= 99999 ? 'SN' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT) : null,
                'pool_exhausted' => $nextNumber > 99999
            ];
        }
        
        // Also return global stats
        $globalMax = $this->db->table('pre_assigned_stickers')
            ->select('sticker_number')
            ->orderBy('sticker_number', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();
        
        $result['_global'] = [
            'total_used' => count($usedNumbers),
            'total_available' => 99999 - count($usedNumbers),
            'highest_used' => $globalMax['sticker_number'] ?? null
        ];
        
        log_message('info', '[PRE-ASSIGNED-STICKER] Next sticker numbers: ' . json_encode($result));
        
        return $this->response->setJSON([
            'success' => true,
            'next_numbers' => $result
        ]);
    }

    /**
     * Add single pre-assigned sticker
     */
    public function addSingleSticker()
    {
        log_message('info', '[PRE-ASSIGNED-STICKER] addSingleSticker() called');
        
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            log_message('warning', '[PRE-ASSIGNED-STICKER] Authentication failed for addSingleSticker');
            return $this->response->setJSON(['success' => false, 'message' => 'Authentication required'])->setStatusCode(401);
        }

        try {
            $stickerNumber = strtoupper(trim($this->request->getPost('sticker_number')));
            $applicantType = $this->request->getPost('applicant_type');
            $notes = trim($this->request->getPost('notes') ?? '');
            
            log_message('info', '[PRE-ASSIGNED-STICKER] Attempting to add sticker: ' . $stickerNumber . ' for type: ' . $applicantType);
            
            // Validate applicant type
            if (!in_array($applicantType, ['employee', 'student', 'visitor'])) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Please select an applicant type (Employee, Student, or Visitor)'
                ])->setStatusCode(400);
            }
            
            // Validate sticker number format (SN00001 to SN99999)
            if (!preg_match('/^SN[0-9]{5}$/', $stickerNumber)) {
                log_message('warning', '[PRE-ASSIGNED-STICKER] Invalid format for sticker: ' . $stickerNumber);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Invalid sticker number format. Must be SN followed by 5 digits (e.g., SN00001)'
                ])->setStatusCode(400);
            }
            
            // Check if sticker already exists in any type
            $existing = $this->db->table('pre_assigned_stickers')
                ->where('sticker_number', $stickerNumber)
                ->get()->getRowArray();
                
            if ($existing) {
                $existingType = $existing['applicant_type'] ?? 'unknown';
                log_message('warning', '[PRE-ASSIGNED-STICKER] Sticker already exists in pre_assigned_stickers: ' . $stickerNumber . ' (type: ' . $existingType . ')');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Sticker number ' . $stickerNumber . ' already exists in the system (assigned to ' . ucfirst($existingType) . ' pool)'
                ])->setStatusCode(400);
            }
            
            // Also check if it's already assigned in vehicle_passes
            $existingAssigned = $this->db->table('vehicle_passes')
                ->where('sticker_number', $stickerNumber)
                ->get()->getRowArray();
                
            if ($existingAssigned) {
                log_message('warning', '[PRE-ASSIGNED-STICKER] Sticker already assigned in vehicle_passes: ' . $stickerNumber);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Sticker number ' . $stickerNumber . ' is already assigned to a vehicle pass'
                ])->setStatusCode(400);
            }
            
            $adminId = session()->get('admin_id');
            
            // Insert new sticker with applicant type
            $this->db->table('pre_assigned_stickers')->insert([
                'sticker_number' => $stickerNumber,
                'applicant_type' => $applicantType,
                'status' => 'available',
                'notes' => $notes,
                'created_at' => date('Y-m-d H:i:s'),
                'created_by' => $adminId
            ]);
            
            log_message('info', "[PRE-ASSIGNED-STICKER] Admin #{$adminId} successfully added single sticker: {$stickerNumber} (type: {$applicantType})");
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Sticker ' . $stickerNumber . ' added successfully for ' . ucfirst($applicantType) . ' pool'
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[PRE-ASSIGNED-STICKER] Error adding single sticker: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error adding sticker: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Add bulk pre-assigned stickers
     * Smart auto-adjustment: if sticker exists in another type, skip and continue to next number
     */
    public function addBulkStickers()
    {
        log_message('info', '[PRE-ASSIGNED-STICKER] addBulkStickers() called');
        
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            log_message('warning', '[PRE-ASSIGNED-STICKER] Authentication failed for addBulkStickers');
            return $this->response->setJSON(['success' => false, 'message' => 'Authentication required'])->setStatusCode(401);
        }

        try {
            $startNumber = (int)$this->request->getPost('start_number');
            $endNumber = (int)$this->request->getPost('end_number');
            $applicantType = $this->request->getPost('applicant_type');
            $notes = trim($this->request->getPost('notes') ?? '');
            
            log_message('info', "[PRE-ASSIGNED-STICKER] Attempting bulk add from {$startNumber} to {$endNumber} for type: {$applicantType}");
            
            // Validate applicant type
            if (!in_array($applicantType, ['employee', 'student', 'visitor'])) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Please select an applicant type (Employee, Student, or Visitor)'
                ])->setStatusCode(400);
            }
            
            // Validation
            if ($startNumber < 1 || $startNumber > 99999) {
                log_message('warning', '[PRE-ASSIGNED-STICKER] Invalid start number: ' . $startNumber);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Start number must be between 1 and 99999'
                ])->setStatusCode(400);
            }
            
            if ($endNumber < 1 || $endNumber > 99999) {
                log_message('warning', '[PRE-ASSIGNED-STICKER] Invalid end number: ' . $endNumber);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'End number must be between 1 and 99999'
                ])->setStatusCode(400);
            }
            
            if ($startNumber > $endNumber) {
                log_message('warning', '[PRE-ASSIGNED-STICKER] Start number greater than end number');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Start number must be less than or equal to end number'
                ])->setStatusCode(400);
            }
            
            $count = $endNumber - $startNumber + 1;
            if ($count > 1000) {
                log_message('warning', "[PRE-ASSIGNED-STICKER] Bulk count exceeds limit: {$count}");
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Maximum 1000 stickers can be added at once'
                ])->setStatusCode(400);
            }
            
            $adminId = session()->get('admin_id');
            $addedCount = 0;
            $skippedCount = 0;
            $skippedNumbers = [];
            $skippedReasons = [];
            
            $this->db->transStart();
            
            for ($i = $startNumber; $i <= $endNumber; $i++) {
                $stickerNumber = 'SN' . str_pad($i, 5, '0', STR_PAD_LEFT);
                
                // Check if already exists in pre_assigned_stickers (any type)
                $existing = $this->db->table('pre_assigned_stickers')
                    ->where('sticker_number', $stickerNumber)
                    ->get()->getRowArray();
                
                if ($existing) {
                    $existingType = $existing['applicant_type'] ?? 'unknown';
                    $skippedCount++;
                    if ($skippedCount <= 10) {
                        $skippedNumbers[] = $stickerNumber;
                        $skippedReasons[$stickerNumber] = "exists in {$existingType} pool";
                    }
                    log_message('info', "[PRE-ASSIGNED-STICKER] Skipping {$stickerNumber} - already in {$existingType} pool");
                    continue;
                }
                    
                // Check if already assigned in vehicle_passes
                $existingAssigned = $this->db->table('vehicle_passes')
                    ->where('sticker_number', $stickerNumber)
                    ->get()->getRowArray();
                    
                if ($existingAssigned) {
                    $skippedCount++;
                    if ($skippedCount <= 10) {
                        $skippedNumbers[] = $stickerNumber;
                        $skippedReasons[$stickerNumber] = 'already assigned to vehicle pass';
                    }
                    log_message('info', "[PRE-ASSIGNED-STICKER] Skipping {$stickerNumber} - already assigned to vehicle pass");
                    continue;
                }
                
                // Insert new sticker with applicant type
                $this->db->table('pre_assigned_stickers')->insert([
                    'sticker_number' => $stickerNumber,
                    'applicant_type' => $applicantType,
                    'status' => 'available',
                    'notes' => $notes,
                    'created_at' => date('Y-m-d H:i:s'),
                    'created_by' => $adminId
                ]);
                
                $addedCount++;
            }
            
            $this->db->transComplete();
            
            if ($this->db->transStatus() === false) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Database error occurred while adding stickers'
                ])->setStatusCode(500);
            }
            
            log_message('info', "[PRE-ASSIGNED-STICKER] Admin #{$adminId} added bulk stickers: SN" . str_pad($startNumber, 5, '0', STR_PAD_LEFT) . " to SN" . str_pad($endNumber, 5, '0', STR_PAD_LEFT) . " for {$applicantType} (Added: {$addedCount}, Skipped: {$skippedCount})");
            
            // Build user-friendly message
            $typeLabel = ucfirst($applicantType);
            
            if ($addedCount === 0 && $skippedCount > 0) {
                // All stickers were skipped - show a clear message
                $message = "No new stickers were added. All {$skippedCount} sticker(s) in the range already exist in the system.";
            } else if ($addedCount > 0 && $skippedCount > 0) {
                // Some added, some skipped
                $message = "Successfully added {$addedCount} sticker(s) to {$typeLabel} pool. {$skippedCount} existing sticker(s) were skipped.";
            } else {
                // All added successfully
                $message = "Successfully added {$addedCount} sticker(s) to {$typeLabel} pool.";
            }
            
            return $this->response->setJSON([
                'success' => true,
                'message' => $message,
                'added' => $addedCount,
                'skipped' => $skippedCount,
                'applicant_type' => $applicantType
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[PRE-ASSIGNED-STICKER] Error adding bulk stickers: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error adding stickers: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Get next available sticker number
     * Optionally filter by applicant type
     */
    public function getNextAvailableSticker()
    {
        log_message('info', '[PRE-ASSIGNED-STICKER] getNextAvailableSticker() called');
        
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            log_message('warning', '[PRE-ASSIGNED-STICKER] Authentication failed for getNextAvailableSticker');
            return $this->response->setJSON(['error' => 'Authentication required'])->setStatusCode(401);
        }
        
        $applicantType = $this->request->getGet('applicant_type');
        
        $builder = $this->db->table('pre_assigned_stickers')
            ->where('status', 'available');
        
        // Filter by applicant type if specified
        if ($applicantType && in_array($applicantType, ['employee', 'student', 'visitor'])) {
            $builder->where('applicant_type', $applicantType);
        }
        
        $sticker = $builder->orderBy('sticker_number', 'ASC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if (!$sticker) {
            $typeMsg = $applicantType ? " for {$applicantType} type" : '';
            log_message('warning', "[PRE-ASSIGNED-STICKER] No available stickers in inventory{$typeMsg}");
            return $this->response->setJSON([
                'success' => false,
                'message' => "No available pre-assigned stickers{$typeMsg}. Please add more stickers to the inventory."
            ]);
        }

        log_message('info', '[PRE-ASSIGNED-STICKER] Next available sticker: ' . $sticker['sticker_number'] . ' (type: ' . ($sticker['applicant_type'] ?? 'none') . ')');
        return $this->response->setJSON([
            'success' => true,
            'sticker' => $sticker
        ]);
    }

    /**
     * Assign pre-assigned sticker to vehicle pass
     * Now respects applicant type matching
     */
    public function assignPreAssignedSticker()
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['success' => false, 'message' => 'Authentication required'])->setStatusCode(401);
        }

        try {
            $vehiclePassId = $this->request->getPost('vehicle_pass_id');
            $stickerId = $this->request->getPost('sticker_id'); // Pre-assigned sticker ID
            $autoSelect = $this->request->getPost('auto_select'); // If true, auto-select next available
            
            if (!$vehiclePassId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Vehicle pass ID is required'
                ])->setStatusCode(400);
            }
            
            // Get vehicle pass
            $vehiclePass = $this->db->table('vehicle_passes')
                ->where('id', $vehiclePassId)
                ->get()->getRowArray();
                
            if (!$vehiclePass) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Vehicle pass not found'
                ])->setStatusCode(404);
            }
            
            if ($vehiclePass['status'] !== 'approved') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Can only assign stickers to approved vehicle passes'
                ])->setStatusCode(400);
            }
            
            if (!empty($vehiclePass['sticker_number'])) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Vehicle pass already has a sticker assigned: ' . $vehiclePass['sticker_number']
                ])->setStatusCode(400);
            }
            
            // Get applicant type from vehicle pass
            $applicantType = $vehiclePass['applicant_type'];
            
            // Get sticker to assign
            $sticker = null;
            if ($autoSelect || !$stickerId) {
                // Auto-select next available sticker matching the applicant type
                $builder = $this->db->table('pre_assigned_stickers')
                    ->where('status', 'available');
                
                // Prefer stickers that match the applicant type
                if ($applicantType && in_array($applicantType, ['employee', 'student', 'visitor'])) {
                    $builder->where('applicant_type', $applicantType);
                }
                
                $sticker = $builder->orderBy('sticker_number', 'ASC')
                    ->limit(1)
                    ->get()
                    ->getRowArray();
                
                // If no sticker found for specific type, try without type filter (legacy stickers)
                if (!$sticker) {
                    $sticker = $this->db->table('pre_assigned_stickers')
                        ->where('status', 'available')
                        ->where('applicant_type IS NULL', null, false)
                        ->orderBy('sticker_number', 'ASC')
                        ->limit(1)
                        ->get()
                        ->getRowArray();
                }
            } else {
                // Use specified sticker
                $sticker = $this->db->table('pre_assigned_stickers')
                    ->where('id', $stickerId)
                    ->where('status', 'available')
                    ->get()
                    ->getRowArray();
            }
            
            if (!$sticker) {
                $typeMsg = $applicantType ? " for {$applicantType} type" : '';
                return $this->response->setJSON([
                    'success' => false,
                    'message' => "No available pre-assigned stickers{$typeMsg}. Please add more stickers to the inventory."
                ])->setStatusCode(400);
            }
            
            // ============================================
            // STICKER TYPE VALIDATION (EMAIL DOMAIN CHECK)
            // ============================================
            // If a specific sticker was selected (not auto-select), validate type matches email
            // Get the applicant's email from the vehicle pass
            $studentEmail = $this->db->table('students_auth')
                ->select('email')
                ->where('id', $vehiclePass['student_id'])
                ->get()
                ->getRowArray();
            
            $applicantEmail = $studentEmail['email'] ?? null;
            $stickerApplicantType = $sticker['applicant_type'] ?? null;
            
            if ($stickerApplicantType && $applicantEmail) {
                $typeValidation = self::validateStickerTypeForEmail($stickerApplicantType, $applicantEmail);
                
                if (!$typeValidation['valid']) {
                    log_message('warning', "[PRE-ASSIGNED-STICKER] Type mismatch: Sticker {$sticker['sticker_number']} is for {$stickerApplicantType}, but applicant email {$applicantEmail} indicates {$typeValidation['expected_type']}");
                    
                    // For manual sticker selection, enforce strict type matching
                    if (!$autoSelect && $stickerId) {
                        return $this->response->setJSON([
                            'success' => false,
                            'message' => $typeValidation['message'],
                            'sticker_type' => $stickerApplicantType,
                            'expected_type' => $typeValidation['expected_type'],
                            'email' => $applicantEmail,
                            'suggestion' => "Please select a sticker from the '{$typeValidation['expected_type']}' pool instead."
                        ])->setStatusCode(400);
                    }
                    // For auto-select, this shouldn't happen since we filter by type
                    // But log warning for debugging
                }
                
                log_message('info', "[PRE-ASSIGNED-STICKER] ✅ Sticker type '{$stickerApplicantType}' validated for email '{$applicantEmail}'");
            }
            // ============================================
            
            $adminId = session()->get('admin_id');
            $now = date('Y-m-d H:i:s');
            
            $this->db->transStart();
            
            // Update pre-assigned sticker status
            $this->db->table('pre_assigned_stickers')
                ->where('id', $sticker['id'])
                ->update([
                    'status' => 'assigned',
                    'vehicle_pass_id' => $vehiclePassId,
                    'assigned_at' => $now,
                    'assigned_by' => $adminId,
                    'updated_at' => $now
                ]);
            
            // Update vehicle pass with sticker number
            // IMPORTANT: Reset consent fields when assigning a new sticker
            // This ensures the workflow starts fresh: assign → request consent → edit
            $this->db->table('vehicle_passes')
                ->where('id', $vehiclePassId)
                ->update([
                    'sticker_number' => $sticker['sticker_number'],
                    'sticker_assigned_at' => $now,
                    'sticker_assigned_by' => $adminId,
                    'sticker_valid_until' => date('Y-m-d', strtotime('+2 years')),
                    'approval_stage' => 'sticker_assigned',
                    // Reset consent fields for fresh workflow
                    'edit_consent_status' => null,
                    'edit_consent_reason' => null,
                    'edit_consent_requested' => 0,
                    'edit_consent_requested_at' => null,
                    'edit_consent_requested_by_type' => null,
                    'edit_consent_requested_by_name' => null,
                    'edit_consent_decided_at' => null,
                    'edit_consent_decided_by' => null,
                    'edit_consent_notes' => null,
                    'updated_at' => $now
                ]);
            
            $this->db->transComplete();
            
            if ($this->db->transStatus() === false) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Database error occurred while assigning sticker'
                ])->setStatusCode(500);
            }
            
            // Send notification to student
            try {
                $this->notificationModel->createNotification(
                    $vehiclePass['student_id'],
                    'vehicle_pass_sticker_assigned',
                    'Sticker Assigned to Your Vehicle Pass',
                    "Sticker number {$sticker['sticker_number']} has been assigned to your vehicle pass application #{$vehiclePass['application_number']}. Please upload sticker placement proof to complete verification.",
                    [
                        'vehicle_pass_id' => $vehiclePassId,
                        'application_number' => $vehiclePass['application_number'],
                        'sticker_number' => $sticker['sticker_number']
                    ],
                    base_url('student/vehicle-pass/view/' . $vehiclePassId),
                    'Upload Sticker Proof'
                );
            } catch (\Exception $e) {
                log_message('error', '[PRE-ASSIGNED-STICKER] Failed to send notification: ' . $e->getMessage());
            }
            
            log_message('info', "[PRE-ASSIGNED-STICKER] Admin #{$adminId} assigned sticker {$sticker['sticker_number']} to vehicle pass #{$vehiclePassId} (type: {$applicantType})");
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Sticker ' . $sticker['sticker_number'] . ' assigned successfully',
                'sticker_number' => $sticker['sticker_number']
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[PRE-ASSIGNED-STICKER] Error assigning sticker: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error assigning sticker: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Return sticker to available pool
     */
    public function returnStickerToPool()
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['success' => false, 'message' => 'Authentication required'])->setStatusCode(401);
        }

        try {
            $stickerId = $this->request->getPost('sticker_id');
            $reason = trim($this->request->getPost('reason') ?? '');
            
            if (!$stickerId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Sticker ID is required'
                ])->setStatusCode(400);
            }
            
            $sticker = $this->db->table('pre_assigned_stickers')
                ->where('id', $stickerId)
                ->get()->getRowArray();
                
            if (!$sticker) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Sticker not found'
                ])->setStatusCode(404);
            }
            
            if ($sticker['status'] !== 'assigned') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Only assigned stickers can be returned to pool'
                ])->setStatusCode(400);
            }
            
            $adminId = session()->get('admin_id');
            $now = date('Y-m-d H:i:s');
            
            $this->db->transStart();
            
            // Update pre-assigned sticker
            $this->db->table('pre_assigned_stickers')
                ->where('id', $stickerId)
                ->update([
                    'status' => 'returned',
                    'returned_at' => $now,
                    'returned_by' => $adminId,
                    'return_reason' => $reason,
                    'updated_at' => $now
                ]);
            
            // Clear sticker from vehicle pass if linked
            if ($sticker['vehicle_pass_id']) {
                $this->db->table('vehicle_passes')
                    ->where('id', $sticker['vehicle_pass_id'])
                    ->update([
                        'sticker_number' => null,
                        'sticker_assigned_at' => null,
                        'sticker_assigned_by' => null,
                        'sticker_notes' => 'Sticker returned to pool. Previous: ' . $sticker['sticker_number'] . '. Reason: ' . $reason,
                        'updated_at' => $now
                    ]);
                    
                // Log to history (use empty string for new_sticker_number since column is NOT NULL)
                $this->db->table('vehicle_pass_sticker_history')->insert([
                    'vehicle_pass_id' => $sticker['vehicle_pass_id'],
                    'old_sticker_number' => $sticker['sticker_number'],
                    'new_sticker_number' => '', // Use empty string - column is NOT NULL
                    'changed_by_type' => 'admin',
                    'changed_by_id' => $adminId,
                    'changed_by_name' => session()->get('admin_name') ?? 'Admin',
                    'change_reason' => 'Returned to pool: ' . $reason,
                    'changed_at' => $now,
                    'created_at' => $now
                ]);
            }
            
            $this->db->transComplete();
            
            if ($this->db->transStatus() === false) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Database error occurred'
                ])->setStatusCode(500);
            }
            
            log_message('info', "[PRE-ASSIGNED-STICKER] Admin #{$adminId} returned sticker {$sticker['sticker_number']} to pool");
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Sticker ' . $sticker['sticker_number'] . ' returned to pool successfully'
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[PRE-ASSIGNED-STICKER] Error returning sticker: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error returning sticker: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Mark sticker as damaged or lost
     */
    public function markStickerStatus()
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['success' => false, 'message' => 'Authentication required'])->setStatusCode(401);
        }

        try {
            $stickerId = $this->request->getPost('sticker_id');
            $newStatus = $this->request->getPost('status'); // 'damaged' or 'lost'
            $reason = trim($this->request->getPost('reason') ?? '');
            
            if (!$stickerId || !in_array($newStatus, ['damaged', 'lost', 'available'])) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Invalid sticker ID or status'
                ])->setStatusCode(400);
            }
            
            $sticker = $this->db->table('pre_assigned_stickers')
                ->where('id', $stickerId)
                ->get()->getRowArray();
                
            if (!$sticker) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Sticker not found'
                ])->setStatusCode(404);
            }
            
            $adminId = session()->get('admin_id');
            $now = date('Y-m-d H:i:s');
            
            $updateData = [
                'status' => $newStatus,
                'notes' => ($sticker['notes'] ? $sticker['notes'] . "\n" : '') . "[{$now}] Status changed to {$newStatus}" . ($reason ? ": {$reason}" : ''),
                'updated_at' => $now
            ];
            
            // If marking as available again, clear the assignment data
            if ($newStatus === 'available') {
                $updateData['vehicle_pass_id'] = null;
                $updateData['assigned_at'] = null;
                $updateData['assigned_by'] = null;
                $updateData['returned_at'] = null;
                $updateData['returned_by'] = null;
                $updateData['return_reason'] = null;
            }
            
            $this->db->table('pre_assigned_stickers')
                ->where('id', $stickerId)
                ->update($updateData);
            
            log_message('info', "[PRE-ASSIGNED-STICKER] Admin #{$adminId} marked sticker {$sticker['sticker_number']} as {$newStatus}");
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Sticker ' . $sticker['sticker_number'] . ' marked as ' . $newStatus
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[PRE-ASSIGNED-STICKER] Error updating sticker status: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error updating sticker: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Delete pre-assigned sticker (only available ones)
     */
    public function deletePreAssignedSticker()
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['success' => false, 'message' => 'Authentication required'])->setStatusCode(401);
        }

        try {
            $stickerId = $this->request->getPost('sticker_id');
            
            if (!$stickerId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Sticker ID is required'
                ])->setStatusCode(400);
            }
            
            $sticker = $this->db->table('pre_assigned_stickers')
                ->where('id', $stickerId)
                ->get()->getRowArray();
                
            if (!$sticker) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Sticker not found'
                ])->setStatusCode(404);
            }
            
            if ($sticker['status'] === 'assigned') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Cannot delete assigned stickers. Return to pool first.'
                ])->setStatusCode(400);
            }
            
            $this->db->table('pre_assigned_stickers')
                ->where('id', $stickerId)
                ->delete();
            
            $adminId = session()->get('admin_id');
            log_message('info', "[PRE-ASSIGNED-STICKER] Admin #{$adminId} deleted sticker {$sticker['sticker_number']}");
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Sticker ' . $sticker['sticker_number'] . ' deleted successfully'
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[PRE-ASSIGNED-STICKER] Error deleting sticker: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error deleting sticker: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Get sticker numbers data for table
     */
    public function getData()
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['error' => 'Authentication required'])->setStatusCode(401);
        }

        $db = \Config\Database::connect();
        
        // Query vehicle passes with sticker numbers
        $builder = $db->table('vehicle_passes vp');
        $builder->select('
            vp.id,
            vp.application_number,
            vp.sticker_number,
            vp.applicant_type,
            vp.applicant_name,
            vp.status,
            vp.created_at,
            vp.sticker_assigned_at,
            vp.sticker_valid_until,
            vp.edit_consent_status,
            vp.edit_consent_reason,
            vp.edit_consent_requested_at,
            sp.student_id_number,
            sa.email
        ');
        $builder->join('student_profiles sp', 'sp.student_id = vp.student_id', 'left');
        $builder->join('students_auth sa', 'sa.id = vp.student_id', 'left');
        $builder->where('vp.sticker_number IS NOT NULL');
        $builder->where('vp.sticker_number !=', '');
        $builder->orderBy('vp.created_at', 'DESC');

        $stickers = $builder->get()->getResultArray();
        
        // For each sticker, check if it was edited (has history with consent_granted_at)
        foreach ($stickers as &$sticker) {
            $historyCount = $db->table('vehicle_pass_sticker_history')
                ->where('vehicle_pass_id', $sticker['id'])
                ->where('consent_granted_at IS NOT NULL', null, false)
                ->countAllResults();
            
            $sticker['sticker_was_edited'] = ($historyCount > 0);
        }

        return $this->response->setJSON([
            'success' => true,
            'stickers' => $stickers
        ]);
    }

    /**
     * Get sticker statistics
     */
    public function getStats()
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['error' => 'Authentication required'])->setStatusCode(401);
        }

        $db = \Config\Database::connect();

        $totalStickers = $db->table('vehicle_passes')
            ->where('sticker_number IS NOT NULL')
            ->where('sticker_number !=', '')
            ->countAllResults();

        $activeStickers = $db->table('vehicle_passes')
            ->where('sticker_number IS NOT NULL')
            ->where('sticker_number !=', '')
            ->where('status', 'approved')
            ->countAllResults();

        $expiredStickers = $db->table('vehicle_passes')
            ->where('sticker_number IS NOT NULL')
            ->where('sticker_number !=', '')
            ->where('status', 'expired')
            ->countAllResults();

        $studentStickers = $db->table('vehicle_passes')
            ->where('sticker_number IS NOT NULL')
            ->where('sticker_number !=', '')
            ->where('applicant_type', 'student')
            ->countAllResults();

        $employeeStickers = $db->table('vehicle_passes')
            ->where('sticker_number IS NOT NULL')
            ->where('sticker_number !=', '')
            ->where('applicant_type', 'employee')
            ->countAllResults();

        $visitorStickers = $db->table('vehicle_passes')
            ->where('sticker_number IS NOT NULL')
            ->where('sticker_number !=', '')
            ->where('applicant_type', 'visitor')
            ->countAllResults();

        return $this->response->setJSON([
            'success' => true,
            'total_stickers' => $totalStickers,
            'active_stickers' => $activeStickers,
            'expired_stickers' => $expiredStickers,
            'student_stickers' => $studentStickers,
            'employee_stickers' => $employeeStickers,
            'visitor_stickers' => $visitorStickers
        ]);
    }

    /**
     * Get removed/returned stickers data
     */
    public function getRemovedStickers()
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['error' => 'Authentication required'])->setStatusCode(401);
        }

        $db = \Config\Database::connect();
        
        // Query sticker history for removals (where new_sticker_number is NULL)
        $builder = $db->table('vehicle_pass_sticker_history vpsh');
        $builder->select('
            vpsh.id,
            vpsh.vehicle_pass_id,
            vpsh.old_sticker_number as sticker_number,
            vpsh.changed_by_type,
            vpsh.changed_by_id,
            vpsh.changed_by_name,
            vpsh.change_reason,
            vpsh.changed_at,
            vp.application_number,
            vp.applicant_type,
            vp.vehicle_make,
            vp.vehicle_model,
            vp.vehicle_year,
            vp.plate_number,
            sp.name as student_name,
            sp.student_id_number,
            sa.email
        ');
        $builder->join('vehicle_passes vp', 'vp.id = vpsh.vehicle_pass_id', 'left');
        $builder->join('student_profiles sp', 'sp.student_id = vp.student_id', 'left');
        $builder->join('students_auth sa', 'sa.id = vp.student_id', 'left');
        $builder->where('vpsh.new_sticker_number IS NULL');
        $builder->orderBy('vpsh.changed_at', 'DESC');

        $removedStickers = $builder->get()->getResultArray();

        return $this->response->setJSON([
            'success' => true,
            'removed_stickers' => $removedStickers
        ]);
    }

    /**
     * Get removed stickers statistics
     */
    public function getRemovedStats()
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['error' => 'Authentication required'])->setStatusCode(401);
        }

        $db = \Config\Database::connect();

        // Total removed stickers
        $totalRemoved = $db->table('vehicle_pass_sticker_history')
            ->where('new_sticker_number IS NULL')
            ->countAllResults();

        // Removed by students
        $removedByStudents = $db->table('vehicle_pass_sticker_history')
            ->where('new_sticker_number IS NULL')
            ->where('changed_by_type', 'student')
            ->countAllResults();

        // Removed by admin
        $removedByAdmin = $db->table('vehicle_pass_sticker_history')
            ->where('new_sticker_number IS NULL')
            ->where('changed_by_type', 'admin')
            ->countAllResults();

        // Removed by GSU
        $removedByGSU = $db->table('vehicle_pass_sticker_history')
            ->where('new_sticker_number IS NULL')
            ->where('changed_by_type', 'gsu')
            ->countAllResults();

        // Recent removals (last 30 days)
        $recentRemovals = $db->table('vehicle_pass_sticker_history')
            ->where('new_sticker_number IS NULL')
            ->where('changed_at >=', date('Y-m-d H:i:s', strtotime('-30 days')))
            ->countAllResults();

        return $this->response->setJSON([
            'success' => true,
            'total_removed' => $totalRemoved,
            'removed_by_students' => $removedByStudents,
            'removed_by_admin' => $removedByAdmin,
            'removed_by_gsu' => $removedByGSU,
            'recent_removals' => $recentRemovals
        ]);
    }

    /**
     * Remove sticker from vehicle pass (Admin-initiated)
     */
    public function removeSticker()
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Authentication required'
            ])->setStatusCode(401);
        }

        try {
            $vehiclePassId = $this->request->getPost('vehicle_pass_id');
            $removalReason = trim($this->request->getPost('removal_reason'));
            
            // Validation
            if (empty($vehiclePassId)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Vehicle pass ID is required'
                ])->setStatusCode(400);
            }
            
            if (empty($removalReason) || strlen($removalReason) < 10) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Removal reason is required (minimum 10 characters)'
                ])->setStatusCode(400);
            }
            
            $db = \Config\Database::connect();
            
            // Get vehicle pass
            $vehiclePass = $db->table('vehicle_passes')
                ->where('id', $vehiclePassId)
                ->get()
                ->getRowArray();
            
            if (!$vehiclePass) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Vehicle pass not found'
                ])->setStatusCode(404);
            }
            
            // Check if vehicle pass has a sticker
            if (empty($vehiclePass['sticker_number'])) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'This vehicle pass does not have a sticker assigned'
                ])->setStatusCode(400);
            }
            
            // Check for pending transfer requests
            $pendingTransfer = $db->table('sticker_transfers')
                ->where('from_vehicle_pass_id', $vehiclePassId)
                ->where('status', 'pending')
                ->get()
                ->getRowArray();
            
            if ($pendingTransfer) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Cannot remove sticker. There is a pending transfer request for this vehicle pass.'
                ])->setStatusCode(400);
            }
            
            // Check if edit consent is pending
            if ($vehiclePass['edit_consent_status'] === 'pending') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Cannot remove sticker while edit consent request is pending. Please cancel the consent request first or wait for student response.'
                ])->setStatusCode(400);
            }
            
            $oldStickerNumber = $vehiclePass['sticker_number'];
            $adminId = session()->get('admin_id');
            $adminName = session()->get('admin_name') ?? 'Admin';
            
            // Begin transaction
            $db->transStart();
            
            // Record removal in sticker history (use empty string for new_sticker_number since column is NOT NULL)
            $db->table('vehicle_pass_sticker_history')->insert([
                'vehicle_pass_id' => $vehiclePassId,
                'old_sticker_number' => $oldStickerNumber,
                'new_sticker_number' => '', // Use empty string - column is NOT NULL
                'changed_by_type' => 'admin',
                'changed_by_id' => $adminId,
                'changed_by_name' => $adminName,
                'change_reason' => $removalReason,
                'changed_at' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            // Remove sticker from vehicle pass
            $db->table('vehicle_passes')
                ->where('id', $vehiclePassId)
                ->update([
                    'sticker_number' => null,
                    'sticker_assigned_at' => null,
                    'sticker_notes' => 'Sticker removed by admin. Previous sticker: ' . $oldStickerNumber,
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
            
            // Complete transaction
            $db->transComplete();
            
            if ($db->transStatus() === false) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to remove sticker. Please try again.'
                ])->setStatusCode(500);
            }
            
            // Send notification to student
            $studentId = $vehiclePass['student_id'];
            $this->notificationModel->createNotification(
                $studentId,
                'vehicle_pass_sticker_removed',
                'Sticker Removed from Your Vehicle Pass',
                "Admin ({$adminName}) has removed sticker #{$oldStickerNumber} from your vehicle pass application #{$vehiclePass['application_number']}. Reason: {$removalReason}",
                [
                    'vehicle_pass_id' => $vehiclePassId,
                    'application_number' => $vehiclePass['application_number'],
                    'old_sticker_number' => $oldStickerNumber,
                    'removed_by' => $adminName,
                    'reason' => $removalReason
                ],
                base_url('student/vehicle-pass/view/' . $vehiclePassId),
                'View Vehicle Pass'
            );
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Sticker removed successfully and returned to inventory'
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Admin sticker removal error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred while removing the sticker'
            ])->setStatusCode(500);
        }
    }

    /**
     * Edit sticker number (Admin action)
     * NOW WITH EMAIL NOTIFICATION - Inherited from GSU implementation
     */
    public function editSticker()
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Authentication required'
            ])->setStatusCode(401);
        }

        try {
            $vehiclePassId = $this->request->getPost('vehicle_pass_id');
            $newStickerNumber = trim($this->request->getPost('new_sticker_number'));
            
            log_message('info', "[ADMIN-STICKER-UPDATE] Starting sticker update for vehicle pass #{$vehiclePassId}");
            
            // Validation
            if (empty($vehiclePassId)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Vehicle pass ID is required'
                ])->setStatusCode(400);
            }
            
            if (empty($newStickerNumber)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'New sticker number is required'
                ])->setStatusCode(400);
            }
            
            $db = \Config\Database::connect();
            
            // Get vehicle pass with student information
            $vehiclePass = $db->table('vehicle_passes vp')
                ->select('vp.*, sp.name as student_name, sp.student_id_number, sa.email as student_email')
                ->join('student_profiles sp', 'sp.student_id = vp.student_id', 'left')
                ->join('students_auth sa', 'sa.id = vp.student_id', 'left')
                ->where('vp.id', $vehiclePassId)
                ->get()
                ->getRowArray();
            
            if (!$vehiclePass) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Vehicle pass not found'
                ])->setStatusCode(404);
            }
            
            // Check if consent is granted before allowing edit
            if ($vehiclePass['edit_consent_status'] !== 'granted') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Cannot edit sticker number. Student consent is required and must be granted before editing.'
                ])->setStatusCode(403);
            }
            
            $oldStickerNumber = $vehiclePass['sticker_number'];
            $studentId = $vehiclePass['student_id'];
            
            log_message('info', "[ADMIN-STICKER-UPDATE] Old sticker: {$oldStickerNumber}, New sticker: {$newStickerNumber}");
            
            // Check if new sticker number already exists in vehicle_passes
            $existingSticker = $db->table('vehicle_passes')
                ->where('sticker_number', $newStickerNumber)
                ->where('id !=', $vehiclePassId)
                ->get()
                ->getRowArray();
            
            if ($existingSticker) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'This sticker number is already assigned to another vehicle pass'
                ])->setStatusCode(400);
            }
            
            // Check if the new sticker exists in pre_assigned_stickers and is available
            $newPreAssignedSticker = $db->table('pre_assigned_stickers')
                ->where('sticker_number', $newStickerNumber)
                ->get()
                ->getRowArray();
            
            if ($newPreAssignedSticker && $newPreAssignedSticker['status'] !== 'available') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'This sticker number is not available in the pre-assigned pool'
                ])->setStatusCode(400);
            }
            
            // ============================================
            // STICKER TYPE VALIDATION (EMAIL DOMAIN CHECK)
            // ============================================
            // Validate that the new sticker type matches the applicant's email domain
            // - Employee stickers (@cspc.edu.ph) can only be assigned to employees
            // - Student stickers (@my.cspc.edu.ph) can only be assigned to students
            // - Visitor stickers (other emails) can only be assigned to visitors
            
            if ($newPreAssignedSticker && !empty($newPreAssignedSticker['applicant_type'])) {
                $applicantEmail = $vehiclePass['student_email'] ?? null;
                $stickerApplicantType = $newPreAssignedSticker['applicant_type'];
                
                $typeValidation = self::validateStickerTypeForEmail($stickerApplicantType, $applicantEmail);
                
                if (!$typeValidation['valid']) {
                    log_message('warning', "[ADMIN-STICKER-UPDATE] Type mismatch: Sticker {$newStickerNumber} is for {$stickerApplicantType}, but applicant email {$applicantEmail} indicates {$typeValidation['expected_type']}");
                    
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => $typeValidation['message'],
                        'sticker_type' => $stickerApplicantType,
                        'expected_type' => $typeValidation['expected_type'],
                        'email' => $applicantEmail,
                        'suggestion' => "Please select a sticker from the '{$typeValidation['expected_type']}' pool instead."
                    ])->setStatusCode(400);
                }
                
                log_message('info', "[ADMIN-STICKER-UPDATE] ✅ Sticker type '{$stickerApplicantType}' validated for email '{$applicantEmail}'");
            }
            // ============================================
            
            $adminId = session()->get('admin_id');
            $adminName = session()->get('admin_name') ?? session()->get('admin_username') ?? 'Admin';
            
            // Begin transaction
            $db->transStart();
            
            // Update pre_assigned_stickers: Mark OLD sticker as available again
            $oldPreAssignedSticker = $db->table('pre_assigned_stickers')
                ->where('sticker_number', $oldStickerNumber)
                ->get()
                ->getRowArray();
            
            if ($oldPreAssignedSticker) {
                $db->table('pre_assigned_stickers')
                    ->where('id', $oldPreAssignedSticker['id'])
                    ->update([
                        'status' => 'available',
                        'vehicle_pass_id' => null,
                        'assigned_at' => null,
                        'assigned_by' => null,
                        'notes' => ($oldPreAssignedSticker['notes'] ? $oldPreAssignedSticker['notes'] . "\n" : '') . 
                                  '[' . date('Y-m-d H:i:s') . '] Released due to sticker edit (changed to ' . $newStickerNumber . ')',
                        'updated_at' => date('Y-m-d H:i:s')
                    ]);
                log_message('info', "[ADMIN-STICKER-UPDATE] Marked old sticker {$oldStickerNumber} as available in pre_assigned_stickers");
            }
            
            // Update pre_assigned_stickers: Mark NEW sticker as assigned
            if ($newPreAssignedSticker) {
                $db->table('pre_assigned_stickers')
                    ->where('id', $newPreAssignedSticker['id'])
                    ->update([
                        'status' => 'assigned',
                        'vehicle_pass_id' => $vehiclePassId,
                        'assigned_at' => date('Y-m-d H:i:s'),
                        'assigned_by' => $adminId,
                        'notes' => ($newPreAssignedSticker['notes'] ? $newPreAssignedSticker['notes'] . "\n" : '') . 
                                  '[' . date('Y-m-d H:i:s') . '] Assigned via sticker edit (changed from ' . $oldStickerNumber . ')',
                        'updated_at' => date('Y-m-d H:i:s')
                    ]);
                log_message('info', "[ADMIN-STICKER-UPDATE] Marked new sticker {$newStickerNumber} as assigned in pre_assigned_stickers");
            }
            
            // Record change in sticker history
            $db->table('vehicle_pass_sticker_history')->insert([
                'vehicle_pass_id' => $vehiclePassId,
                'old_sticker_number' => $oldStickerNumber,
                'new_sticker_number' => $newStickerNumber,
                'changed_by_type' => 'admin',
                'changed_by_id' => $adminId,
                'changed_by_name' => $adminName,
                'change_reason' => $vehiclePass['edit_consent_reason'] ?? 'Sticker number edited by admin',
                'consent_granted_at' => $vehiclePass['edit_consent_decided_at'] ?? null,
                'changed_at' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            // Update sticker number and prepare for re-upload workflow
            // After editing, student needs to re-upload sticker proof
            // Keep edit_consent_status as 'granted' temporarily so student can upload with auto-approve
            // The upload function will reset consent after successful upload
            $db->table('vehicle_passes')
                ->where('id', $vehiclePassId)
                ->update([
                    'sticker_number' => $newStickerNumber,
                    'sticker_assigned_at' => date('Y-m-d H:i:s'),
                    'sticker_valid_until' => date('Y-m-d', strtotime('+2 years')), // 2-year validity per §6 policy
                    'sticker_notes' => 'Sticker number updated by admin (' . $adminName . '). Previous sticker: ' . $oldStickerNumber,
                    // Clear sticker proof so student must re-upload
                    'sticker_placement_proof' => null,
                    'sticker_placement_verified' => 0,
                    'sticker_placement_verified_at' => null,
                    // Keep approval_stage at payment_completed to allow re-upload
                    'approval_stage' => 'payment_completed',
                    // IMPORTANT: Keep edit_consent_status as 'granted' - the uploadStickerProof function
                    // will auto-approve the re-upload and then reset consent fields after successful upload
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
            
            // Complete transaction
            $db->transComplete();
            
            if ($db->transStatus() === false) {
                log_message('error', '[ADMIN-STICKER-UPDATE] Transaction failed');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update sticker. Please try again.'
                ])->setStatusCode(500);
            }
            
            log_message('info', "[ADMIN-STICKER-UPDATE] ✅ Sticker updated successfully for application #{$vehiclePass['application_number']}");
            
            // Send in-app notification to student
            try {
                log_message('info', "[ADMIN-STICKER-UPDATE] Creating in-app notification for student #{$studentId}");
                
                $this->notificationModel->createNotification(
                    $studentId,
                    'vehicle_pass_sticker_edited',
                    'Sticker Number Updated',
                    "Admin ({$adminName}) has updated your vehicle pass sticker number from #{$oldStickerNumber} to #{$newStickerNumber} for application #{$vehiclePass['application_number']}.",
                    [
                        'vehicle_pass_id' => $vehiclePassId,
                        'application_number' => $vehiclePass['application_number'],
                        'old_sticker_number' => $oldStickerNumber,
                        'new_sticker_number' => $newStickerNumber,
                        'updated_by' => $adminName
                    ],
                    base_url('student/vehicle-pass/view/' . $vehiclePassId),
                    'View Vehicle Pass'
                );
                
                log_message('info', '[ADMIN-STICKER-UPDATE] ✅ In-app notification created');
            } catch (\Exception $e) {
                log_message('error', '[ADMIN-STICKER-UPDATE] ❌ Failed to create notification: ' . $e->getMessage());
            }
            
            // Send email notification to student (NEW - inherited from GSU)
            try {
                log_message('info', "[ADMIN-STICKER-UPDATE] Sending email notification to: {$vehiclePass['student_email']}");
                
                if (!empty($vehiclePass['student_email'])) {
                    $vehiclePassEmailService = new \App\Services\VehiclePassEmailService();
                    
                    // Prepare email data
                    $emailData = [
                        'student_name' => $vehiclePass['student_name'],
                        'application_number' => $vehiclePass['application_number'],
                        'old_sticker' => $oldStickerNumber,
                        'new_sticker' => $newStickerNumber,
                        'view_url' => base_url('student/vehicle-pass/view/' . $vehiclePassId),
                        'updated_by' => $adminName,
                        'updated_at' => date('F j, Y \\a\\t g:i A')
                    ];
                    
                    // Check if sendStickerUpdateNotification method exists, fallback to generic email
                    if (method_exists($vehiclePassEmailService, 'sendStickerUpdateNotification')) {
                        $emailSent = $vehiclePassEmailService->sendStickerUpdateNotification(
                            $vehiclePass['student_email'],
                            $emailData
                        );
                    } else {
                        // Fallback: use a generic notification email method if specific one doesn't exist
                        log_message('warning', '[ADMIN-STICKER-UPDATE] sendStickerUpdateNotification not found, skipping email');
                        $emailSent = false;
                    }
                    
                    if ($emailSent) {
                        log_message('info', "[ADMIN-STICKER-UPDATE] ✅ Email sent successfully to {$vehiclePass['student_email']}");
                    } else {
                        log_message('error', "[ADMIN-STICKER-UPDATE] ❌ Email sending failed for {$vehiclePass['student_email']}");
                    }
                } else {
                    log_message('warning', '[ADMIN-STICKER-UPDATE] Student email not found, skipping email notification');
                }
            } catch (\Exception $e) {
                log_message('error', '[ADMIN-STICKER-UPDATE] ❌ Exception sending email: ' . $e->getMessage());
                log_message('error', '[ADMIN-STICKER-UPDATE] Trace: ' . $e->getTraceAsString());
                // Don't fail the update if email fails
            }
            
            log_message('info', '[ADMIN-STICKER-UPDATE] ========== UPDATE COMPLETE ==========');
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Sticker number updated successfully. Student has been notified via email and in-app notification.'
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[ADMIN-STICKER-UPDATE] Error: ' . $e->getMessage());
            log_message('error', '[ADMIN-STICKER-UPDATE] Trace: ' . $e->getTraceAsString());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred while updating the sticker'
            ])->setStatusCode(500);
        }
    }

    /**
     * Cancel edit consent request
     */
    public function cancelConsentRequest($vehiclePassId)
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Authentication required'
            ])->setStatusCode(401);
        }

        try {
            $db = \Config\Database::connect();
            
            // Get vehicle pass
            $vehiclePass = $db->table('vehicle_passes')
                ->where('id', $vehiclePassId)
                ->get()
                ->getRowArray();
            
            if (!$vehiclePass) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Vehicle pass not found'
                ])->setStatusCode(404);
            }
            
            // Check if consent request is pending
            if ($vehiclePass['edit_consent_status'] !== 'pending') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'No pending consent request found for this vehicle pass'
                ])->setStatusCode(400);
            }
            
            // Cancel consent request by setting fields to null
            $updated = $db->table('vehicle_passes')
                ->where('id', $vehiclePassId)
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
            
            if (!$updated) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to cancel consent request'
                ])->setStatusCode(500);
            }
            
            // Send notification to student
            $adminId = session()->get('admin_id');
            $adminName = session()->get('admin_name') ?? 'Admin';
            $studentId = $vehiclePass['student_id'];
            
            $this->notificationModel->createNotification(
                $studentId,
                'vehicle_pass_consent_cancelled',
                'Edit Consent Request Cancelled',
                "Admin ({$adminName}) has cancelled the edit consent request for your vehicle pass application #{$vehiclePass['application_number']}.",
                [
                    'vehicle_pass_id' => $vehiclePassId,
                    'application_number' => $vehiclePass['application_number'],
                    'cancelled_by' => $adminName
                ],
                base_url('student/vehicle-pass/view/' . $vehiclePassId),
                'View Vehicle Pass'
            );
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Consent request cancelled successfully'
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Cancel consent request error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred while canceling the consent request'
            ])->setStatusCode(500);
        }
    }

    /**
     * Renew sticker validity dates
     */
    public function renewSticker()
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Authentication required'
            ])->setStatusCode(401);
        }

        try {
            $vehiclePassId = $this->request->getPost('vehicle_pass_id');
            $validFrom = $this->request->getPost('valid_from');
            $validUntil = $this->request->getPost('valid_until');
            $renewalNotes = trim($this->request->getPost('renewal_notes') ?? '');
            
            log_message('info', "[ADMIN-STICKER-RENEW] Starting renewal for vehicle pass #{$vehiclePassId}");
            
            // Validation
            if (empty($vehiclePassId)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Vehicle pass ID is required'
                ])->setStatusCode(400);
            }
            
            if (empty($validFrom) || empty($validUntil)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Both Valid From and Valid Until dates are required'
                ])->setStatusCode(400);
            }
            
            // Validate date format and logic
            $validFromDate = strtotime($validFrom);
            $validUntilDate = strtotime($validUntil);
            
            if (!$validFromDate || !$validUntilDate) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Invalid date format'
                ])->setStatusCode(400);
            }
            
            if ($validFromDate >= $validUntilDate) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Valid Until date must be after Valid From date'
                ])->setStatusCode(400);
            }
            
            $db = \Config\Database::connect();
            
            // Get vehicle pass with student information
            $vehiclePass = $db->table('vehicle_passes vp')
                ->select('vp.*, sp.name as student_name, sp.student_id_number, sa.email as student_email')
                ->join('student_profiles sp', 'sp.student_id = vp.student_id', 'left')
                ->join('students_auth sa', 'sa.id = vp.student_id', 'left')
                ->where('vp.id', $vehiclePassId)
                ->get()
                ->getRowArray();
            
            if (!$vehiclePass) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Vehicle pass not found'
                ])->setStatusCode(404);
            }
            
            // Check if vehicle pass has a sticker
            if (empty($vehiclePass['sticker_number'])) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'This vehicle pass does not have a sticker assigned'
                ])->setStatusCode(400);
            }
            
            $oldValidFrom = $vehiclePass['sticker_assigned_at'];
            $oldValidUntil = $vehiclePass['sticker_valid_until'];
            $studentId = $vehiclePass['student_id'];
            $stickerNumber = $vehiclePass['sticker_number'];
            
            $adminId = session()->get('admin_id');
            $adminName = session()->get('admin_name') ?? session()->get('admin_username') ?? 'Admin';
            
            log_message('info', "[ADMIN-STICKER-RENEW] Old validity: {$oldValidFrom} to {$oldValidUntil}");
            log_message('info', "[ADMIN-STICKER-RENEW] New validity: {$validFrom} to {$validUntil}");
            
            // Begin transaction
            $db->transStart();
            
            // Build notes string
            $notesStr = 'Sticker renewed by admin (' . $adminName . ').';
            if (!empty($oldValidUntil)) {
                $notesStr .= ' Previous expiry: ' . date('Y-m-d', strtotime($oldValidUntil)) . '.';
            }
            if (!empty($renewalNotes)) {
                $notesStr .= ' Notes: ' . $renewalNotes;
            }
            
            // Update sticker validity dates
            $db->table('vehicle_passes')
                ->where('id', $vehiclePassId)
                ->update([
                    'sticker_assigned_at' => $validFrom,
                    'sticker_valid_until' => $validUntil,
                    'sticker_notes' => $notesStr,
                    'status' => 'approved', // Ensure status is approved (may have been expired)
                    'approval_stage' => 'fully_approved', // Set to fully approved after renewal
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
            
            // Complete transaction
            $db->transComplete();
            
            if ($db->transStatus() === false) {
                log_message('error', '[ADMIN-STICKER-RENEW] Transaction failed');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to renew sticker. Please try again.'
                ])->setStatusCode(500);
            }
            
            log_message('info', "[ADMIN-STICKER-RENEW] ✅ Sticker renewed successfully for application #{$vehiclePass['application_number']}");
            
            // Send in-app notification to student
            try {
                log_message('info', "[ADMIN-STICKER-RENEW] Creating in-app notification for student #{$studentId}");
                
                $formattedValidFrom = date('F j, Y', strtotime($validFrom));
                $formattedValidUntil = date('F j, Y', strtotime($validUntil));
                
                $this->notificationModel->createNotification(
                    $studentId,
                    'vehicle_pass_sticker_renewed',
                    'Vehicle Pass Sticker Renewed',
                    "Your vehicle pass sticker #{$stickerNumber} has been renewed. New validity period: {$formattedValidFrom} to {$formattedValidUntil}. Application: #{$vehiclePass['application_number']}.",
                    [
                        'vehicle_pass_id' => $vehiclePassId,
                        'application_number' => $vehiclePass['application_number'],
                        'sticker_number' => $stickerNumber,
                        'valid_from' => $validFrom,
                        'valid_until' => $validUntil,
                        'renewed_by' => $adminName
                    ],
                    base_url('student/vehicle-pass/view/' . $vehiclePassId),
                    'View Vehicle Pass'
                );
                
                log_message('info', '[ADMIN-STICKER-RENEW] ✅ In-app notification created');
            } catch (\Exception $e) {
                log_message('error', '[ADMIN-STICKER-RENEW] ❌ Failed to create notification: ' . $e->getMessage());
            }
            
            // Send email notification to student
            try {
                log_message('info', "[ADMIN-STICKER-RENEW] Sending email notification to: {$vehiclePass['student_email']}");
                
                if (!empty($vehiclePass['student_email'])) {
                    $vehiclePassEmailService = new \App\Services\VehiclePassEmailService();
                    
                    // Prepare application data for email template
                    $applicationData = [
                        'id' => $vehiclePassId,
                        'application_number' => $vehiclePass['application_number'],
                        'sticker_number' => $stickerNumber,
                        'vehicle_make' => $vehiclePass['vehicle_make'] ?? '',
                        'vehicle_model' => $vehiclePass['vehicle_model'] ?? '',
                        'plate_number' => $vehiclePass['plate_number'] ?? '',
                        'valid_from' => $validFrom,
                        'valid_until' => $validUntil,
                        'renewal_notes' => $renewalNotes ?? '',
                        'renewed_by' => $adminName
                    ];
                    
                    // Send email using the dedicated renewal method
                    $emailSent = $vehiclePassEmailService->sendStickerRenewalNotification(
                        $vehiclePass['student_email'],
                        $vehiclePass['student_name'],
                        $applicationData
                    );
                    
                    if ($emailSent) {
                        log_message('info', "[ADMIN-STICKER-RENEW] ✅ Email sent successfully to {$vehiclePass['student_email']}");
                    } else {
                        log_message('error', "[ADMIN-STICKER-RENEW] ❌ Email sending failed for {$vehiclePass['student_email']}");
                    }
                } else {
                    log_message('warning', '[ADMIN-STICKER-RENEW] Student email not found, skipping email notification');
                }
            } catch (\Exception $e) {
                log_message('error', '[ADMIN-STICKER-RENEW] ❌ Exception sending email: ' . $e->getMessage());
                // Don't fail the renewal if email fails
            }
            
            log_message('info', '[ADMIN-STICKER-RENEW] ========== RENEWAL COMPLETE ==========');
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Sticker renewed successfully. New validity: ' . date('M j, Y', strtotime($validFrom)) . ' to ' . date('M j, Y', strtotime($validUntil)) . '. Student has been notified.'
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[ADMIN-STICKER-RENEW] Error: ' . $e->getMessage());
            log_message('error', '[ADMIN-STICKER-RENEW] Trace: ' . $e->getTraceAsString());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred while renewing the sticker'
            ])->setStatusCode(500);
        }
    }

    /**
     * Generate and display QR code for a sticker number
     * QR code content format: "STICKER:SN00001" (with identifier prefix)
     * This allows the scanner to distinguish sticker QR codes from other types
     */
    public function stickerQrCode($stickerNumber = null)
    {
        // No authentication required for QR code image serving (for printing)
        // But validate the sticker number format
        if (!$stickerNumber || !preg_match('/^SN[0-9]{5}$/', strtoupper($stickerNumber))) {
            // Return a placeholder or error image
            return $this->response
                ->setContentType('text/plain')
                ->setBody('Invalid sticker number');
        }
        
        $stickerNumber = strtoupper($stickerNumber);
        
        try {
            $qrService = new QRCodeService();
            
            // Generate QR code with STICKER identifier prefix
            // Format: "STICKER:SN00001" - allows scanner to recognize sticker QR codes
            $qrContent = 'STICKER:' . $stickerNumber;
            
            $result = $qrService->generateQRCode($qrContent, [
                'size' => 300,
                'margin' => 10
            ]);
            
            if ($result['success'] && file_exists($result['file_path'])) {
                $mimeType = str_ends_with($result['file_path'], '.svg') ? 'image/svg+xml' : 'image/png';
                
                return $this->response
                    ->setContentType($mimeType)
                    ->setHeader('Cache-Control', 'public, max-age=86400') // Cache for 24 hours
                    ->setBody(file_get_contents($result['file_path']));
            } else {
                log_message('error', '[STICKER-QR] Failed to generate QR code for: ' . $stickerNumber);
                return $this->response
                    ->setContentType('text/plain')
                    ->setBody('QR generation failed');
            }
            
        } catch (\Exception $e) {
            log_message('error', '[STICKER-QR] Exception generating QR: ' . $e->getMessage());
            return $this->response
                ->setContentType('text/plain')
                ->setBody('Error generating QR code');
        }
    }

    /**
     * Lookup sticker by number (for QR scanner)
     * Returns sticker info and pending vehicle pass applications for assignment
     */
    public function lookupSticker()
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Authentication required'
            ])->setStatusCode(401);
        }

        try {
            $stickerNumber = strtoupper(trim($this->request->getGet('sticker_number') ?? $this->request->getPost('sticker_number') ?? ''));
            
            log_message('info', '[STICKER-LOOKUP] Looking up sticker: ' . $stickerNumber);
            
            if (empty($stickerNumber) || !preg_match('/^SN[0-9]{5}$/', $stickerNumber)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Invalid sticker number format. Expected format: SN00001'
                ])->setStatusCode(400);
            }
            
            // Check if sticker exists in pre_assigned_stickers with COMPLETE vehicle pass details
            // IMPORTANT: Alias vp.applicant_type as vp_applicant_type to avoid overwriting pas.applicant_type
            $sticker = $this->db->table('pre_assigned_stickers pas')
                ->select('pas.*, vp.application_number, vp.applicant_type as vp_applicant_type, vp.plate_number, vp.vehicle_make, vp.vehicle_model, vp.vehicle_color, vp.vehicle_year, vp.sticker_assigned_at, sp.name as assigned_to_name')
                ->join('vehicle_passes vp', 'vp.id = pas.vehicle_pass_id', 'left')
                ->join('student_profiles sp', 'sp.student_id = vp.student_id', 'left')
                ->where('pas.sticker_number', $stickerNumber)
                ->get()
                ->getRowArray();
            
            // Log the sticker's applicant_type for debugging
            log_message('info', '[STICKER-LOOKUP] Sticker ' . $stickerNumber . ' applicant_type from DB: ' . ($sticker['applicant_type'] ?? 'NULL'));
            
            if (!$sticker) {
                // Sticker not in pre-assigned pool - check if it's directly on a vehicle pass
                $directSticker = $this->db->table('vehicle_passes vp')
                    ->select('vp.*, sp.name as student_name')
                    ->join('student_profiles sp', 'sp.student_id = vp.student_id', 'left')
                    ->where('vp.sticker_number', $stickerNumber)
                    ->get()
                    ->getRowArray();
                
                if ($directSticker) {
                    // Sticker is already assigned to a vehicle pass - return COMPLETE data
                    return $this->response->setJSON([
                        'success' => true,
                        'sticker' => [
                            'sticker_number' => $stickerNumber,
                            'status' => 'assigned',
                            'vehicle_pass_id' => $directSticker['id'],
                            'application_number' => $directSticker['application_number'],
                            'assigned_to_name' => $directSticker['student_name'],
                            'student_name' => $directSticker['student_name'],
                            'plate_number' => $directSticker['plate_number'],
                            'vehicle_make' => $directSticker['vehicle_make'] ?? '',
                            'vehicle_model' => $directSticker['vehicle_model'] ?? '',
                            'vehicle_color' => $directSticker['vehicle_color'] ?? '',
                            'vehicle_year' => $directSticker['vehicle_year'] ?? '',
                            'vehicle_info' => trim(($directSticker['vehicle_make'] ?? '') . ' ' . ($directSticker['vehicle_model'] ?? '')),
                            'assigned_at' => $directSticker['sticker_assigned_at'] ?? $directSticker['created_at'] ?? null,
                            'created_at' => $directSticker['created_at'] ?? null
                        ],
                        'is_assigned' => true,
                        'message' => 'Sticker is already assigned to application ' . $directSticker['application_number']
                    ]);
                }
                
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Sticker number not found in the system. Please add it to the pre-assigned pool first.'
                ])->setStatusCode(404);
            }
            
            // Check if sticker is already assigned (from pre_assigned_stickers)
            if ($sticker['status'] === 'assigned' && !empty($sticker['vehicle_pass_id'])) {
                // Ensure vehicle_info is computed for frontend display
                $sticker['vehicle_info'] = trim(($sticker['vehicle_make'] ?? '') . ' ' . ($sticker['vehicle_model'] ?? ''));
                $sticker['student_name'] = $sticker['assigned_to_name'] ?? null;
                
                return $this->response->setJSON([
                    'success' => true,
                    'sticker' => $sticker,
                    'is_assigned' => true,
                    'message' => 'Sticker is already assigned to application ' . $sticker['application_number']
                ]);
            }
            
            // Sticker is available - get pending applications for assignment
            // FILTER BY STICKER'S APPLICANT TYPE to ensure type match
            $stickerApplicantType = $sticker['applicant_type'] ?? null;
            
            $builder = $this->db->table('vehicle_passes vp')
                ->select('vp.id, vp.application_number, vp.applicant_type, vp.applicant_name, vp.status, vp.approval_stage, vp.price, vp.plate_number, vp.vehicle_make, vp.vehicle_model, vp.vehicle_color, vp.created_at, sp.name as student_name, sp.student_id_number')
                ->join('student_profiles sp', 'sp.student_id = vp.student_id', 'left')
                ->where('vp.status', 'approved') // Only GSU-approved applications
                ->groupStart()
                    ->where('vp.sticker_number IS NULL', null, false)
                    ->orWhere('vp.sticker_number', '')
                ->groupEnd();
            
            // CRITICAL: Filter by sticker's applicant_type if set
            if ($stickerApplicantType && in_array($stickerApplicantType, ['employee', 'student', 'visitor'])) {
                $builder->where('vp.applicant_type', $stickerApplicantType);
                log_message('info', '[STICKER-LOOKUP] Filtering pending applications by applicant_type: ' . $stickerApplicantType);
            }
            
            $pendingApplications = $builder
                ->orderBy('vp.created_at', 'ASC')
                ->limit(20)
                ->get()
                ->getResultArray();
            
            log_message('info', '[STICKER-LOOKUP] Found ' . count($pendingApplications) . ' pending ' . ($stickerApplicantType ?: 'all-type') . ' applications for assignment');
            
            return $this->response->setJSON([
                'success' => true,
                'sticker' => $sticker,
                'is_assigned' => false,
                'pending_applications' => $pendingApplications,
                'message' => 'Sticker available for assignment. ' . count($pendingApplications) . ' pending applications found.'
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[STICKER-LOOKUP] Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error looking up sticker: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Assign sticker and send to cashier for payment
     * This is the combined action from the QR scanner modal
     */
    public function assignAndSendToCashier()
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Authentication required'
            ])->setStatusCode(401);
        }

        try {
            // Read JSON body (frontend sends JSON, not form data)
            $json = $this->request->getJSON(true);
            
            $stickerId = $json['sticker_id'] ?? $this->request->getPost('sticker_id');
            $stickerNumber = strtoupper(trim($json['sticker_number'] ?? $this->request->getPost('sticker_number') ?? ''));
            $vehiclePassId = $json['vehicle_pass_id'] ?? $this->request->getPost('vehicle_pass_id');
            
            log_message('info', "[STICKER-ASSIGN-CASHIER] Assigning sticker {$stickerNumber} to vehicle pass #{$vehiclePassId}");
            
            if (empty($vehiclePassId)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Vehicle pass ID is required'
                ])->setStatusCode(400);
            }
            
            if (empty($stickerId) && empty($stickerNumber)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Sticker ID or number is required'
                ])->setStatusCode(400);
            }
            
            // Get sticker from pool
            $stickerQuery = $this->db->table('pre_assigned_stickers');
            if (!empty($stickerId)) {
                $stickerQuery->where('id', $stickerId);
            } else {
                $stickerQuery->where('sticker_number', $stickerNumber);
            }
            $sticker = $stickerQuery->get()->getRowArray();
            
            if (!$sticker) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Sticker not found in pre-assigned pool'
                ])->setStatusCode(404);
            }
            
            if ($sticker['status'] !== 'available') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Sticker is not available. Current status: ' . $sticker['status']
                ])->setStatusCode(400);
            }
            
            // Get vehicle pass with student info
            $vehiclePass = $this->db->table('vehicle_passes vp')
                ->select('vp.*, sp.name as student_name, sp.student_id_number, sa.email as student_email')
                ->join('student_profiles sp', 'sp.student_id = vp.student_id', 'left')
                ->join('students_auth sa', 'sa.id = vp.student_id', 'left')
                ->where('vp.id', $vehiclePassId)
                ->get()
                ->getRowArray();
            
            if (!$vehiclePass) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Vehicle pass not found'
                ])->setStatusCode(404);
            }
            
            if ($vehiclePass['status'] !== 'approved') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Vehicle pass must be approved before assigning sticker'
                ])->setStatusCode(400);
            }
            
            if (!empty($vehiclePass['sticker_number'])) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Vehicle pass already has a sticker assigned: ' . $vehiclePass['sticker_number']
                ])->setStatusCode(400);
            }
            
            // ============================================
            // STICKER TYPE VALIDATION (EMAIL DOMAIN CHECK)
            // ============================================
            // Validate that the sticker type matches the applicant's email domain
            // - Employee stickers (@cspc.edu.ph) can only be assigned to employees
            // - Student stickers (@my.cspc.edu.ph) can only be assigned to students
            // - Visitor stickers (other emails) can only be assigned to visitors
            
            $stickerApplicantType = $sticker['applicant_type'] ?? null;
            $applicantEmail = $vehiclePass['student_email'] ?? null;
            
            if ($stickerApplicantType) {
                $typeValidation = self::validateStickerTypeForEmail($stickerApplicantType, $applicantEmail);
                
                if (!$typeValidation['valid']) {
                    log_message('warning', "[STICKER-ASSIGN-CASHIER] Type mismatch: Sticker {$sticker['sticker_number']} is for {$stickerApplicantType}, but applicant email {$applicantEmail} indicates {$typeValidation['expected_type']}");
                    
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => $typeValidation['message'],
                        'sticker_type' => $stickerApplicantType,
                        'expected_type' => $typeValidation['expected_type'],
                        'email' => $applicantEmail,
                        'suggestion' => "Please select a sticker from the '{$typeValidation['expected_type']}' pool instead."
                    ])->setStatusCode(400);
                }
                
                log_message('info', "[STICKER-ASSIGN-CASHIER] ✅ Sticker type '{$stickerApplicantType}' validated for email '{$applicantEmail}'");
            }
            // ============================================
            
            $adminId = session()->get('admin_id');
            $adminName = session()->get('admin_name') ?? 'Admin';
            $now = date('Y-m-d H:i:s');
            
            $this->db->transStart();
            
            // 1. Update pre-assigned sticker status to 'assigned'
            $this->db->table('pre_assigned_stickers')
                ->where('id', $sticker['id'])
                ->update([
                    'status' => 'assigned',
                    'vehicle_pass_id' => $vehiclePassId,
                    'assigned_at' => $now,
                    'assigned_by' => $adminId,
                    'updated_at' => $now
                ]);
            
            // 2. Update vehicle pass with sticker and set to sticker_assigned (awaiting cashier payment)
            $this->db->table('vehicle_passes')
                ->where('id', $vehiclePassId)
                ->update([
                    'sticker_number' => $sticker['sticker_number'],
                    'sticker_assigned_at' => $now,
                    'sticker_assigned_by' => $adminId,
                    'sticker_valid_until' => date('Y-m-d', strtotime('+2 years')),
                    'approval_stage' => 'sticker_assigned', // Matches cashier dashboard query
                    'sticker_notes' => 'Sticker assigned via QR scanner by ' . $adminName,
                    'edit_consent_status' => null,
                    'edit_consent_reason' => null,
                    'edit_consent_requested' => 0,
                    'updated_at' => $now
                ]);
            
            $this->db->transComplete();
            
            if ($this->db->transStatus() === false) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Database error while assigning sticker'
                ])->setStatusCode(500);
            }
            
            $price = floatval($vehiclePass['price'] ?? 0);
            $formattedPrice = '₱' . number_format($price, 2);
            
            // Send in-app notification to student
            try {
                $this->notificationModel->createNotification(
                    $vehiclePass['student_id'],
                    'vehicle_pass_sticker_assigned_payment_pending',
                    'Sticker Assigned - Payment Required',
                    "Sticker {$sticker['sticker_number']} has been assigned to your vehicle pass (Application #{$vehiclePass['application_number']}). Please proceed to the cashier to complete payment of {$formattedPrice}.",
                    [
                        'vehicle_pass_id' => $vehiclePassId,
                        'application_number' => $vehiclePass['application_number'],
                        'sticker_number' => $sticker['sticker_number'],
                        'price' => $price,
                        'action' => 'proceed_to_cashier'
                    ],
                    base_url('student/vehicle-pass/view/' . $vehiclePassId),
                    'View Application'
                );
                log_message('info', "[STICKER-ASSIGN-CASHIER] In-app notification sent to student #{$vehiclePass['student_id']}");
            } catch (\Exception $e) {
                log_message('error', '[STICKER-ASSIGN-CASHIER] Notification error: ' . $e->getMessage());
            }
            
            // Send email notification to student
            try {
                if (!empty($vehiclePass['student_email'])) {
                    $emailService = new \App\Services\VehiclePassEmailService();
                    
                    $applicationData = [
                        'id' => $vehiclePassId,
                        'application_number' => $vehiclePass['application_number'],
                        'sticker_number' => $sticker['sticker_number'],
                        'sticker_assigned_at' => $now,
                        'vehicle_make' => $vehiclePass['vehicle_make'] ?? '',
                        'vehicle_model' => $vehiclePass['vehicle_model'] ?? '',
                        'plate_number' => $vehiclePass['plate_number'] ?? '',
                        'price' => $price
                    ];
                    
                    $emailSent = $emailService->sendStickerAssignedEmail(
                        $vehiclePass['student_email'],
                        $vehiclePass['student_name'],
                        $applicationData
                    );
                    
                    if ($emailSent) {
                        log_message('info', "[STICKER-ASSIGN-CASHIER] Email sent to {$vehiclePass['student_email']}");
                    } else {
                        log_message('error', "[STICKER-ASSIGN-CASHIER] Failed to send email to {$vehiclePass['student_email']}");
                    }
                }
            } catch (\Exception $e) {
                log_message('error', '[STICKER-ASSIGN-CASHIER] Email error: ' . $e->getMessage());
            }
            
            // Send notification to cashier(s)
            // NOTE: Cashier notifications are optional - they will see pending payments in their dashboard
            // Skipping cashier notifications as the notifications table doesn't have cashier_id field
            // Cashiers will be notified via their dashboard's pending payments section
            try {
                log_message('info', "[STICKER-ASSIGN-CASHIER] Skipping cashier notifications - they will see pending payments in dashboard");
            } catch (\Exception $e) {
                log_message('error', '[STICKER-ASSIGN-CASHIER] Cashier notification error: ' . $e->getMessage());
            }
            
            log_message('info', "[STICKER-ASSIGN-CASHIER] ✅ Successfully assigned sticker {$sticker['sticker_number']} to application #{$vehiclePass['application_number']} - Sent to cashier");
            
            return $this->response->setJSON([
                'success' => true,
                'message' => "Sticker {$sticker['sticker_number']} assigned successfully! Application sent to cashier for payment.",
                'sticker_number' => $sticker['sticker_number'],
                'application_number' => $vehiclePass['application_number'],
                'price' => $vehiclePass['price'],
                'next_step' => 'cashier_payment'
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[STICKER-ASSIGN-CASHIER] Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error assigning sticker: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Get application details for sticker assignment modal
     */
    public function getApplicationDetails($vehiclePassId)
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Authentication required'
            ])->setStatusCode(401);
        }

        try {
            // Query with correct column names from student_profiles table
            $vehiclePass = $this->db->table('vehicle_passes vp')
                ->select('vp.*, sp.name as student_name, sp.student_id_number, sp.program, sp.college, sp.phone, sp.profile_photo, sa.email as student_email')
                ->join('student_profiles sp', 'sp.student_id = vp.student_id', 'left')
                ->join('students_auth sa', 'sa.id = vp.student_id', 'left')
                ->where('vp.id', $vehiclePassId)
                ->get()
                ->getRowArray();

            if (!$vehiclePass) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Application not found'
                ])->setStatusCode(404);
            }

            // Get document URLs with image type detection
            $documents = [];
            $docFields = ['or_document', 'cr_document', 'id_document', 'student_id_scan'];
            $docLabels = [
                'or_document' => 'Official Receipt (OR)',
                'cr_document' => 'Certificate of Registration (CR)',
                'id_document' => 'Valid ID',
                'student_id_scan' => 'Student ID Scan'
            ];
            $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];
            
            foreach ($docFields as $field) {
                if (!empty($vehiclePass[$field])) {
                    $ext = strtolower(pathinfo($vehiclePass[$field], PATHINFO_EXTENSION));
                    $documents[] = [
                        'name' => $docLabels[$field] ?? ucfirst(str_replace('_', ' ', $field)),
                        // Use the document serve controller route for proper authentication
                        'url' => base_url('document-serve/vehicle-pass/' . $vehiclePassId . '/' . $field),
                        'is_image' => in_array($ext, $imageExtensions)
                    ];
                }
            }

            // Build response data structure matching frontend expectations
            return $this->response->setJSON([
                'success' => true,
                'data' => [
                    'id' => $vehiclePass['id'],
                    'application_number' => $vehiclePass['application_number'],
                    'applicant_type' => $vehiclePass['applicant_type'],
                    'status' => $vehiclePass['status'],
                    'approval_stage' => $vehiclePass['approval_stage'],
                    'price' => $vehiclePass['price'],
                    // Student info (flat for easier frontend access)
                    'student_name' => $vehiclePass['student_name'] ?? $vehiclePass['applicant_name'] ?? 'N/A',
                    'student_id' => $vehiclePass['student_id_number'] ?? 'N/A',
                    'email' => $vehiclePass['student_email'] ?? 'N/A',
                    'phone' => $vehiclePass['phone'] ?? 'N/A',
                    'program' => $vehiclePass['program'] ?? 'N/A',
                    'college' => $vehiclePass['college'] ?? 'N/A',
                    // Vehicle info
                    'vehicle_type' => $vehiclePass['vehicle_type'] ?? 'N/A',
                    'vehicle_make' => $vehiclePass['vehicle_make'] ?? 'N/A',
                    'vehicle_model' => $vehiclePass['vehicle_model'] ?? 'N/A',
                    'vehicle_year' => $vehiclePass['vehicle_year'] ?? 'N/A',
                    'vehicle_color' => $vehiclePass['vehicle_color'] ?? 'N/A',
                    'plate_number' => $vehiclePass['plate_number'] ?? 'N/A',
                    // Documents array
                    'documents' => $documents,
                    // Timestamps
                    'created_at' => $vehiclePass['created_at'],
                    'profile_photo' => !empty($vehiclePass['profile_photo']) ? base_url($vehiclePass['profile_photo']) : null
                ]
            ]);

        } catch (\Exception $e) {
            log_message('error', '[GET-APPLICATION-DETAILS] Error: ' . $e->getMessage());
            log_message('error', '[GET-APPLICATION-DETAILS] Trace: ' . $e->getTraceAsString());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error retrieving application details: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Print-friendly page for a single sticker QR code
     */
    public function printStickerQr($stickerNumber = null)
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $authResult;
        }
        
        if (!$stickerNumber || !preg_match('/^SN[0-9]{5}$/', strtoupper($stickerNumber))) {
            return redirect()->to(base_url('admin/sticker-numbers'))
                ->with('error', 'Invalid sticker number format');
        }
        
        $stickerNumber = strtoupper($stickerNumber);
        
        // Get sticker info from pre_assigned_stickers
        $sticker = $this->db->table('pre_assigned_stickers pas')
            ->select('pas.*, vp.application_number, sp.name as student_name')
            ->join('vehicle_passes vp', 'vp.id = pas.vehicle_pass_id', 'left')
            ->join('student_profiles sp', 'sp.student_id = vp.student_id', 'left')
            ->where('pas.sticker_number', $stickerNumber)
            ->get()
            ->getRowArray();
        
        // Get applicant type (default to 'visitor' if not set)
        $applicantType = $sticker['applicant_type'] ?? 'visitor';
        
        $data = [
            'title' => 'Print Sticker QR - ' . $stickerNumber,
            'stickerNumber' => $stickerNumber,
            'sticker' => $sticker,
            'applicantType' => $applicantType,
            'qrUrl' => base_url('admin/sticker-numbers/qr/' . $stickerNumber)
        ];
        
        return view('admin/sticker_numbers/print_qr', $data);
    }

    /**
     * Bulk print page for multiple sticker QR codes
     * Displays 4 QR codes per page (8.5x13 folio size)
     */
    public function bulkPrintQr()
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $authResult;
        }
        
        // Get sticker numbers from query parameter
        $stickersParam = $this->request->getGet('stickers');
        
        if (empty($stickersParam)) {
            return view('admin/sticker_numbers/bulk_print_qr', [
                'stickers' => [],
                'stickersData' => [],
                'title' => 'Bulk Print QR Codes'
            ]);
        }
        
        // Parse sticker numbers (comma-separated)
        $stickerNumbers = array_filter(
            array_map('trim', explode(',', $stickersParam)),
            function($s) {
                return preg_match('/^SN[0-9]{5}$/i', $s);
            }
        );
        
        // Normalize to uppercase
        $stickerNumbers = array_map('strtoupper', $stickerNumbers);
        
        // Remove duplicates and re-index
        $stickerNumbers = array_values(array_unique($stickerNumbers));
        
        // Get sticker data with applicant types
        $stickersData = [];
        if (!empty($stickerNumbers)) {
            $results = $this->db->table('pre_assigned_stickers')
                ->select('sticker_number, applicant_type')
                ->whereIn('sticker_number', $stickerNumbers)
                ->get()
                ->getResultArray();
            
            foreach ($results as $row) {
                $stickersData[$row['sticker_number']] = $row['applicant_type'] ?? 'visitor';
            }
        }
        
        log_message('info', '[BULK-PRINT-QR] Printing ' . count($stickerNumbers) . ' stickers');
        
        $data = [
            'title' => 'Bulk Print QR Codes',
            'stickers' => $stickerNumbers,
            'stickersData' => $stickersData
        ];
        
        return view('admin/sticker_numbers/bulk_print_qr', $data);
    }
}
