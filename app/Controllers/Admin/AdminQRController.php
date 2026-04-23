<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\VehiclePassModel;
use App\Models\OrderModel;
use App\Models\StudentProfileModel;
use CodeIgniter\HTTP\ResponseInterface;

class AdminQRController extends BaseController
{
    protected $vehiclePassModel;
    protected $orderModel;
    protected $studentModel;

    public function __construct()
    {
        $this->vehiclePassModel = new VehiclePassModel();
        $this->orderModel = new OrderModel();
        $this->studentModel = new StudentProfileModel();
    }

    /**
     * Lookup Application (Vehicle Pass) Information
     */
    public function lookupApplication()
    {
        try {
            // Get application number from POST data
            $input = $this->request->getJSON(true);
            $applicationNumber = $input['application_number'] ?? null;

            if (empty($applicationNumber)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Application number is required'
                ])->setStatusCode(400);
            }

            log_message('info', 'Admin QR Lookup: Searching for application number: ' . $applicationNumber);

            // Query vehicle pass with student profile join
            $vehiclePass = $this->vehiclePassModel
                ->select('vehicle_passes.*, student_profiles.name as student_name, student_profiles.student_id_number, student_profiles.program, student_profiles.college')
                ->join('student_profiles', 'student_profiles.student_id = vehicle_passes.student_id', 'left')
                ->where('vehicle_passes.application_number', $applicationNumber)
                ->first();

