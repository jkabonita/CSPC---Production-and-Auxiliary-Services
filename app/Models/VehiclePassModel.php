<?php

namespace App\Models;

use CodeIgniter\Model;

class VehiclePassModel extends Model
{
    protected $table = 'vehicle_passes';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'student_id',
        'application_number',
        'applicant_type',
        'price',
        'or_number',
        'or_number_entered_at',
        'or_number_entered_by',
        'payment_completed_at',
        'applicant_name',
        'applicant_dob',
        'id_expiry',
        'license_number',
        'address',
        'vehicle_type',
        'vehicle_make',
        'vehicle_model',
        'vehicle_year',
        'vehicle_color',
        'plate_number',
        'or_document',
        'cr_document',
        'id_document',
        'student_id_scan',
        'sticker_placement_proof',
        'sticker_placement_verified',
        'sticker_placement_verified_by',
        'sticker_placement_verified_at',
        'sticker_placement_notes',
        'status',
        'approval_stage',
        'remarks',
        'requires_resubmission',
        'reupload_required_documents',
        'reupload_reason',
        'reviewed_by',
        'reviewed_at',
        'approved_by',
        'approved_at',
        'cancelled_at',
        'qr_code',
        'qr_expires_at',
        'sticker_number',
        'sticker_assigned_at',
        'sticker_assigned_by',
        'sticker_notes',
        'sticker_valid_until',
        'invalidation_reason',
        'invalidated_at',
        'invalidated_by',
        'edit_consent_requested',
        'edit_consent_status',
        'edit_consent_reason',
        'edit_consent_requested_at',
        'edit_consent_reviewed_by',
        'edit_consent_reviewed_at',
        'edit_consent_response'
    ];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    /**
     * Get count of active applications for a student
     * 
     * Active applications are those that are NOT yet fully completed:
     * - Pending applications (waiting for review)
     * - Under review applications
     * - Approved but NOT fully_approved (still in workflow: gsu_approved, sticker_assigned, payment_completed)
     * 
     * Fully approved applications do NOT count toward the limit since they are completed.
     * Cancelled, rejected, expired, and invalid applications also don't count.
     */
    public function getActiveApplicationsCount(int $studentId): int
    {
        return $this->where('student_id', $studentId)
                    ->groupStart()
                        // Pending or under_review applications (any approval_stage)
                        ->whereIn('status', ['pending', 'under_review'])
                        // OR approved applications that are NOT fully_approved yet
                        ->orGroupStart()
                            ->where('status', 'approved')
                            ->groupStart()
                                ->whereIn('approval_stage', ['pending', 'gsu_approved', 'sticker_assigned', 'payment_completed'])
                                ->orWhere('approval_stage IS NULL')
                            ->groupEnd()
                        ->groupEnd()
                    ->groupEnd()
                    ->countAllResults();
    }

    /**
     * Check if student can submit new application (based on limit)
     */
    public function canStudentApply(int $studentId, int $maxApplications = 2): bool
    {
        $activeCount = $this->getActiveApplicationsCount($studentId);
        return $activeCount < $maxApplications;
    }

    /**
     * Get active applications for a student
     * 
     * Active applications are those that count toward the application limit:
     * - Pending applications (waiting for review)
     * - Under review applications  
     * - Approved but NOT fully_approved (still in workflow)
     * 
     * Fully approved passes are excluded as they are completed.
     */
    public function getActiveApplications(int $studentId): array
    {
        return $this->where('student_id', $studentId)
                    ->groupStart()
                        // Pending or under_review applications
                        ->whereIn('status', ['pending', 'under_review'])
                        // OR approved applications that are NOT fully_approved yet
                        ->orGroupStart()
                            ->where('status', 'approved')
                            ->groupStart()
                                ->whereIn('approval_stage', ['pending', 'gsu_approved', 'sticker_assigned', 'payment_completed'])
                                ->orWhere('approval_stage IS NULL')
                            ->groupEnd()
                        ->groupEnd()
                    ->groupEnd()
                    ->orderBy('created_at', 'DESC')
                    ->findAll();
    }

    /**
     * Get applications by student
     */
    public function getByStudentId(int $studentId): array
    {
        return $this->where('student_id', $studentId)
                    ->orderBy('created_at', 'DESC')
                    ->findAll();
    }
    
    /**
     * Get application by application number
     */
    public function getByApplicationNumber(string $applicationNumber): ?array
    {
        return $this->where('application_number', $applicationNumber)->first();
    }
    
    /**
     * Get application by application number with complete student details for QR scanning - Enhanced
     */
    public function getByApplicationNumberWithDetails(string $applicationNumber): ?array
    {
        log_message('info', '[VEHICLE-PASS-MODEL] Searching for application number: ' . $applicationNumber);
        
        $result = $this->select('vehicle_passes.*, 
                             student_profiles.name as student_name, 
                             student_profiles.student_id_number,
                             student_profiles.college,
                             student_profiles.program,
                             student_profiles.phone,
                             students_auth.email as student_email')
                    ->join('student_profiles', 'student_profiles.student_id = vehicle_passes.student_id', 'left')
                    ->join('students_auth', 'students_auth.id = vehicle_passes.student_id', 'left')
                    ->where('vehicle_passes.application_number', $applicationNumber)
                    ->first();
        
        if ($result) {
            log_message('info', '[VEHICLE-PASS-MODEL] Found application - ID: ' . $result['id'] . ', Status: ' . $result['status'] . ', Student: ' . ($result['student_name'] ?? 'N/A'));
        } else {
            log_message('warning', '[VEHICLE-PASS-MODEL] No application found for number: ' . $applicationNumber);
        }
        
        return $result;
    }

    /**
     * Create new vehicle pass application
     */
    public function createApplication(int $studentId, array $data): int
    {
        $applicationNumber = $this->generateUniqueApplicationNumber();
        
        // Validate applicant_type to ensure proper categorization
        $validApplicantTypes = ['student', 'employee', 'non_cspcean'];
        $applicantType = isset($data['applicant_type']) && in_array($data['applicant_type'], $validApplicantTypes) 
                        ? $data['applicant_type'] 
                        : 'student'; // Default to student for safety
        
        $applicationData = [
            'student_id' => $studentId,
            'application_number' => $applicationNumber,
            'applicant_type' => $applicantType,
            'vehicle_type' => $data['vehicle_type'] ?? 'motorcycle', // motorcycle or 4_wheel
            'vehicle_make' => $data['vehicle_make'],
            'vehicle_model' => $data['vehicle_model'],
            'vehicle_year' => $data['vehicle_year'],
            'vehicle_color' => $data['vehicle_color'],
            'plate_number' => $data['plate_number'],
            'status' => 'pending'
        ];
        
        log_message('info', '[VEHICLE-PASS-MODEL] Creating application with applicant_type: ' . $applicantType . ' for student ID: ' . $studentId);

        return $this->insert($applicationData, true);
    }

    /**
     * Generate unique application number with database-level uniqueness check
     */
    public function generateUniqueApplicationNumber(): string
    {
        $maxRetries = 20;
        $attempt = 0;
        $db = \Config\Database::connect();
        
        while ($attempt < $maxRetries) {
            $attempt++;
            
            $prefix = 'VP' . date('Y');
            
            // Different strategies based on attempt number
            if ($attempt <= 5) {
                // Strategy 1: Find the actual maximum sequence number and increment
                $query = "SELECT application_number FROM {$this->table} WHERE application_number LIKE ? ORDER BY application_number DESC LIMIT 1";
                $result = $db->query($query, [$prefix . '%']);
                $row = $result->getRowArray();
                
                if ($row) {
                    // Extract the sequence number from the last application number
                    $lastNumber = $row['application_number'];
                    $sequence = (int)substr($lastNumber, strlen($prefix));
                    $newSequence = $sequence + 1;
                } else {
                    // No existing records, start with 1
                    $newSequence = 1;
                }
                
                $candidateNumber = $prefix . str_pad($newSequence, 4, '0', STR_PAD_LEFT);
                
            } elseif ($attempt <= 10) {
                // Strategy 2: Use microsecond timestamp
                $microtime = (int)(microtime(true) * 1000000) % 10000;
                $candidateNumber = $prefix . str_pad($microtime, 4, '0', STR_PAD_LEFT);
                
            } elseif ($attempt <= 15) {
                // Strategy 3: Random with time component
                $random = mt_rand(1000, 9999);
                $candidateNumber = $prefix . $random;
                
            } else {
                // Strategy 4: Full timestamp with attempt number (ultimate fallback)
                $timestamp = date('mdHis');
                $candidateNumber = $prefix . substr($timestamp . str_pad($attempt, 2, '0', STR_PAD_LEFT), -4);
            }
            
            // Use database-level check for uniqueness with row locking
            $db->transStart();
            try {
                $query = "SELECT COUNT(*) as count FROM {$this->table} WHERE application_number = ? FOR UPDATE";
                $result = $db->query($query, [$candidateNumber]);
                $row = $result->getRowArray();
                
                if ($row['count'] == 0) {
                    // Number is unique, commit the transaction
                    $db->transCommit();
                    log_message('info', "Generated unique application number: {$candidateNumber} on attempt {$attempt} using strategy " . ceil($attempt/5));
                    return $candidateNumber;
                }
                
                $db->transCommit();
                
            } catch (\Exception $e) {
                $db->transRollback();
                log_message('error', 'Error checking application number uniqueness: ' . $e->getMessage());
            }
            
            log_message('warning', "Application number {$candidateNumber} already exists, retrying... (attempt {$attempt})");
            
            // Progressive backoff: wait longer on more attempts
            $waitTime = min($attempt * 5000, 50000); // 5ms to 50ms
            usleep(mt_rand($waitTime/2, $waitTime));
        }
        
        // Ultimate fallback: Use timestamp with PID and random to ensure uniqueness
        $fallbackNumber = $prefix . substr(date('mdHis') . getmypid() . mt_rand(10, 99), -8);
        log_message('error', "Failed to generate unique application number after {$maxRetries} attempts, using ultimate fallback: {$fallbackNumber}");
        
        return $fallbackNumber;
    }

    /**
     * Update application status
     */
    public function updateStatus(int $applicationId, string $status, string $remarks = null, int $reviewerId = null): bool
    {
        $data = [
            'status' => $status,
            'remarks' => $remarks,
            'reviewed_by' => $reviewerId,
            'reviewed_at' => date('Y-m-d H:i:s')
        ];

        if ($status === 'approved') {
            $data['approved_by'] = $reviewerId;
            $data['approved_at'] = date('Y-m-d H:i:s');
            // Set QR code expiration to 7 days from approval
            $data['qr_expires_at'] = date('Y-m-d H:i:s', strtotime('+7 days'));
        }

        return $this->update($applicationId, $data);
    }

    /**
     * Update application status with resubmission flag
     */
    public function updateStatusWithResubmission(int $applicationId, string $status, string $remarks = null, int $reviewerId = null, bool $requiresResubmission = false): bool
    {
        $data = [
            'status' => $status,
            'remarks' => $remarks,
            'requires_resubmission' => $requiresResubmission,
            'reviewed_by' => $reviewerId,
            'reviewed_at' => date('Y-m-d H:i:s')
        ];

        if ($status === 'approved') {
            $data['approved_by'] = $reviewerId;
            $data['approved_at'] = date('Y-m-d H:i:s');
            // Set QR code expiration to 7 days from approval
            $data['qr_expires_at'] = date('Y-m-d H:i:s', strtotime('+7 days'));
            // Clear resubmission requirement when approved
            $data['requires_resubmission'] = false;
        }

        return $this->update($applicationId, $data);
    }

    /**
     * Get applications with student details
     */
    public function getApplicationsWithStudentDetails(array $filters = []): array
    {
        $builder = $this->select('vehicle_passes.*, 
                                student_profiles.name, 
                                student_profiles.student_id_number,
                                student_profiles.college,
                                student_profiles.program,
                                student_profiles.phone,
                                students_auth.email')
                        ->join('student_profiles', 'student_profiles.student_id = vehicle_passes.student_id')
                        ->join('students_auth', 'students_auth.id = vehicle_passes.student_id');

        if (!empty($filters['status'])) {
            $builder->where('vehicle_passes.status', $filters['status']);
        }

        if (!empty($filters['applicant_type'])) {
            // Handle new non_cspcean type and maintain backward compatibility
            $validTypes = ['student', 'employee', 'non_cspcean'];
            if (in_array($filters['applicant_type'], $validTypes)) {
                $builder->where('vehicle_passes.applicant_type', $filters['applicant_type']);
            }
        }

        return $builder->orderBy('vehicle_passes.created_at', 'DESC')->findAll();
    }

    /**
     * Get statistics - Optimized with single query and proper logging
     */
    public function getStatistics(): array
    {
        log_message('info', '[VEHICLE-PASS-STATS] Calculating statistics...');
        
        try {
            // Get total count first
            $db = \Config\Database::connect();
            $totalQuery = $db->query("SELECT COUNT(*) as total FROM {$this->table}");
            $totalResult = $totalQuery->getRow();
            $total = (int)($totalResult->total ?? 0);
            
            log_message('info', '[VEHICLE-PASS-STATS] Total applications: ' . $total);
            
            // Get status distribution in a single query
            $statusQuery = $db->query("
                SELECT 
                    status,
                    COUNT(*) as count
                FROM {$this->table} 
                GROUP BY status
            ");
            $statusResults = $statusQuery->getResultArray();
            
            // Initialize all possible statuses with 0
            $statistics = [
                'total_applications' => $total,
                'pending' => 0,
                'under_review' => 0,
                'approved' => 0,
                'rejected' => 0,
                'cancelled' => 0,
                'expired' => 0,
                'invalid' => 0
            ];
            
            // Fill in actual counts
            foreach ($statusResults as $row) {
                $status = $row['status'] ?? 'unknown';
                $count = (int)$row['count'];
                
                if (isset($statistics[$status])) {
                    $statistics[$status] = $count;
                }
                
                log_message('info', "[VEHICLE-PASS-STATS] Status '{$status}': {$count}");
            }
            
            // Verify total matches sum of individual counts
            $calculatedTotal = array_sum(array_slice($statistics, 1)); // Exclude total_applications from sum
            if ($calculatedTotal !== $total) {
                log_message('warning', "[VEHICLE-PASS-STATS] Total mismatch - DB total: {$total}, Calculated total: {$calculatedTotal}");
            }
            
            log_message('info', '[VEHICLE-PASS-STATS] Final statistics: ' . json_encode($statistics));
            return $statistics;
            
        } catch (\Exception $e) {
            log_message('error', '[VEHICLE-PASS-STATS] Error calculating statistics: ' . $e->getMessage());
            
            // Fallback to basic counting if optimized method fails
            $fallback = [
                'total_applications' => 0,
                'pending' => 0,
                'under_review' => 0,
                'approved' => 0,
                'rejected' => 0,
                'cancelled' => 0,
                'expired' => 0,
                'invalid' => 0
            ];
            
            try {
                $fallback['total_applications'] = $this->countAllResults();
                log_message('info', '[VEHICLE-PASS-STATS] Using fallback method, total: ' . $fallback['total_applications']);
            } catch (\Exception $e2) {
                log_message('error', '[VEHICLE-PASS-STATS] Fallback also failed: ' . $e2->getMessage());
            }
            
            return $fallback;
        }
    }

    /**
     * Check if plate number already exists
     */
    public function plateNumberExists(string $plateNumber, int $excludeId = null): bool
    {
        $builder = $this->where('plate_number', $plateNumber)
                        ->whereNotIn('status', ['rejected', 'cancelled']);
        
        if ($excludeId) {
            $builder->where('id !=', $excludeId);
        }

        return $builder->countAllResults() > 0;
    }

    /**
     * Test method to generate and verify application number generation
     * (Can be removed in production)
     */
    public function testGenerateApplicationNumber(): array
    {
        $attempts = [];
        
        for ($i = 1; $i <= 3; $i++) {
            $startTime = microtime(true);
            $applicationNumber = $this->generateUniqueApplicationNumber();
            $endTime = microtime(true);
            
            $attempts[] = [
                'attempt' => $i,
                'number' => $applicationNumber,
                'time_ms' => round(($endTime - $startTime) * 1000, 2),
                'exists' => $this->where('application_number', $applicationNumber)->first() ? true : false
            ];
            
            // Small delay between attempts
            usleep(10000); // 10ms
        }
        
        return $attempts;
    }

    /**
     * Invalidate a vehicle pass with reason
     */
    public function invalidateVehiclePass(int $vehiclePassId, string $reason, int $invalidatedBy): bool
    {
        $data = [
            'status' => 'invalid',
            'invalidation_reason' => $reason,
            'invalidated_at' => date('Y-m-d H:i:s'),
            'invalidated_by' => $invalidatedBy
        ];

        $updated = $this->update($vehiclePassId, $data);
        
        if ($updated) {
            log_message('info', '[VEHICLE-PASS-INVALIDATION] Vehicle pass ID ' . $vehiclePassId . 
                        ' invalidated by admin ID ' . $invalidatedBy . 
                        ' with reason: ' . $reason);
        }
        
        return $updated;
    }

    /**
     * Generate automatic sticker number based on applicant type
     * 
     * @param string $applicantType - 'student', 'employee', or 'non_cspcean'
     * @return string - Generated sticker number (e.g., STD-2025-0001, EMP-2025-0001, VST-2025-0001)
     */
    public function generateStickerNumber(string $applicantType): string
    {
        // Determine prefix based on applicant type
        $prefixMap = [
            'student' => 'STD',
            'employee' => 'EMP',
            'non_cspcean' => 'VST' // Visitor
        ];
        
        $prefix = $prefixMap[$applicantType] ?? 'STD'; // Default to STD if unknown type
        $year = date('Y');
        $fullPrefix = $prefix . '-' . $year . '-';
        
        $db = \Config\Database::connect();
        $maxRetries = 20;
        $attempt = 0;
        
        while ($attempt < $maxRetries) {
            $attempt++;
            
            try {
                // Find the highest sequence number for this prefix and year
                $query = "SELECT sticker_number FROM {$this->table} 
                          WHERE sticker_number LIKE ? 
                          AND sticker_number IS NOT NULL 
                          ORDER BY sticker_number DESC 
                          LIMIT 1";
                          
                $result = $db->query($query, [$fullPrefix . '%']);
                $row = $result->getRowArray();
                
                if ($row && !empty($row['sticker_number'])) {
                    // Extract the sequence number from the last sticker
                    $lastSticker = $row['sticker_number'];
                    // Extract sequence: STD-2025-0001 -> 0001
                    $parts = explode('-', $lastSticker);
                    $sequence = isset($parts[2]) ? (int)$parts[2] : 0;
                    $newSequence = $sequence + 1;
                } else {
                    // No existing sticker with this prefix and year, start with 1
                    $newSequence = 1;
                }
                
                // Generate candidate sticker number
                $candidateSticker = $fullPrefix . str_pad($newSequence, 4, '0', STR_PAD_LEFT);
                
                // Check for uniqueness with row locking
                $db->transStart();
                
                $checkQuery = "SELECT COUNT(*) as count FROM {$this->table} 
                               WHERE sticker_number = ? FOR UPDATE";
                $checkResult = $db->query($checkQuery, [$candidateSticker]);
                $checkRow = $checkResult->getRowArray();
                
                if ($checkRow['count'] == 0) {
                    // Sticker number is unique
                    $db->transCommit();
                    log_message('info', "[STICKER-GEN] Generated sticker number: {$candidateSticker} for type {$applicantType} on attempt {$attempt}");
                    return $candidateSticker;
                }
                
                $db->transCommit();
                log_message('warning', "[STICKER-GEN] Sticker {$candidateSticker} already exists, retrying... (attempt {$attempt})");
                
            } catch (\Exception $e) {
                $db->transRollback();
                log_message('error', '[STICKER-GEN] Error generating sticker number: ' . $e->getMessage());
            }
            
            // Small delay before retry
            usleep(mt_rand(5000, 10000)); // 5-10ms
        }
        
        // Fallback: use timestamp-based unique identifier
        $fallbackSticker = $fullPrefix . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
        log_message('error', "[STICKER-GEN] Failed after {$maxRetries} attempts, using fallback: {$fallbackSticker}");
        
        return $fallbackSticker;
    }
    
    /**
     * Check if sticker number already exists (excluding specific vehicle pass ID and invalid statuses)
     * 
     * @param string $stickerNumber
     * @param int|null $excludeVehiclePassId
     * @return bool
     */
    public function stickerNumberExists(string $stickerNumber, ?int $excludeVehiclePassId = null): bool
    {
        $builder = $this->where('sticker_number', $stickerNumber)
                        ->whereNotIn('status', ['rejected', 'cancelled', 'invalid']);
        
        if ($excludeVehiclePassId) {
            $builder->where('id !=', $excludeVehiclePassId);
        }
        
        return $builder->countAllResults() > 0;
    }

    /**
     * Find vehicle pass by sticker number (excluding invalid ones by default)
     */
    public function findByStickerNumber(string $stickerNumber, bool $includeInvalid = false): ?array
    {
        $builder = $this->where('sticker_number', $stickerNumber);
        
        if (!$includeInvalid) {
            $builder->where('status !=', 'invalid');
        }
        
        return $builder->first();
    }

    /**
     * Get all vehicle passes with a specific sticker number (including invalid ones)
     */
    public function getStickerHistory(string $stickerNumber): array
    {
        return $this->select('vehicle_passes.*, 
                            student_profiles.name as student_name, 
                            student_profiles.student_id_number,
                            students_auth.email as student_email')
                    ->join('student_profiles', 'student_profiles.student_id = vehicle_passes.student_id')
                    ->join('students_auth', 'students_auth.id = vehicle_passes.student_id')
                    ->where('sticker_number', $stickerNumber)
                    ->orderBy('sticker_assigned_at', 'DESC')
                    ->findAll();
    }

    /**
     * Check and update expired QR codes for vehicle passes (on-the-fly validation)
     * This method automatically cancels passes when QR code expires without payment
     * 
     * @param int|null $studentId Optional - check only for specific student
     * @return array Statistics about updated passes
     */
    public function checkAndExpireQRCodes(?int $studentId = null): array
    {
        $now = date('Y-m-d H:i:s');
        $stats = ['checked' => 0, 'cancelled' => 0, 'passes' => []];
        
        try {
            // Build query for partially approved passes with expired QR and no payment
            $builder = $this->builder();
            $builder->where('status', 'approved')
                    ->whereIn('approval_stage', ['gsu_approved', 'sticker_assigned', 'payment_completed'])
                    ->where('qr_expires_at IS NOT NULL')
                    ->where('qr_expires_at <', $now)
                    ->where('or_number IS NULL'); // No payment made
            
            if ($studentId !== null) {
                $builder->where('student_id', $studentId);
            }
            
            $expiredPasses = $builder->get()->getResultArray();
            $stats['checked'] = count($expiredPasses);
            
            foreach ($expiredPasses as $pass) {
                // Update pass status to cancelled
                $this->update($pass['id'], [
                    'status' => 'cancelled',
                    'cancelled_at' => $now,
                    'remarks' => ($pass['remarks'] ? $pass['remarks'] . ' | ' : '') . 'Automatically cancelled - QR code expired without payment'
                ]);
                
                $stats['cancelled']++;
                $stats['passes'][] = $pass['application_number'];
                
                // Create notification for the student
                $this->createQRExpirationNotification($pass);
                
                log_message('info', "[VP-QR-EXPIRATION] Vehicle pass {$pass['application_number']} cancelled (QR expired at {$pass['qr_expires_at']})");
            }
            
            if ($stats['cancelled'] > 0) {
                log_message('info', "[VP-QR-EXPIRATION] Auto-cancelled {$stats['cancelled']} vehicle passes with expired QR codes");
            }
            
        } catch (\Exception $e) {
            log_message('error', '[VP-QR-EXPIRATION] Error checking expired QR codes: ' . $e->getMessage());
        }
        
        return $stats;
    }

    /**
     * Check and update expired stickers for fully approved passes (on-the-fly validation)
     * This method marks passes as expired when sticker validity date has passed
     * 
     * @param int|null $studentId Optional - check only for specific student
     * @return array Statistics about updated passes
     */
    public function checkAndExpireStickers(?int $studentId = null): array
    {
        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');
        $stats = ['checked' => 0, 'expired' => 0, 'passes' => []];
        
        try {
            // Build query for fully approved passes with expired sticker validity
            $builder = $this->builder();
            $builder->where('status', 'approved')
                    ->where('approval_stage', 'fully_approved')
                    ->where('sticker_valid_until IS NOT NULL')
                    ->where('sticker_valid_until <', $today);
            
            if ($studentId !== null) {
                $builder->where('student_id', $studentId);
            }
            
            $expiredPasses = $builder->get()->getResultArray();
            $stats['checked'] = count($expiredPasses);
            
            foreach ($expiredPasses as $pass) {
                // Update pass status to expired
                $this->update($pass['id'], [
                    'status' => 'expired',
                    'remarks' => ($pass['remarks'] ? $pass['remarks'] . ' | ' : '') . 'Sticker validity expired on ' . $pass['sticker_valid_until']
                ]);
                
                $stats['expired']++;
                $stats['passes'][] = $pass['application_number'];
                
                // Create notification for the student
                $this->createStickerExpirationNotification($pass);
                
                log_message('info', "[VP-STICKER-EXPIRATION] Vehicle pass {$pass['application_number']} expired (sticker valid until {$pass['sticker_valid_until']})");
            }
            
            if ($stats['expired'] > 0) {
                log_message('info', "[VP-STICKER-EXPIRATION] Auto-expired {$stats['expired']} vehicle passes with expired stickers");
            }
            
        } catch (\Exception $e) {
            log_message('error', '[VP-STICKER-EXPIRATION] Error checking expired stickers: ' . $e->getMessage());
        }
        
        return $stats;
    }

    /**
     * Check single vehicle pass expiration status and update if needed
     * 
     * @param int $passId The vehicle pass ID to check
     * @return array|null The pass data (updated if expired), or null if not found
     */
    public function checkAndGetPass(int $passId): ?array
    {
        $pass = $this->find($passId);
        
        if (!$pass) {
            return null;
        }
        
        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');
        $updated = false;
        
        // Check 1: QR code expired for stages before full approval (no payment)
        if ($pass['status'] === 'approved' && 
            in_array($pass['approval_stage'], ['gsu_approved', 'sticker_assigned', 'payment_completed']) &&
            !empty($pass['qr_expires_at']) && 
            strtotime($pass['qr_expires_at']) < time() &&
            empty($pass['or_number'])) {
            
            $this->update($passId, [
                'status' => 'cancelled',
                'cancelled_at' => $now,
                'remarks' => ($pass['remarks'] ? $pass['remarks'] . ' | ' : '') . 'Automatically cancelled - QR code expired without payment'
            ]);
            
            $this->createQRExpirationNotification($pass);
            log_message('info', "[VP-QR-EXPIRATION] Vehicle pass {$pass['application_number']} cancelled on access");
            $updated = true;
        }
        
        // Check 2: Sticker validity expired for fully approved
        if (!$updated && 
            $pass['status'] === 'approved' && 
            $pass['approval_stage'] === 'fully_approved' &&
            !empty($pass['sticker_valid_until']) && 
            $pass['sticker_valid_until'] < $today) {
            
            $this->update($passId, [
                'status' => 'expired',
                'remarks' => ($pass['remarks'] ? $pass['remarks'] . ' | ' : '') . 'Sticker validity expired on ' . $pass['sticker_valid_until']
            ]);
            
            $this->createStickerExpirationNotification($pass);
            log_message('info', "[VP-STICKER-EXPIRATION] Vehicle pass {$pass['application_number']} expired on access");
            $updated = true;
        }
        
        // Return updated pass if changes were made
        return $updated ? $this->find($passId) : $pass;
    }

    /**
     * Create notification for QR code expiration (vehicle pass)
     * 
     * @param array $pass The vehicle pass data
     */
    protected function createQRExpirationNotification(array $pass): void
    {
        try {
            $notificationModel = new \App\Models\NotificationModel();
            $notificationModel->insert([
                'student_id' => $pass['student_id'],
                'type' => 'vehicle_pass_cancelled',
                'title' => 'Vehicle Pass Application Cancelled',
                'message' => "Your vehicle pass application #{$pass['application_number']} has been cancelled. The QR code payment window has expired without payment. Please submit a new application if you still need a vehicle pass.",
                'data' => json_encode([
                    'vehicle_pass_id' => $pass['id'],
                    'application_number' => $pass['application_number'],
                    'cancelled_at' => date('Y-m-d H:i:s')
                ]),
                'is_read' => 0,
                'created_at' => date('Y-m-d H:i:s')
            ]);
        } catch (\Exception $e) {
            log_message('error', '[VP-QR-EXPIRATION] Failed to create QR expiration notification: ' . $e->getMessage());
        }
    }

    /**
     * Create notification for sticker validity expiration
     * 
     * @param array $pass The vehicle pass data
     */
    protected function createStickerExpirationNotification(array $pass): void
    {
        try {
            $notificationModel = new \App\Models\NotificationModel();
            $notificationModel->insert([
                'student_id' => $pass['student_id'],
                'type' => 'vehicle_pass_expired',
                'title' => 'Vehicle Pass Sticker Expired',
                'message' => "Your vehicle pass sticker #{$pass['sticker_number']} has expired as of {$pass['sticker_valid_until']}. Please submit a new application to renew your vehicle pass.",
                'data' => json_encode([
                    'vehicle_pass_id' => $pass['id'],
                    'application_number' => $pass['application_number'],
                    'sticker_number' => $pass['sticker_number'],
                    'expired_at' => date('Y-m-d H:i:s')
                ]),
                'is_read' => 0,
                'created_at' => date('Y-m-d H:i:s')
            ]);
        } catch (\Exception $e) {
            log_message('error', '[VP-STICKER-EXPIRATION] Failed to create sticker expiration notification: ' . $e->getMessage());
        }
    }

    /**
     * Get vehicle passes for student with automatic expiration check
     * Use this instead of direct getByStudentId for student-facing views
     * 
     * @param int $studentId The student ID
     * @return array Passes with expiration status updated
     */
    public function getStudentPassesWithExpirationCheck(int $studentId): array
    {
        // First, check and update any expired QR codes
        $this->checkAndExpireQRCodes($studentId);
        
        // Then, check and update any expired stickers
        $this->checkAndExpireStickers($studentId);
        
        // Return all passes for the student
        return $this->getByStudentId($studentId);
    }

    /**
     * Run all expiration checks (for use in controllers/scheduled tasks)
     * This is a comprehensive check that runs all expiration validations
     * 
     * @param int|null $studentId Optional - check only for specific student
     * @return array Combined statistics
     */
    public function runAllExpirationChecks(?int $studentId = null): array
    {
        $qrStats = $this->checkAndExpireQRCodes($studentId);
        $stickerStats = $this->checkAndExpireStickers($studentId);
        
        return [
            'qr_codes' => $qrStats,
            'stickers' => $stickerStats,
            'total_updated' => $qrStats['cancelled'] + $stickerStats['expired']
        ];
    }

    // ========================================
    // REPORTS METHODS (for VehiclePassReports)
    // ========================================

    /**
     * Get reports data with student details and filtering
     * Used by VehiclePassReports::getData()
     * 
     * @param array $filters - ['date_from', 'date_to', 'status', 'applicant_type']
     * @return array
     */
    public function getReportsData(array $filters = []): array
    {
        $builder = $this->select('
            vehicle_passes.*,
            student_profiles.name as student_name,
            student_profiles.student_id_number,
            students_auth.email
        ')
        ->join('student_profiles', 'student_profiles.student_id = vehicle_passes.student_id', 'left')
        ->join('students_auth', 'students_auth.id = vehicle_passes.student_id', 'left');

        // Apply filters
        if (!empty($filters['date_from'])) {
            $builder->where('DATE(vehicle_passes.created_at) >=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $builder->where('DATE(vehicle_passes.created_at) <=', $filters['date_to']);
        }
        if (!empty($filters['status'])) {
            $builder->where('vehicle_passes.status', $filters['status']);
        }
        if (!empty($filters['applicant_type'])) {
            $builder->where('vehicle_passes.applicant_type', $filters['applicant_type']);
        }

        return $builder->orderBy('vehicle_passes.created_at', 'DESC')->findAll();
    }

    /**
     * Get comprehensive statistics for date range
     * Used by VehiclePassReports::getStats()
     * 
     * @param string $startDate
     * @param string $endDate
     * @return array
     */
    public function getComprehensiveStats(string $startDate, string $endDate): array
    {
        $db = \Config\Database::connect();

        $query = $db->query("
            SELECT 
                COUNT(*) as total_applications,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_count,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_count,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_count,
                SUM(CASE WHEN applicant_type = 'student' THEN 1 ELSE 0 END) as student_count,
                SUM(CASE WHEN applicant_type = 'employee' THEN 1 ELSE 0 END) as employee_count,
                SUM(CASE WHEN applicant_type = 'visitor' OR applicant_type = 'non_cspcean' THEN 1 ELSE 0 END) as visitor_count,
                SUM(CASE WHEN approval_stage = 'partially_approved' THEN 1 ELSE 0 END) as partial_approved_count,
                SUM(CASE WHEN approval_stage = 'fully_approved' THEN 1 ELSE 0 END) as fully_approved_count,
                COALESCE(SUM(CASE WHEN status = 'approved' AND sticker_number IS NOT NULL THEN price ELSE 0 END), 0) as total_revenue,
                COALESCE(AVG(CASE WHEN status = 'approved' AND sticker_number IS NOT NULL THEN price ELSE NULL END), 0) as avg_price,
                SUM(CASE WHEN status = 'approved' AND sticker_number IS NOT NULL AND applicant_type = 'student' THEN COALESCE(price, 0) ELSE 0 END) as student_revenue,
                SUM(CASE WHEN status = 'approved' AND sticker_number IS NOT NULL AND applicant_type = 'employee' THEN COALESCE(price, 0) ELSE 0 END) as employee_revenue,
                SUM(CASE WHEN status = 'approved' AND sticker_number IS NOT NULL AND (applicant_type = 'visitor' OR applicant_type = 'non_cspcean') THEN COALESCE(price, 0) ELSE 0 END) as visitor_revenue
            FROM {$this->table}
            WHERE DATE(created_at) BETWEEN ? AND ?
        ", [$startDate, $endDate]);
        
        return $query->getRowArray() ?? [];
    }

    /**
     * Get this month's statistics
     * Used by VehiclePassReports::getStats()
     * 
     * @return array
     */
    public function getThisMonthStats(): array
    {
        $db = \Config\Database::connect();

        $query = $db->query("
            SELECT 
                COUNT(*) as this_month_applications,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as this_month_approved,
                COALESCE(SUM(CASE WHEN status = 'approved' AND sticker_number IS NOT NULL THEN price ELSE 0 END), 0) as this_month_revenue
            FROM {$this->table}
            WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?
        ", [date('m'), date('Y')]);
        
        return $query->getRowArray() ?? [];
    }

    /**
     * Get count of active passes (approved with stickers)
     * 
     * @return int
     */
    public function getActivePassesCount(): int
    {
        return $this->where('status', 'approved')
                    ->where('sticker_number IS NOT NULL')
                    ->countAllResults();
    }

    /**
     * Get average processing time in days
     * 
     * @param string $startDate
     * @param string $endDate
     * @return float
     */
    public function getAverageProcessingDays(string $startDate, string $endDate): float
    {
        $db = \Config\Database::connect();

        $query = $db->query("
            SELECT AVG(DATEDIFF(approved_at, created_at)) as avg_processing_days
            FROM {$this->table}
            WHERE status = 'approved' 
            AND approved_at IS NOT NULL
            AND DATE(created_at) BETWEEN ? AND ?
        ", [$startDate, $endDate]);
        
        $result = $query->getRowArray();
        return $result['avg_processing_days'] ? round((float)$result['avg_processing_days'], 1) : 0.0;
    }

    /**
     * Get applicant type breakdown for charts
     * 
     * @param string $startDate
     * @param string $endDate
     * @return array
     */
    public function getApplicantTypeBreakdown(string $startDate, string $endDate): array
    {
        $db = \Config\Database::connect();

        $query = $db->query("
            SELECT 
                applicant_type,
                COUNT(*) as count,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                COALESCE(SUM(CASE WHEN status = 'approved' AND sticker_number IS NOT NULL THEN price ELSE 0 END), 0) as revenue
            FROM {$this->table}
            WHERE DATE(created_at) BETWEEN ? AND ?
            GROUP BY applicant_type
        ", [$startDate, $endDate]);

        return $query->getResultArray();
    }

    /**
     * Get daily trends for charts
     * 
     * @param string $startDate
     * @param string $endDate
     * @return array
     */
    public function getDailyTrends(string $startDate, string $endDate): array
    {
        $db = \Config\Database::connect();

        $query = $db->query("
            SELECT 
                DATE(created_at) as date,
                COUNT(*) as applications,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                COALESCE(SUM(CASE WHEN status = 'approved' THEN price ELSE 0 END), 0) as revenue
            FROM {$this->table}
            WHERE DATE(created_at) BETWEEN ? AND ?
            GROUP BY DATE(created_at)
            ORDER BY DATE(created_at) ASC
        ", [$startDate, $endDate]);

        return $query->getResultArray();
    }

    /**
     * Get application details by ID with student info
     * 
     * @param int $id
     * @return array|null
     */
    public function getApplicationDetailsById(int $id): ?array
    {
        return $this->select('
            vehicle_passes.*,
            student_profiles.name as student_name,
            student_profiles.student_id_number,
            student_profiles.college,
            student_profiles.program,
            student_profiles.phone as student_phone,
            student_profiles.address as student_address,
            students_auth.email as student_email
        ')
        ->join('student_profiles', 'student_profiles.student_id = vehicle_passes.student_id', 'left')
        ->join('students_auth', 'students_auth.id = vehicle_passes.student_id', 'left')
        ->where('vehicle_passes.id', $id)
        ->first();
    }

    /**
     * Get export data with filters
     * Used by VehiclePassReports::export() and exportPDF()
     * 
     * @param array $filters - ['date_from', 'date_to', 'status', 'applicant_type']
     * @param array $selectFields - Fields to select (default for CSV export)
     * @return array
     */
    public function getExportData(array $filters = [], array $selectFields = []): array
    {
        if (empty($selectFields)) {
            $selectFields = [
                'vehicle_passes.id',
                'vehicle_passes.application_number',
                'vehicle_passes.applicant_type',
                'vehicle_passes.vehicle_make',
                'vehicle_passes.vehicle_model',
                'vehicle_passes.plate_number',
                'vehicle_passes.sticker_number',
                'vehicle_passes.sticker_assigned_at',
                'vehicle_passes.price',
                'vehicle_passes.or_number',
                'vehicle_passes.status',
                'vehicle_passes.approval_stage',
                'vehicle_passes.approved_at',
                'vehicle_passes.created_at',
                'student_profiles.name as student_name',
                'student_profiles.student_id_number',
                'student_profiles.college',
                'students_auth.email as student_email'
            ];
        }

        $builder = $this->select(implode(',', $selectFields))
                        ->join('student_profiles', 'student_profiles.student_id = vehicle_passes.student_id', 'left')
                        ->join('students_auth', 'students_auth.id = vehicle_passes.student_id', 'left');

        // Apply filters
        if (!empty($filters['date_from'])) {
            $builder->where('DATE(vehicle_passes.created_at) >=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $builder->where('DATE(vehicle_passes.created_at) <=', $filters['date_to']);
        }
        if (!empty($filters['status'])) {
            $builder->where('vehicle_passes.status', $filters['status']);
        }
        if (!empty($filters['applicant_type'])) {
            $builder->where('vehicle_passes.applicant_type', $filters['applicant_type']);
        }

        return $builder->orderBy('vehicle_passes.created_at', 'DESC')->findAll();
    }
}