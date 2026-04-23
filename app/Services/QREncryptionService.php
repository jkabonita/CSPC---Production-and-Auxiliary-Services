<?php

namespace App\Services;

/**
 * QR Code Encryption Service
 * 
 * Provides encryption/decryption for QR codes to ensure only authorized
 * admin scanners can read the QR code content.
 */
class QREncryptionService
{
    
    private string $encryptionKey;
    private ?string $cipher = null;
    private string $hashAlgo = 'sha256';
    private bool $encryptionAvailable = false;
    
    public function __construct()
    {
        // Initialize properties first
        $this->hashAlgo = 'sha256';
        
        // Select best available cipher
        $this->cipher = $this->selectBestCipher();
        $this->encryptionAvailable = ($this->cipher !== null);
        
        // Load encryption key from environment or config
        $this->encryptionKey = $this->getEncryptionKey();
        
        // Log encryption status
        if ($this->encryptionAvailable) {
            log_message('info', 'QREncryption: Service initialized with cipher: ' . $this->cipher);
        } else {
            log_message('warning', 'QREncryption: Service initialized without encryption (fallback mode)');
        }
    }
    
    /**
     * Select the best available encryption cipher
     */
    private function selectBestCipher(): ?string
    {
        // Check if OpenSSL is available
        if (!function_exists('openssl_encrypt')) {
            log_message('error', 'QREncryption: OpenSSL extension not available');
            return null;
        }
        
        // Get available ciphers
        $availableCiphers = openssl_get_cipher_methods();
        
        // Preferred ciphers in order of preference
        $preferredCiphers = [
            'AES-256-CBC',
            'aes-256-cbc',
            'AES-192-CBC',
            'aes-192-cbc',
            'AES-128-CBC',
            'aes-128-cbc',
            'AES-256-ECB',
            'aes-256-ecb'
        ];
        
        // Find the first available preferred cipher
        foreach ($preferredCiphers as $cipher) {
            if (in_array($cipher, $availableCiphers)) {
                log_message('info', 'QREncryption: Using cipher: ' . $cipher);
                return $cipher;
            }
        }
        
        // If no preferred cipher is found, use any AES cipher
        foreach ($availableCiphers as $cipher) {
            if (stripos($cipher, 'aes') !== false && stripos($cipher, 'cbc') !== false) {
                log_message('warning', 'QREncryption: Fallback to cipher: ' . $cipher);
                return $cipher;
            }
        }
        
        // Last resort: use any available cipher with AES
        foreach ($availableCiphers as $cipher) {
            if (stripos($cipher, 'aes') !== false) {
                log_message('warning', 'QREncryption: Last resort cipher: ' . $cipher);
                return $cipher;
            }
        }
        
        log_message('error', 'QREncryption: No suitable cipher found. Available: ' . implode(', ', $availableCiphers));
        return null;
    }
    
