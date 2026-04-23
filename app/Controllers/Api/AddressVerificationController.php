<?php

namespace App\Controllers\Api;

use CodeIgniter\RESTful\ResourceController;
use App\Services\AddressVerificationService;

/**
 * Address Verification API Controller
 * Provides endpoints for address verification and typo correction using OpenAI
 */
class AddressVerificationController extends ResourceController
{
    protected $format = 'json';
    protected $addressService;

    public function __construct()
    {
        $this->addressService = new AddressVerificationService();
    }

    /**
     * Verify a single address
     * 
     * POST /api/address/verify
     * 
     * @return mixed JSON response
     */
    public function verify()
    {
        // Check if service is enabled
        if (!$this->addressService->isEnabled()) {
            return $this->respond([
                'success' => false,
                'message' => 'Address verification service is not enabled',
                'data' => null
            ], 503);
        }

        // Validate request
        $address = $this->request->getPost('address') ?? $this->request->getJSON(true)['address'] ?? null;
        
        if (empty($address)) {
            return $this->fail('Address is required', 400);
        }

        // Get optional context
        $context = $this->request->getPost('context') ?? $this->request->getJSON(true)['context'] ?? 'Philippines';

        try {
            // Verify address
            $result = $this->addressService->verifyAddress($address, $context);

            if ($result['success']) {
                return $this->respond([
                    'success' => true,
                    'message' => 'Address verified successfully',
                    'data' => $result
                ]);
            } else {
                return $this->respond([
                    'success' => false,
                    'message' => $result['message'] ?? 'Address verification failed',
                    'data' => $result
                ], 200); // Return 200 but with success: false
            }

        } catch (\Exception $e) {
            log_message('error', '[ADDRESS-VERIFICATION-API] Exception: ' . $e->getMessage());
            
            return $this->respond([
                'success' => false,
                'message' => 'An error occurred while verifying the address',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Verify multiple addresses in batch
     * 
     * POST /api/address/verify-batch
     * 
     * @return mixed JSON response
     */
    public function verifyBatch()
    {
        // Check if service is enabled
        if (!$this->addressService->isEnabled()) {
            return $this->respond([
                'success' => false,
                'message' => 'Address verification service is not enabled',
                'data' => null
            ], 503);
        }

        // Get addresses array
        $input = $this->request->getJSON(true);
        $addresses = $input['addresses'] ?? [];
        
        if (empty($addresses) || !is_array($addresses)) {
            return $this->fail('Addresses array is required', 400);
        }

        // Limit batch size
        if (count($addresses) > 10) {
            return $this->fail('Maximum 10 addresses per batch', 400);
        }

        // Get optional context
        $context = $input['context'] ?? 'Philippines';

        try {
            // Verify all addresses
            $results = $this->addressService->verifyBatch($addresses, $context);

            return $this->respond([
                'success' => true,
                'message' => 'Batch verification complete',
                'data' => [
                    'total' => count($addresses),
                    'results' => $results
                ]
            ]);

        } catch (\Exception $e) {
            log_message('error', '[ADDRESS-VERIFICATION-API] Batch exception: ' . $e->getMessage());
            
            return $this->respond([
                'success' => false,
                'message' => 'An error occurred during batch verification',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check if address verification service is available
     * 
     * GET /api/address/status
     * 
     * @return mixed JSON response
     */
    public function status()
    {
        $isEnabled = $this->addressService->isEnabled();

        return $this->respond([
            'success' => true,
            'data' => [
                'enabled' => $isEnabled,
                'service' => 'OpenAI Address Verification',
                'model' => getenv('OPENAI_MODEL') ?: 'gpt-4o-mini'
            ]
        ]);
    }
}
