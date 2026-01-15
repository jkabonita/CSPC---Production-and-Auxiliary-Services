<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * StickerTransferModel
 * 
 * Handles sticker transfer records for vehicle passes.
 * When a sticker is transferred from one vehicle/student to another,
 * this model tracks the transfer history.
 */
class StickerTransferModel extends Model
{
    protected $table = 'sticker_transfers';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'transfer_number',
        'sticker_number',
        'from_vehicle_pass_id',
        'from_plate_number',
        'from_student_id',
        'to_vehicle_pass_id',
        'to_plate_number',
        'to_student_id',
        'transfer_type',
        'transfer_reason',
        'requested_by',
        'requested_at',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
        'admin_notes',
        'created_at',
        'updated_at'
    ];
    
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    
    protected $validationRules = [
        'from_vehicle_pass_id' => 'required|integer',
        'sticker_number' => 'required|max_length[50]',
        'transfer_reason' => 'permit_empty|max_length[500]',
        'requested_by' => 'required|integer'
    ];

    /**
     * Get transfer history for a sticker
     */
    public function getStickerTransferHistory(string $stickerNumber): array
    {
        return $this->where('sticker_number', $stickerNumber)
                    ->orderBy('requested_at', 'DESC')
                    ->findAll();
    }

    /**
     * Get transfer history for a vehicle pass
     */
    public function getVehiclePassTransfers(int $vehiclePassId): array
    {
        return $this->groupStart()
                        ->where('from_vehicle_pass_id', $vehiclePassId)
                        ->orWhere('to_vehicle_pass_id', $vehiclePassId)
                    ->groupEnd()
                    ->orderBy('requested_at', 'DESC')
                    ->findAll();
    }

    /**
     * Create a sticker transfer record
     */
    public function createTransfer(array $data): int|bool
    {
        $transferData = [
            'from_vehicle_pass_id' => $data['from_vehicle_pass_id'],
            'to_vehicle_pass_id' => $data['to_vehicle_pass_id'] ?? null,
            'sticker_number' => $data['sticker_number'],
            'transfer_reason' => $data['transfer_reason'] ?? null,
            'admin_notes' => $data['admin_notes'] ?? null,
            'requested_by' => $data['requested_by'],
            'requested_at' => date('Y-m-d H:i:s'),
            'status' => $data['status'] ?? 'pending'
        ];

        return $this->insert($transferData, true);
    }

    /**
     * Approve a sticker transfer
     */
    public function approveTransfer(int $transferId, int $reviewedBy): bool
    {
        return $this->update($transferId, [
            'status' => 'approved',
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * Reject a sticker transfer
     */
    public function rejectTransfer(int $transferId, int $rejectedBy, string $reason = null): bool
    {
        return $this->update($transferId, [
            'status' => 'rejected',
            'reviewed_by' => $rejectedBy,
            'reviewed_at' => date('Y-m-d H:i:s'),
            'rejection_reason' => $reason
        ]);
    }

    /**
     * Get pending transfers
     */
    public function getPendingTransfers(): array
    {
        return $this->where('status', 'pending')
                    ->orderBy('requested_at', 'ASC')
                    ->findAll();
    }

    /**
     * Get transfers with vehicle pass details
     */
    public function getTransfersWithDetails(array $filters = []): array
    {
        $builder = $this->select('
            sticker_transfers.*,
            vp_original.application_number as original_application_number,
            vp_original.plate_number as original_plate_number,
            vp_new.application_number as new_application_number,
            vp_new.plate_number as new_plate_number,
            sp_original.name as original_student_name,
            sp_new.name as new_student_name,
            admin.full_name as requested_by_name,
            reviewer.full_name as reviewed_by_name
        ')
        ->join('vehicle_passes vp_original', 'vp_original.id = sticker_transfers.from_vehicle_pass_id', 'left')
        ->join('vehicle_passes vp_new', 'vp_new.id = sticker_transfers.to_vehicle_pass_id', 'left')
        ->join('student_profiles sp_original', 'sp_original.student_id = vp_original.student_id', 'left')
        ->join('student_profiles sp_new', 'sp_new.student_id = vp_new.student_id', 'left')
        ->join('admins admin', 'admin.id = sticker_transfers.requested_by', 'left')
        ->join('admins reviewer', 'reviewer.id = sticker_transfers.reviewed_by', 'left');

        if (!empty($filters['status'])) {
            $builder->where('sticker_transfers.status', $filters['status']);
        }

        if (!empty($filters['date_from'])) {
            $builder->where('DATE(sticker_transfers.requested_at) >=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $builder->where('DATE(sticker_transfers.requested_at) <=', $filters['date_to']);
        }

        return $builder->orderBy('sticker_transfers.requested_at', 'DESC')->findAll();
    }
}