    /**
     * Encrypt QR code data
     */
    public function encryptQRData(array $data): array
    {
        try {
            // Check if encryption is available
            if (!$this->encryptionAvailable) {
                log_message('warning', 'QREncryption: Encryption not available, returning unencrypted data');
                return [
                    'success' => false,
                    'error' => 'Encryption not available on this system',
                    'fallback_data' => json_encode($data),
                    'encrypted' => false
                ];
            }
            
            // Add metadata for validation
            $payload = [
                'data' => $data,
                'timestamp' => time(),
                'version' => '1.0',
                'type' => $data['type'] ?? 'unknown',
                'checksum' => $this->generateChecksum($data)
            ];
            
            $jsonData = json_encode($payload);
            
            // Generate random IV for each encryption
            $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($this->cipher));
            
            // Encrypt the data
            $encrypted = openssl_encrypt($jsonData, $this->cipher, $this->encryptionKey, 0, $iv);
            
            if ($encrypted === false) {
                throw new \Exception('Encryption failed');
            }
            
            // Combine IV and encrypted data, then base64 encode for QR code
            $encryptedPayload = base64_encode($iv . $encrypted);
            
            // Add prefix to identify encrypted QR codes
            $finalPayload = 'EQR:' . $encryptedPayload;
            
            log_message('info', 'QREncryption: Data encrypted successfully');
            
            return [
                'success' => true,
                'encrypted_data' => $finalPayload,
                'original_size' => strlen($jsonData),
                'encrypted_size' => strlen($finalPayload),
                'timestamp' => time()
            ];
            
        } catch (\Exception $e) {
            log_message('error', 'QREncryption Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Decrypt QR code data (for admin scanners)
     */
    public function decryptQRData(string $encryptedData): array
    {
        try {
            // Check if data has the encrypted QR prefix
            if (!str_starts_with($encryptedData, 'EQR:')) {
                return [
                    'success' => false,
                    'error' => 'Not an encrypted QR code',
                    'is_encrypted' => false
                ];
            }
            
            // Remove prefix and decode
            $payload = substr($encryptedData, 4);
            $combined = base64_decode($payload);
            
            if ($combined === false) {
                throw new \Exception('Invalid base64 encoding');
            }
            
            // Extract IV and encrypted data
            $ivLength = openssl_cipher_iv_length($this->cipher);
            $iv = substr($combined, 0, $ivLength);
            $encrypted = substr($combined, $ivLength);
            
            // Decrypt the data
            $decrypted = openssl_decrypt($encrypted, $this->cipher, $this->encryptionKey, 0, $iv);
            
            if ($decrypted === false) {
                throw new \Exception('Decryption failed - invalid key or corrupted data');
            }
            
            // Parse JSON payload
            $payload = json_decode($decrypted, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('Invalid JSON payload after decryption');
            }
            
            // Validate payload structure
            if (!isset($payload['data']) || !isset($payload['checksum'])) {
                throw new \Exception('Invalid payload structure');
            }
            
            // Verify checksum
            if (!$this->verifyChecksum($payload['data'], $payload['checksum'])) {
                throw new \Exception('Data integrity check failed');
            }
            
            // Check expiration (optional)
            $ageHours = (time() - $payload['timestamp']) / 3600;
            $isExpired = $ageHours > 24; // 24 hour default expiration
            
            log_message('info', 'QREncryption: Data decrypted successfully');
            
            return [
                'success' => true,
                'data' => $payload['data'],
                'metadata' => [
                    'timestamp' => $payload['timestamp'],
                    'version' => $payload['version'] ?? '1.0',
                    'type' => $payload['type'] ?? 'unknown',
                    'age_hours' => round($ageHours, 2),
                    'is_expired' => $isExpired
                ],
                'is_encrypted' => true
            ];
            
        } catch (\Exception $e) {
            log_message('error', 'QRDecryption Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'is_encrypted' => true
            ];
        }
    }
    
    /**
     * Check if QR data is encrypted
     */
    public function isEncrypted(string $data): bool
    {
        return str_starts_with($data, 'EQR:');
    }
    
    /**
     * Generate encrypted QR code with expiration
     */
    public function generateEncryptedQR(array $data, array $options = []): array
    {
        // Add expiration to the data if not present
        if (!isset($data['expires_at']) && isset($options['expires_hours'])) {
            $data['expires_at'] = date('Y-m-d H:i:s', time() + ($options['expires_hours'] * 3600));
        }
        
        // Add QR generation metadata
        $data['qr_generated_at'] = date('Y-m-d H:i:s');
        $data['qr_id'] = $this->generateQRId();
        
        // Encrypt the data
        $encryptResult = $this->encryptQRData($data);
        
        if (!$encryptResult['success']) {
            return $encryptResult;
        }
        
        // Generate QR code using the QRCodeService
        $qrService = new QRCodeService();
        $qrResult = $qrService->generateQRCode($encryptResult['encrypted_data'], $options);
        
        if (!$qrResult['success']) {
            return $qrResult;
        }
        
        return [
            'success' => true,
            'qr_result' => $qrResult,
            'encryption_info' => [
                'encrypted' => true,
                'original_size' => $encryptResult['original_size'],
                'encrypted_size' => $encryptResult['encrypted_size'],
                'qr_id' => $data['qr_id']
            ]
        ];
    }
    
    /**
     * Scan and decrypt QR code (for admin use)
     */
    public function scanAndDecrypt(string $qrData): array
    {
        try {
            // First check if it's encrypted
            if (!$this->isEncrypted($qrData)) {
                // Handle unencrypted QR codes (backward compatibility)
                $jsonData = json_decode($qrData, true);
                
                if (json_last_error() === JSON_ERROR_NONE) {
                    return [
                        'success' => true,
                        'data' => $jsonData,
                        'is_encrypted' => false,
                        'warning' => 'This QR code is not encrypted. Consider upgrading to encrypted QR codes for better security.'
                    ];
                } else {
                    return [
                        'success' => true,
                        'data' => ['content' => $qrData, 'type' => 'text'],
                        'is_encrypted' => false,
                        'note' => 'Plain text QR code'
                    ];
                }
            }
            
            // Decrypt the QR data
            $decryptResult = $this->decryptQRData($qrData);
            
            if (!$decryptResult['success']) {
                return $decryptResult;
            }
            
            // Check expiration
            $data = $decryptResult['data'];
            if (isset($data['expires_at'])) {
                $isExpired = strtotime($data['expires_at']) < time();
                $data['is_expired'] = $isExpired;
                
                if ($isExpired) {
                    return [
                        'success' => false,
                        'error' => 'QR code has expired',
                        'data' => $data,
                        'expired_at' => $data['expires_at'],
                        'is_encrypted' => true
                    ];
                }
            }
            
            return [
                'success' => true,
                'data' => $data,
                'metadata' => $decryptResult['metadata'],
                'is_encrypted' => true
            ];
            
        } catch (\Exception $e) {
            log_message('error', 'QRScanAndDecrypt Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to scan and decrypt QR code: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Generate QR-specific encryption key from master key
     */
    private function getEncryptionKey(): string
    {
        $hashAlgo = $this->hashAlgo ?? 'sha256';
        
        // Try to get from environment variable
        $envKey = env('QR_ENCRYPTION_KEY');
        if ($envKey) {
            return hash($hashAlgo, $envKey, true);
        }
        
        // Try to get from config
        try {
            $config = config('App');
            if (isset($config->qrEncryptionKey)) {
                return hash($hashAlgo, $config->qrEncryptionKey, true);
            }
        } catch (\Exception $e) {
            // Config might not be available, continue to fallback
        }
        
        // Generate from app key as fallback
        $appKey = env('encryption.key') ?? 'default-app-key';
        $qrSalt = 'qr-encryption-salt-2024';
        
        return hash($hashAlgo, $appKey . $qrSalt, true);
    }
    
    /**
     * Generate checksum for data integrity
     */
    private function generateChecksum(array $data): string
    {
        $dataString = json_encode($data, 64); // JSON_SORT_KEYS = 64
        return hash($this->hashAlgo, $dataString . $this->encryptionKey);
    }
    
    /**
     * Verify data checksum
     */
    private function verifyChecksum(array $data, string $checksum): bool
    {
        $expectedChecksum = $this->generateChecksum($data);
        return hash_equals($expectedChecksum, $checksum);
    }
    
    /**
     * Generate unique QR ID
     */
    private function generateQRId(): string
    {
        return 'QR-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -8));
    }
    
    /**
     * Rotate encryption key (for admin maintenance)
     */
    public function rotateEncryptionKey(string $newKey): array
    {
        try {
            $oldKey = $this->encryptionKey;
            $this->encryptionKey = hash($this->hashAlgo, $newKey, true);
            
            // Test the new key
            $testData = ['test' => 'data', 'timestamp' => time()];
            $encryptResult = $this->encryptQRData($testData);
            
            if (!$encryptResult['success']) {
                // Restore old key
                $this->encryptionKey = $oldKey;
                throw new \Exception('New key validation failed');
            }
            
            $decryptResult = $this->decryptQRData($encryptResult['encrypted_data']);
            
            if (!$decryptResult['success']) {
                // Restore old key
                $this->encryptionKey = $oldKey;
                throw new \Exception('New key decryption test failed');
            }
            
            log_message('info', 'QREncryption: Encryption key rotated successfully');
            
            return [
                'success' => true,
                'message' => 'Encryption key rotated successfully',
                'timestamp' => time()
            ];
            
        } catch (\Exception $e) {
            log_message('error', 'QREncryption Key Rotation Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get encryption service status
     */
    public function getServiceStatus(): array
    {
        return [
            'encryption_available' => $this->encryptionAvailable,
            'openssl_available' => function_exists('openssl_encrypt'),
            'cipher' => $this->cipher ?? 'None',
            'cipher_available' => $this->cipher ? in_array($this->cipher, openssl_get_cipher_methods()) : false,
            'hash_algorithm' => $this->hashAlgo,
            'key_configured' => !empty($this->encryptionKey),
            'php_version' => phpversion(),
            'openssl_version' => defined('OPENSSL_VERSION_TEXT') ? OPENSSL_VERSION_TEXT : 'Unknown',
            'available_ciphers' => function_exists('openssl_get_cipher_methods') ? openssl_get_cipher_methods() : [],
            'fallback_mode' => !$this->encryptionAvailable
        ];
    }
    
    /**
     * Batch encrypt multiple QR codes
     */
    public function batchEncrypt(array $dataArray): array
    {
        $results = [];
        $successCount = 0;
        
        foreach ($dataArray as $index => $data) {
            $result = $this->encryptQRData($data);
            $results[$index] = $result;
            
            if ($result['success']) {
                $successCount++;
            }
        }
        
        return [
            'batch_results' => $results,
            'total_processed' => count($dataArray),
            'successful_encryptions' => $successCount,
            'failed_encryptions' => count($dataArray) - $successCount
        ];
    }
    
    /**
     * Batch decrypt multiple QR codes
     */
    public function batchDecrypt(array $encryptedDataArray): array
    {
        $results = [];
        $successCount = 0;
        
        foreach ($encryptedDataArray as $index => $encryptedData) {
            $result = $this->decryptQRData($encryptedData);
            $results[$index] = $result;
            
            if ($result['success']) {
                $successCount++;
            }
        }
        
        return [
            'batch_results' => $results,
            'total_processed' => count($encryptedDataArray),
            'successful_decryptions' => $successCount,
            'failed_decryptions' => count($encryptedDataArray) - $successCount
        ];
    }
}