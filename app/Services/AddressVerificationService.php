<?php

namespace App\Services;

/**
 * Address Verification Service using OpenAI API
 * Corrects typographical errors in addresses before processing
 */
class AddressVerificationService
{
    private $apiKey;
    private $model;
    private $enabled;
    private $maxRetries = 3;
    private $timeout = 30;

    public function __construct()
    {
        // Load configuration from environment
        $this->apiKey = getenv('OPENAI_API_KEY');
        $this->model = getenv('OPENAI_MODEL') ?: 'gpt-4o-mini';
        $this->enabled = filter_var(getenv('OPENAI_ADDRESS_VERIFICATION_ENABLED'), FILTER_VALIDATE_BOOLEAN) !== false;
        
        // Log initialization
        log_message('info', '[ADDRESS-VERIFICATION] Service initialized with model: ' . $this->model);
    }

    /**
     * Verify and correct address typos using OpenAI
     * 
     * @param string $address The address to verify
     * @param string $context Optional context (e.g., "Philippines", "Naga City")
     * @return array Result with corrected address and confidence
     */
    public function verifyAddress(string $address, string $context = 'Philippines'): array
    {
        // Check if service is enabled
        if (!$this->enabled) {
            log_message('info', '[ADDRESS-VERIFICATION] Service disabled, returning original address');
            return [
                'success' => true,
                'original' => $address,
                'corrected' => $address,
                'has_changes' => false,
                'confidence' => 'skipped',
                'message' => 'Address verification is disabled'
            ];
        }

        // Check if API key is configured
        if (empty($this->apiKey)) {
            log_message('error', '[ADDRESS-VERIFICATION] API key not configured');
            return [
                'success' => false,
                'original' => $address,
                'corrected' => $address,
                'has_changes' => false,
                'confidence' => 'error',
                'message' => 'OpenAI API key not configured'
            ];
        }

        try {
            log_message('info', '[ADDRESS-VERIFICATION] Verifying address: ' . $address);
            
            // Call OpenAI API
            $result = $this->callOpenAI($address, $context);
            
            if ($result['success']) {
                $hasChanges = trim($result['corrected']) !== trim($address);
                
                log_message('info', '[ADDRESS-VERIFICATION] Verification complete - Changes: ' . ($hasChanges ? 'YES' : 'NO'));
                
                return [
                    'success' => true,
                    'original' => $address,
                    'corrected' => $result['corrected'],
                    'has_changes' => $hasChanges,
                    'confidence' => $result['confidence'],
                    'message' => $result['message'],
                    'changes' => $hasChanges ? $this->getChanges($address, $result['corrected']) : []
                ];
            } else {
                return $result;
            }
            
        } catch (\Exception $e) {
            log_message('error', '[ADDRESS-VERIFICATION] Exception: ' . $e->getMessage());
            
            return [
                'success' => false,
                'original' => $address,
                'corrected' => $address,
                'has_changes' => false,
                'confidence' => 'error',
                'message' => 'Error verifying address: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Call OpenAI API to verify address
     * 
     * @param string $address The address to verify
     * @param string $context Geographic context
     * @return array API response
     */
    private function callOpenAI(string $address, string $context): array
    {
        $prompt = $this->buildPrompt($address, $context);
        
        $payload = [
            'model' => $this->model,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'You are an address validation expert specialized in correcting typographical errors and standardizing address formats for addresses in the Philippines. Respond ONLY with valid JSON.'
                ],
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ],
            'response_format' => ['type' => 'json_object'],
            'temperature' => 0.3,
            'max_tokens' => 500
        ];

        $ch = curl_init('https://api.openai.com/v1/chat/completions');
        
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->apiKey
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_SSL_VERIFYPEER => true
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        
        curl_close($ch);

        if ($curlError) {
            log_message('error', '[ADDRESS-VERIFICATION] CURL error: ' . $curlError);
            return [
                'success' => false,
                'original' => $address,
                'corrected' => $address,
                'has_changes' => false,
                'confidence' => 'error',
                'message' => 'Connection error: ' . $curlError
            ];
        }

        if ($httpCode !== 200) {
            log_message('error', '[ADDRESS-VERIFICATION] API error: HTTP ' . $httpCode . ' - ' . $response);
            return [
                'success' => false,
                'original' => $address,
                'corrected' => $address,
                'has_changes' => false,
                'confidence' => 'error',
                'message' => 'API error: HTTP ' . $httpCode
            ];
        }

        $data = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            log_message('error', '[ADDRESS-VERIFICATION] JSON decode error: ' . json_last_error_msg());
            return [
                'success' => false,
                'original' => $address,
                'corrected' => $address,
                'has_changes' => false,
                'confidence' => 'error',
                'message' => 'Invalid API response'
            ];
        }

        return $this->parseOpenAIResponse($data, $address);
    }

