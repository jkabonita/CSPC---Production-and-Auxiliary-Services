<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\VehiclePassModel;
use App\Models\StudentModel;
use App\Models\AdminModel;
use App\Models\NotificationModel;

class VehiclePassController extends BaseController
{
    protected $vehiclePassModel;
    protected $studentModel;
    protected $adminModel;
    protected $notificationModel;
    protected $session;

    public function __construct()
    {
        helper(['dynamic_url']); // Load the dynamic URL helper
        $this->vehiclePassModel = new VehiclePassModel();
        $this->studentModel = new StudentModel();
        $this->adminModel = new AdminModel();
        $this->notificationModel = new NotificationModel();
        $this->session = session();
    }

    /**
     * Update/Edit sticker number for vehicle pass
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
            
            // If form data is empty, try JSON data
            if (!$vehiclePassId || !$newStickerNumber) {
                $input = $this->request->getJSON(true);
                if ($input) {
                    $vehiclePassId = $input['vehicle_pass_id'] ?? null;
                    $newStickerNumber = $input['sticker_number'] ?? null;
                }
            }
            
            $adminId = $this->session->get('admin_id');

            // Log received data for debugging
            log_message('info', '[ADMIN-STICKER-UPDATE] Received - vehicle_pass_id: ' . $vehiclePassId . ', new_sticker_number: ' . $newStickerNumber . ', admin_id: ' . $adminId);

            // Validate required fields
            if (!$vehiclePassId || !$newStickerNumber) {
                log_message('error', '[ADMIN-STICKER-UPDATE] Missing required fields');
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Missing required fields: vehicle_pass_id, sticker_number'
                ])->setStatusCode(400);
            }

            // Validate sticker number format (alphanumeric with hyphens, max 20 chars)
            if (!preg_match('/^[A-Z0-9-]{1,20}$/', $newStickerNumber)) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Invalid sticker number format. Use uppercase letters, numbers, and hyphens only (max 20 characters)'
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

            // Check if vehicle pass is approved (can only edit sticker numbers for approved passes)
            if ($application['status'] !== 'approved') {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Can only edit sticker numbers for approved vehicle passes'
                ])->setStatusCode(400);
            }

            // Check if new sticker number is different from current one
            if ($oldStickerNumber === $newStickerNumber) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'New sticker number is the same as current sticker number'
                ])->setStatusCode(400);
            }

            // Check if new sticker number is already used by another vehicle pass
            $existingSticker = $this->vehiclePassModel
                ->where('sticker_number', $newStickerNumber)
                ->where('id !=', $vehiclePassId)
                ->where('status !=', 'cancelled')
                ->where('status !=', 'rejected')
                ->where('status !=', 'invalid')
                ->first();

            if ($existingSticker) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Sticker number already assigned to another vehicle pass (Application: ' . $existingSticker['application_number'] . ')'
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
            }

            $updated = $this->vehiclePassModel->update($vehiclePassId, $updateData);

            if (!$updated) {
                log_message('error', '[ADMIN-STICKER-UPDATE] Failed to update database');
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Failed to update sticker number in database'
                ])->setStatusCode(500);
            }

            // Create notification for sticker number change
            try {
                $notificationData = [
                    'student_id' => $studentId,
                    'type' => 'vehicle_pass_sticker_updated',
                    'title' => 'Vehicle Pass Sticker Number Updated',
                    'message' => "Your vehicle pass sticker number has been updated from \"" . ($oldStickerNumber ?: 'Not Assigned') . "\" to \"$newStickerNumber\" for application $applicationNumber.",
                    'action_url' => base_url('student/vehicle-pass/view/' . $vehiclePassId),
                    'action_text' => 'View Vehicle Pass',
                    'is_read' => 0,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                
                $this->notificationModel->insert($notificationData);
                log_message('info', '[ADMIN-STICKER-UPDATE] Notification created for sticker update');
            } catch (\Exception $e) {
                log_message('error', '[ADMIN-STICKER-UPDATE] Failed to create notification: ' . $e->getMessage());
            }

            // Log successful sticker update
            log_message('info', "[ADMIN-STICKER-UPDATE] Admin ID $adminId updated sticker number for application $applicationNumber from \"" . ($oldStickerNumber ?: 'Not Assigned') . "\" to \"$newStickerNumber\"");

            return $this->response->setJSON([
                'success' => true,
                'message' => empty($oldStickerNumber) ? 'Sticker number assigned successfully' : 'Sticker number updated successfully',
                'data' => [
                    'vehicle_pass_id' => $vehiclePassId,
                    'application_number' => $applicationNumber,
                    'old_sticker_number' => $oldStickerNumber,
                    'new_sticker_number' => $newStickerNumber,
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
}