<?php

namespace App\Controllers;

use App\Services\EmailService;

class EmailTest extends BaseController
{
    protected $emailService;

    public function __construct()
    {
        $this->emailService = new EmailService();
    }

    /**
     * Test email configuration
     */
    public function testConfig()
    {
        $result = $this->emailService->testEmailConfiguration();
        
        return $this->response->setJSON([
            'test_type' => 'Email Configuration',
            'result' => $result
        ]);
    }

    /**
     * Test verification emails
     */
    public function testVerification()
    {
        $email = $this->request->getGet('email') ?? 'test@example.com';
        $name = $this->request->getGet('name') ?? 'Test User';
        $type = $this->request->getGet('type') ?? 'student'; // student, admin, reset
        
        $code = sprintf('%06d', mt_rand(100000, 999999));
        
        $result = false;
        
        switch ($type) {
            case 'student':
                $result = $this->emailService->sendStudentVerificationCode($email, $name, $code);
                break;
            case 'admin':
                $result = $this->emailService->sendAdminVerificationCode($email, $name, $code);
                break;
            case 'reset':
                $result = $this->emailService->sendPasswordResetCode($email, $name, $code);
                break;
            case 'legacy':
                // Test legacy method
                $result = $this->emailService->sendVerificationCode($email, $name, $code);
                break;
        }
        
        return $this->response->setJSON([
            'test_type' => 'Verification Email (' . $type . ')',
            'email' => $email,
            'name' => $name,
            'code' => $code,
            'result' => $result ? 'SUCCESS' : 'FAILED'
        ]);
    }

    /**
     * Test order emails
     */
    public function testOrder()
    {
        $email = $this->request->getGet('email') ?? 'test@example.com';
        $name = $this->request->getGet('name') ?? 'Test Customer';
        $type = $this->request->getGet('type') ?? 'placed'; // placed, completed
        
        $orderDetails = [
            'order_number' => 'ORD-' . date('Ymd') . '-001',
            'order_date' => date('Y-m-d H:i:s'),
            'total_amount' => 250.50,
            'pickup_location' => 'CSPC Campus Store',
            'items' => [
                [
                    'name' => 'CSPC T-Shirt',
                    'quantity' => 2,
                    'price' => 75.25
                ],
                [
                    'name' => 'CSPC Cap',
                    'quantity' => 1,
                    'price' => 100.00
                ]
            ]
        ];
        
        $result = false;
        
        switch ($type) {
            case 'placed':
                $result = $this->emailService->sendOrderPlacedEmail($email, $name, $orderDetails);
                break;
            case 'completed':
                $result = $this->emailService->sendOrderCompletedEmail($email, $name, $orderDetails);
                break;
            case 'legacy_placed':
                // Test legacy method
                $result = $this->emailService->sendOrderConfirmationEmail($email, $name, $orderDetails);
                break;
            case 'legacy_completed':
                // Test legacy method
                $result = $this->emailService->sendOrderCompletionEmail($email, $name, $orderDetails);
                break;
        }
        
        return $this->response->setJSON([
            'test_type' => 'Order Email (' . $type . ')',
            'email' => $email,
            'name' => $name,
            'order_details' => $orderDetails,
            'result' => $result ? 'SUCCESS' : 'FAILED'
        ]);
    }

    /**
     * Test vehicle pass emails
     */
    public function testVehiclePass()
    {
        $email = $this->request->getGet('email') ?? 'test@example.com';
        $name = $this->request->getGet('name') ?? 'Test Applicant';
        $status = $this->request->getGet('status') ?? 'approved'; // approved, rejected, under_review
        
        $applicationDetails = [
            'application_number' => 'VP-' . date('Ymd') . '-001',
            'application_date' => date('Y-m-d H:i:s'),
            'status' => $status,
            'vehicle_type' => 'Motorcycle',
            'plate_number' => 'ABC-1234',
            'rejection_reason' => $status === 'rejected' ? 'Incomplete documentation provided.' : ''
        ];
        
        $result = false;
        
        switch ($status) {
            case 'approved':
                $result = $this->emailService->sendVehiclePassApprovedEmail($email, $name, $applicationDetails);
                break;
            case 'rejected':
                $result = $this->emailService->sendVehiclePassRejectedEmail($email, $name, $applicationDetails);
                break;
            case 'under_review':
                $result = $this->emailService->sendVehiclePassUnderReviewEmail($email, $name, $applicationDetails);
                break;
            case 'legacy':
                // Test legacy method
                $result = $this->emailService->sendVehiclePassUpdateEmail($email, $name, $applicationDetails);
                break;
        }
        
        return $this->response->setJSON([
            'test_type' => 'Vehicle Pass Email (' . $status . ')',
            'email' => $email,
            'name' => $name,
            'application_details' => $applicationDetails,
            'result' => $result ? 'SUCCESS' : 'FAILED'
        ]);
    }

    /**
     * Test all email types at once
     */
    public function testAll()
    {
        $email = $this->request->getGet('email') ?? 'test@example.com';
        $name = $this->request->getGet('name') ?? 'Test User';
        
        $results = [];
        
        // Test email config first
        $results['config'] = $this->emailService->testEmailConfiguration();
        
        if ($results['config']['success']) {
            // Test verification emails
            $code = sprintf('%06d', mt_rand(100000, 999999));
            $results['student_verification'] = $this->emailService->sendStudentVerificationCode($email, $name, $code);
            
            // Test order emails
            $orderDetails = [
                'order_number' => 'ORD-' . date('Ymd') . '-TEST',
                'order_date' => date('Y-m-d H:i:s'),
                'total_amount' => 150.00,
                'pickup_location' => 'CSPC Campus Store',
                'items' => [
                    [
                        'name' => 'Test Product',
                        'quantity' => 1,
                        'price' => 150.00
                    ]
                ]
            ];
            $results['order_placed'] = $this->emailService->sendOrderPlacedEmail($email, $name, $orderDetails);
            
            // Test vehicle pass email
            $applicationDetails = [
                'application_number' => 'VP-' . date('Ymd') . '-TEST',
                'application_date' => date('Y-m-d H:i:s'),
                'status' => 'approved',
                'vehicle_type' => 'Car',
                'plate_number' => 'TEST-123'
            ];
            $results['vehicle_pass'] = $this->emailService->sendVehiclePassApprovedEmail($email, $name, $applicationDetails);
        }
        
        return $this->response->setJSON([
            'test_type' => 'All Email Functions',
            'test_email' => $email,
            'results' => $results
        ]);
    }
}