    /**
     * Build prompt for OpenAI
     * 
     * @param string $address Address to verify
     * @param string $context Geographic context
     * @return string Formatted prompt
     */
    private function buildPrompt(string $address, string $context): string
    {
        return <<<PROMPT
Please verify and correct the following address. The address is from {$context}.

Address to verify: "{$address}"

**IMPORTANT: This address was extracted using OCR (Optical Character Recognition) and may contain OCR errors where numbers are mistaken for letters or vice versa.**

Common OCR Errors to Fix:
- "f3" should be "nes" (e.g., "Camarinf3" → "Camarines")
- "0" (zero) might be "O" (letter O)
- "1" (one) might be "I" or "l"
- "5" might be "S"
- "8" might be "B"

Instructions:
1. **CAREFULLY CHECK for OCR errors** - especially mixed numbers/letters that don't make sense
2. Fix any spelling errors or typos
3. Standardize abbreviations (St. for Street, Ave. for Avenue, etc.)
4. Ensure proper capitalization
5. Keep the address format similar to the original
6. If the address is already correct, return it unchanged
7. For Philippine addresses, use standard Philippine address format
8. Pay special attention to province names: "Camarines Sur", "Camarines Norte", "Quezon", etc.

Examples of OCR corrections:
- "Camarinf3 Sur" → "Camarines Sur" (f3 is OCR error for "nes")
- "Quezon Cty" → "Quezon City" (typo in "Cty")
- "Mani1a" → "Manila" (1 is OCR error for "l")

Respond with ONLY valid JSON in this exact format:
{
    "corrected_address": "the corrected address here",
    "confidence": "high|medium|low",
    "changes_made": "brief description of changes, or 'none' if no changes",
    "reasoning": "brief explanation of corrections made"
}
PROMPT;
    }

    /**
     * Parse OpenAI response
     * 
     * @param array $data API response data
     * @param string $originalAddress Original address
     * @return array Parsed result
     */
    private function parseOpenAIResponse(array $data, string $originalAddress): array
    {
        try {
            if (!isset($data['choices'][0]['message']['content'])) {
                throw new \Exception('Invalid response structure');
            }

            $content = $data['choices'][0]['message']['content'];
            $result = json_decode($content, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('Invalid JSON in response: ' . json_last_error_msg());
            }

            $correctedAddress = $result['corrected_address'] ?? $originalAddress;
            $confidence = $result['confidence'] ?? 'unknown';
            $changesMade = $result['changes_made'] ?? 'unknown';
            $reasoning = $result['reasoning'] ?? '';

            log_message('info', '[ADDRESS-VERIFICATION] OpenAI result - Confidence: ' . $confidence . ' | Changes: ' . $changesMade);

            return [
                'success' => true,
                'original' => $originalAddress,
                'corrected' => $correctedAddress,
                'has_changes' => strtolower($changesMade) !== 'none',
                'confidence' => $confidence,
                'message' => $reasoning,
                'changes_made' => $changesMade
            ];

        } catch (\Exception $e) {
            log_message('error', '[ADDRESS-VERIFICATION] Parse error: ' . $e->getMessage());
            
            return [
                'success' => false,
                'original' => $originalAddress,
                'corrected' => $originalAddress,
                'has_changes' => false,
                'confidence' => 'error',
                'message' => 'Failed to parse API response'
            ];
        }
    }

    /**
     * Get detailed changes between original and corrected address
     * 
     * @param string $original Original address
     * @param string $corrected Corrected address
     * @return array List of changes
     */
    private function getChanges(string $original, string $corrected): array
    {
        $changes = [];

        // Character-level difference
        if (strlen($original) !== strlen($corrected)) {
            $changes[] = [
                'type' => 'length',
                'from' => strlen($original),
                'to' => strlen($corrected)
            ];
        }

        // Simple word-level changes
        $originalWords = explode(' ', $original);
        $correctedWords = explode(' ', $corrected);

        $maxWords = max(count($originalWords), count($correctedWords));
        
        for ($i = 0; $i < $maxWords; $i++) {
            $origWord = $originalWords[$i] ?? '';
            $corrWord = $correctedWords[$i] ?? '';
            
            if ($origWord !== $corrWord) {
                $changes[] = [
                    'type' => 'word',
                    'position' => $i,
                    'from' => $origWord,
                    'to' => $corrWord
                ];
            }
        }

        return $changes;
    }

    /**
     * Batch verify multiple addresses
     * 
     * @param array $addresses Array of addresses to verify
     * @param string $context Geographic context
     * @return array Results for all addresses
     */
    public function verifyBatch(array $addresses, string $context = 'Philippines'): array
    {
        $results = [];
        
        foreach ($addresses as $key => $address) {
            $results[$key] = $this->verifyAddress($address, $context);
            
            // Add small delay between requests to avoid rate limiting
            if ($key < count($addresses) - 1) {
                usleep(500000); // 0.5 second delay
            }
        }
        
        return $results;
    }

    /**
     * Check if service is enabled
     * 
     * @return bool True if enabled
     */
    public function isEnabled(): bool
    {
        return $this->enabled && !empty($this->apiKey);
    }
}