            if (!$vehiclePass) {
                log_message('warning', 'Admin QR Lookup: Application number not found: ' . $applicationNumber);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Application number not found: ' . $applicationNumber
                ])->setStatusCode(404);
            }

            // Format the response with comprehensive information
            $response = [
                'success' => true,
                'type' => 'vehicle_pass',
                'data' => [
                    'application_number' => $vehiclePass['application_number'],
                    'student_name' => $vehiclePass['student_name'] ?? 'N/A',
                    'student_id_number' => $vehiclePass['student_id_number'] ?? 'N/A',
                    'program' => $vehiclePass['program'] ?? 'N/A',
                    'college' => $vehiclePass['college'] ?? 'N/A',
                    'vehicle_make' => $vehiclePass['vehicle_make'] ?? 'N/A',
                    'vehicle_model' => $vehiclePass['vehicle_model'] ?? 'N/A',
                    'vehicle_year' => $vehiclePass['vehicle_year'] ?? 'N/A',
                    'vehicle_color' => $vehiclePass['vehicle_color'] ?? 'N/A',
                    'plate_number' => $vehiclePass['plate_number'] ?? 'N/A',
                    'status' => $vehiclePass['status'] ?? 'pending',
                    'application_date' => $vehiclePass['created_at'] ?? 'N/A',
                    'qr_code_generated' => !empty($vehiclePass['qr_code']),
                    'qr_expires_at' => $vehiclePass['qr_expires_at'] ?? null,
                    'sticker_number' => $vehiclePass['sticker_number'] ?? null,
                    'approved_at' => $vehiclePass['approved_at'] ?? null,
                    'approved_by' => $vehiclePass['approved_by'] ?? null,
                    'valid_from' => $vehiclePass['valid_from'] ?? null,
                    'valid_until' => $vehiclePass['valid_until'] ?? null,
                    'remarks' => $vehiclePass['remarks'] ?? null
                ]
            ];

            log_message('info', 'Admin QR Lookup: Successfully found application: ' . $applicationNumber);
            return $this->response->setJSON($response);

        } catch (\Exception $e) {
            log_message('error', 'Admin QR Lookup Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Lookup Order Information
     */
    public function lookupOrder()
    {
        try {
            // Get order number from POST data
            $input = $this->request->getJSON(true);
            $orderNumber = $input['order_number'] ?? null;

            if (empty($orderNumber)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Order number is required'
                ])->setStatusCode(400);
            }

            log_message('info', 'Admin QR Lookup: Searching for order number: ' . $orderNumber);

            // Query order with student profile join
            $order = $this->orderModel
                ->select('orders.*, student_profiles.name as student_name, student_profiles.student_id_number, student_profiles.program, student_profiles.college')
                ->join('student_profiles', 'student_profiles.student_id = orders.student_id', 'left')
                ->where('orders.order_number', $orderNumber)
                ->first();

            if (!$order) {
                log_message('warning', 'Admin QR Lookup: Order number not found: ' . $orderNumber);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Order number not found: ' . $orderNumber
                ])->setStatusCode(404);
            }

            // Calculate QR expiry status
            $qrExpiry = $order['qr_expires_at'] ?? null;
            $isExpired = false;
            $daysUntilExpiry = null;

            if ($qrExpiry) {
                $expiryDate = new \DateTime($qrExpiry);
                $currentDate = new \DateTime();
                $interval = $currentDate->diff($expiryDate);
                
                $isExpired = $currentDate > $expiryDate;
                $daysUntilExpiry = $isExpired ? -$interval->days : $interval->days;
            }

            // Format the response with comprehensive information
            $response = [
                'success' => true,
                'type' => 'order',
                'data' => [
                    'order_number' => $order['order_number'],
                    'student_name' => $order['student_name'] ?? 'N/A',
                    'student_id_number' => $order['student_id_number'] ?? 'N/A',
                    'program' => $order['program'] ?? 'N/A',
                    'college' => $order['college'] ?? 'N/A',
                    'customer_first_name' => $order['customer_first_name'] ?? 'N/A',
                    'customer_last_name' => $order['customer_last_name'] ?? 'N/A',
                    'customer_email' => $order['customer_email'] ?? 'N/A',
                    'customer_phone' => $order['customer_phone'] ?? 'N/A',
                    'total_amount' => number_format($order['total_amount'] ?? 0, 2),
                    'status' => $order['status'] ?? 'pending',
                    'payment_method' => $order['payment_method'] ?? 'N/A',
                    'order_date' => $order['created_at'] ?? 'N/A',
                    'pickup_location' => $order['pickup_location'] ?? 'N/A',
                    'special_instructions' => $order['special_instructions'] ?? null,
                    'qr_code_generated' => !empty($order['qr_code']),
                    'qr_expires_at' => $qrExpiry,
                    'qr_expired' => $isExpired,
                    'days_until_expiry' => $daysUntilExpiry,
                    'verification_code' => $order['verification_code'] ?? null,
                    'transaction_number' => $order['transaction_number'] ?? null,
                    'qr_scanned' => (bool)($order['qr_scanned'] ?? false),
                    'admin_verified_at' => $order['admin_verified_at'] ?? null,
                    'order_type' => $order['order_type'] ?? 'cart'
                ]
            ];

            log_message('info', 'Admin QR Lookup: Successfully found order: ' . $orderNumber);
            return $this->response->setJSON($response);

        } catch (\Exception $e) {
            log_message('error', 'Admin QR Lookup Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Assign Sticker Number to Vehicle Pass Application
     */
    public function assignSticker()
    {
        try {
            // Get data from POST request
            $input = $this->request->getJSON(true);
            
            $stickerNumber = $input['sticker_number'] ?? null;
            $applicationNumber = $input['application_number'] ?? null;
            $workflowType = $input['workflow_type'] ?? 'unknown';
            
            if (empty($stickerNumber)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Sticker number is required'
                ])->setStatusCode(400);
            }
            
            if (empty($applicationNumber)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Application number is required'
                ])->setStatusCode(400);
            }
            
            log_message('info', 'Admin QR Sticker Assignment: Processing ' . $applicationNumber . ' with sticker ' . $stickerNumber);
            
            // Find the vehicle pass application
            $vehiclePass = $this->vehiclePassModel
                ->select('vehicle_passes.*, student_profiles.name as student_name')
                ->join('student_profiles', 'student_profiles.student_id = vehicle_passes.student_id', 'left')
                ->where('vehicle_passes.application_number', $applicationNumber)
                ->first();
                
            if (!$vehiclePass) {
                log_message('warning', 'Admin QR Sticker Assignment: Application not found: ' . $applicationNumber);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Application number not found: ' . $applicationNumber,
                    'error_code' => 'application_not_found'
                ])->setStatusCode(404);
            }
            
            // Check if application is approved
            if ($vehiclePass['status'] !== 'approved') {
                log_message('warning', 'Admin QR Sticker Assignment: Application not approved: ' . $applicationNumber);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Application must be approved before assigning sticker. Current status: ' . $vehiclePass['status'],
                    'error_code' => 'application_not_approved'
                ])->setStatusCode(400);
            }
            
            // Check if sticker already assigned
            if (!empty($vehiclePass['sticker_number'])) {
                log_message('warning', 'Admin QR Sticker Assignment: Sticker already assigned: ' . $vehiclePass['sticker_number']);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Sticker already assigned: ' . $vehiclePass['sticker_number'],
                    'error_code' => 'sticker_already_assigned'
                ])->setStatusCode(400);
            }
            
            // Check if sticker number is already used
            $existingSticker = $this->vehiclePassModel
                ->where('sticker_number', $stickerNumber)
                ->where('id !=', $vehiclePass['id'])
                ->first();
                
            if ($existingSticker) {
                log_message('warning', 'Admin QR Sticker Assignment: Duplicate sticker number: ' . $stickerNumber);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Sticker number already exists in system: ' . $stickerNumber,
                    'error_code' => 'duplicate_sticker'
                ])->setStatusCode(400);
            }
            
            // Update the vehicle pass with sticker number
            $updateData = [
                'sticker_number' => $stickerNumber,
                'sticker_assigned_at' => date('Y-m-d H:i:s'),
                'sticker_assigned_by' => session('admin_id') ?? 1, // Default to admin ID 1
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            $result = $this->vehiclePassModel->update($vehiclePass['id'], $updateData);
            
            if ($result) {
                log_message('info', 'Admin QR Sticker Assignment: Successfully assigned sticker ' . $stickerNumber . ' to ' . $applicationNumber);
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Sticker number assigned successfully!',
                    'data' => [
                        'application_number' => $applicationNumber,
                        'sticker_number' => $stickerNumber,
                        'student_name' => $vehiclePass['student_name'],
                        'assigned_date' => $updateData['sticker_assigned_at']
                    ]
                ]);
            } else {
                log_message('error', 'Admin QR Sticker Assignment: Failed to update database for ' . $applicationNumber);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update database',
                    'error_code' => 'database_update_failed'
                ])->setStatusCode(500);
            }
            
        } catch (\Exception $e) {
            log_message('error', 'Admin QR Sticker Assignment Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'System error: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Test endpoint to verify controller is working
     */
    public function test()
    {
        return $this->response->setJSON([
            'success' => true,
            'message' => 'AdminQRController is working properly',
            'timestamp' => date('Y-m-d H:i:s'),
            'methods' => [
                'lookupApplication' => 'POST /admin/lookup-application',
                'lookupOrder' => 'POST /admin/lookup-order'
            ]
        ]);
    }
}