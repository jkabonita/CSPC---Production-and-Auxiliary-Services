<?php

namespace App\Services;

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Label\Label;
use Endroid\QrCode\Logo\Logo;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Encoding\Encoding;
use Zxing\QrReader; 

class QRCodeService
{
    private string $uploadPath;
    private ?QREncryptionService $encryptionService;
    
    public function __construct()
    {
        $this->uploadPath = WRITEPATH . 'uploads/qr_codes/';
        if (!is_dir($this->uploadPath)) {
            mkdir($this->uploadPath, 0755, true);
        }
        
     
        $this->encryptionService = new QREncryptionService();
    }


    
    /**
     * Generate QR Code for any data (generic method)
     */
    public function generateQRCode(string $data, array $options = []): array
    {
        try {
            $fileName = 'qr_' . time() . '_' . uniqid() . '.png';
            $filePath = $this->uploadPath . $fileName;
            
            log_message('info', 'QRCodeService: Generating generic QR code');
            log_message('debug', 'QRCodeService: QR Data = ' . substr($data, 0, 200) . '...');
            
            // Use direct instantiation for simple QR codes
            $result = $this->generateWithDirectInstantiation($data, $filePath, $options);
            
            if ($result['success']) {
                $fileName = basename($filePath); // Update filename to match actual file
                log_message('info', 'QRCodeService: Generic QR code generated successfully at ' . $filePath);
                return [
                    'success' => true,
                    'file_path' => $filePath,
                    'filename' => $fileName,
                    'url' => base_url('qr/download/' . $fileName)
                ];
            }
            
            return $result;
            
        } catch (\Exception $e) {
            log_message('error', 'QRCodeService Generic Error: ' . $e->getMessage());
            log_message('error', 'QRCodeService Stack: ' . $e->getTraceAsString());
            
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Failed to generate QR code: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Generate encrypted QR Code for order data (recommended for security)
     */
    public function generateEncryptedOrderQR(array $orderData, array $options = []): array
    {
        try {
            log_message('info', 'QRCodeService: Generating encrypted QR for order ' . $orderData['id']);
            
            // Set QR expiration if specified
            if (isset($options['expires_hours'])) {
                $orderData['expires_at'] = date('Y-m-d H:i:s', time() + ($options['expires_hours'] * 3600));
            }
            
            // Generate encrypted QR using encryption service
            $result = $this->encryptionService->generateEncryptedQR($orderData, $options);
            
            if ($result['success']) {
                $qrResult = $result['qr_result'];
                $fileName = basename($qrResult['file_path']);
                
                log_message('info', 'QRCodeService: Encrypted QR generated successfully for order ' . $orderData['id']);
                
                return [
                    'success' => true,
                    'file_path' => $qrResult['file_path'],
                    'file_name' => $fileName,
                    'url' => base_url('qr/download/' . $fileName),
                    'encrypted' => true,
                    'encryption_info' => $result['encryption_info'],
                    'qr_id' => $result['encryption_info']['qr_id']
                ];
            }
            
            return $result;
            
        } catch (\Exception $e) {
            log_message('error', 'QRCodeService Encrypted QR Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Failed to generate encrypted QR code: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Generate QR with encryption option (unified method)
     */
    public function generateOrderQRWithEncryption(array $orderData, bool $encrypted = true, array $options = []): array
    {
        if ($encrypted) {
            return $this->generateEncryptedOrderQR($orderData, $options);
        } else {
            return $this->generateOrderQR($orderData, false, $options);
        }
    }

    /**
     * Generate QR Code using Endroid v6.x Best Practices
     * Supports both basic and advanced generation with logos/labels
     */
    public function generateOrderQR(array $orderData, bool $useBuilder = false, array $options = []): array
    {
        try {
            $qrData = json_encode($orderData);
            $fileName = 'order_' . $orderData['id'] . '_' . time() . '.png';
            $filePath = $this->uploadPath . $fileName;
            
            log_message('info', 'QRCodeService: Generating QR for order ' . $orderData['id']);
            log_message('debug', 'QRCodeService: QR Data = ' . $qrData);
            
            if ($useBuilder) {
                // Use Builder pattern for advanced features (logos, labels, etc.)
                $result = $this->generateWithBuilder($qrData, $filePath, $options);
            } else {
                // Use direct instantiation for simple QR codes
                $result = $this->generateWithDirectInstantiation($qrData, $filePath, $options);
            }
            
            if ($result['success']) {
                $fileName = basename($filePath); // Update filename to match actual file
                log_message('info', 'QRCodeService: QR code generated successfully at ' . $filePath);
                return [
                    'success' => true,
                    'file_path' => $filePath,
                    'file_name' => $fileName,
                    'qr_data' => base64_encode($qrData),
                    'url' => base_url('qr/download/' . $fileName)
                ];
            }
            
            return $result;
            
        } catch (\Exception $e) {
            log_message('error', 'QRCodeService Error: ' . $e->getMessage());
            log_message('error', 'QRCodeService Stack: ' . $e->getTraceAsString());
            
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'debug_info' => [
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'trace' => $e->getTraceAsString()
                ]
            ];
        }
    }

    /**
     * Generate QR using direct instantiation (recommended for simple QR codes)
     */
    private function generateWithDirectInstantiation(string $data, string &$filePath, array $options): array
    {
        $qrCode = new QrCode(
            data: $data,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: $options['size'] ?? 500, // Increased from 300 to 500 for better scanning
            margin: $options['margin'] ?? 10,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
            foregroundColor: new Color(0, 0, 0),
            backgroundColor: new Color(255, 255, 255)
        );

        // Detailed GD extension check and PNG generation
        $gdAvailable = extension_loaded('gd');
        $pngFunctionsAvailable = function_exists('imagecreatetruecolor') && function_exists('imagepng');
        
        log_message('info', 'QRCodeService: GD extension check - loaded: ' . ($gdAvailable ? 'YES' : 'NO'));
        log_message('info', 'QRCodeService: PNG functions check - available: ' . ($pngFunctionsAvailable ? 'YES' : 'NO'));
        
        if ($gdAvailable && $pngFunctionsAvailable) {
            try {
                // Force PNG generation when GD is properly available
                $writer = new PngWriter();
                $result = $writer->write($qrCode);
                
                // Ensure file path has .png extension
                if (!str_ends_with($filePath, '.png')) {
                    $filePath = str_replace('.svg', '.png', $filePath);
                }
                
                log_message('info', 'QRCodeService: Successfully generated PNG QR code (' . strlen($result->getString()) . ' bytes)');
                
            } catch (\Exception $e) {
                log_message('error', 'QRCodeService: PNG generation failed despite GD being available: ' . $e->getMessage());
                throw new \Exception('PNG generation failed: ' . $e->getMessage());
            }
        } else {
            // Fall back to SVG when GD is not properly available
            log_message('warning', 'QRCodeService: Falling back to SVG generation (GD available: ' . ($gdAvailable ? 'yes' : 'no') . ', PNG functions: ' . ($pngFunctionsAvailable ? 'yes' : 'no') . ')');
            
            try {
                $writer = new SvgWriter();
                $result = $writer->write($qrCode);
                
                // Ensure file path has .svg extension
                if (!str_ends_with($filePath, '.svg')) {
                    $filePath = str_replace('.png', '.svg', $filePath);
                }
                
                log_message('info', 'QRCodeService: Generated SVG QR code as fallback (' . strlen($result->getString()) . ' bytes)');
                
            } catch (\Exception $e) {
                log_message('error', 'QRCodeService: SVG generation also failed: ' . $e->getMessage());
                throw new \Exception('Both PNG and SVG generation failed: ' . $e->getMessage());
            }
        }
        
        file_put_contents($filePath, $result->getString());
        
        return ['success' => true];
    }

    /**
     * Generate QR using Builder pattern (for advanced features like logos and labels)
     */
    private function generateWithBuilder(string $data, string &$filePath, array $options): array
    {
        // Detailed GD extension check and format selection
        $gdAvailable = extension_loaded('gd');
        $pngFunctionsAvailable = function_exists('imagecreatetruecolor') && function_exists('imagepng');
        
        log_message('info', 'QRCodeService Builder: GD extension check - loaded: ' . ($gdAvailable ? 'YES' : 'NO'));
        log_message('info', 'QRCodeService Builder: PNG functions check - available: ' . ($pngFunctionsAvailable ? 'YES' : 'NO'));
        
        if ($gdAvailable && $pngFunctionsAvailable) {
            // Force PNG writer for proper PNG generation
            $writer = new PngWriter();
            
            // Ensure file path has .png extension
            if (!str_ends_with($filePath, '.png')) {
                $filePath = str_replace('.svg', '.png', $filePath);
            }
            
            log_message('info', 'QRCodeService Builder: Configured for PNG generation');
        } else {
            // Fall back to SVG when GD is not properly available
            log_message('warning', 'QRCodeService Builder: Falling back to SVG generation (GD available: ' . ($gdAvailable ? 'yes' : 'no') . ', PNG functions: ' . ($pngFunctionsAvailable ? 'yes' : 'no') . ')');
            
            $writer = new SvgWriter();
            
            // Ensure file path has .svg extension
            if (!str_ends_with($filePath, '.svg')) {
                $filePath = str_replace('.png', '.svg', $filePath);
            }
        }
        
        $builder = Builder::create()
            ->writer($writer)
            ->data($data)
            ->encoding(new Encoding('UTF-8'))
            ->errorCorrectionLevel(ErrorCorrectionLevel::Medium)
            ->size($options['size'] ?? 500) // Increased from 300 to 500 for better scanning
            ->margin($options['margin'] ?? 10)
            ->roundBlockSizeMode(RoundBlockSizeMode::Margin)
            ->foregroundColor(new Color(0, 0, 0))
            ->backgroundColor(new Color(255, 255, 255));

        // Add logo if provided
        if (!empty($options['logo_path']) && file_exists($options['logo_path'])) {
            $logo = Logo::create($options['logo_path'])
                ->setResizeToWidth($options['logo_width'] ?? 50)
                ->setPunchoutBackground(true);
            $builder->logo($logo);
        }

        // Add label if provided
        if (!empty($options['label_text'])) {
            $label = Label::create($options['label_text'])
                ->setTextColor(new Color(0, 0, 0));
            $builder->label($label);
        }
        
        try {
            $result = $builder->build();
            file_put_contents($filePath, $result->getString());
            
            $format = ($gdAvailable && $pngFunctionsAvailable) ? 'PNG' : 'SVG';
            log_message('info', 'QRCodeService Builder: Successfully generated ' . $format . ' QR code (' . strlen($result->getString()) . ' bytes)');
            
            return ['success' => true];
            
        } catch (\Exception $e) {
            log_message('error', 'QRCodeService Builder: QR generation failed: ' . $e->getMessage());
            throw new \Exception('Builder QR generation failed: ' . $e->getMessage());
        }
    }

    /**
     * Scan QR Code from image file (for admin functionality)
     * Now supports encrypted QR codes
     */
    public function scanQRCode(string $imagePath): array
    {
        try {
            if (!file_exists($imagePath)) {
                return [
                    'success' => false,
                    'error' => 'Image file not found: ' . $imagePath
                ];
            }

            log_message('info', 'QRCodeService: Scanning QR code from ' . $imagePath);
            
            // Check if file is SVG - scanning library can't read SVG files
            $fileExtension = pathinfo($imagePath, PATHINFO_EXTENSION);
            if (strtolower($fileExtension) === 'svg') {
                log_message('warning', 'QRCodeService: Cannot scan SVG files - scanning library requires raster images (PNG/JPG)');
                return [
                    'success' => false,
                    'error' => 'SVG files cannot be scanned. QR scanning requires PNG/JPG format.',
                    'info' => 'The QR code was generated as SVG because GD extension is not available. To enable PNG generation and scanning, please install and enable the GD extension in PHP.',
                    'file_type' => 'svg',
                    'scanning_supported' => false,
                    'suggestion' => 'Enable GD extension for PNG QR generation which supports scanning.'
                ];
            }
            
            // Check if GD extension is available
            if (!extension_loaded('gd')) {
                log_message('warning', 'QRCodeService: GD extension not available for QR scanning');
                return [
                    'success' => false,
                    'error' => 'GD extension required for QR code scanning',
                    'info' => 'Install and enable GD extension to use QR scanning functionality'
                ];
            }

            $qrReader = new QrReader($imagePath);
            $text = $qrReader->text();
            
            if ($text) {
                log_message('info', 'QRCodeService: QR code scanned successfully');
                log_message('debug', 'QRCodeService: Scanned data = ' . substr($text, 0, 200) . '...');
                
                // Use encryption service to handle both encrypted and unencrypted QR codes
                $scanResult = $this->encryptionService->scanAndDecrypt($text);
                
                if ($scanResult['success']) {
                    return [
                        'success' => true,
                        'raw_text' => $text,
                        'decoded_data' => $scanResult['data'],
                        'is_encrypted' => $scanResult['is_encrypted'],
                        'metadata' => $scanResult['metadata'] ?? null,
                        'scan_timestamp' => date('Y-m-d H:i:s'),
                        'warning' => $scanResult['warning'] ?? null
                    ];
                } else {
                    // Fallback to basic JSON decoding if decryption fails
                    $decodedData = json_decode($text, true);
                    
                    return [
                        'success' => true,
                        'raw_text' => $text,
                        'decoded_data' => $decodedData,
                        'is_json' => json_last_error() === JSON_ERROR_NONE,
                        'is_encrypted' => false,
                        'scan_timestamp' => date('Y-m-d H:i:s'),
                        'decryption_error' => $scanResult['error'] ?? null
                    ];
                }
            } else {
                log_message('warning', 'QRCodeService: No QR code found in image');
                return [
                    'success' => false,
                    'error' => 'No QR code detected in the image'
                ];
            }

        } catch (\Exception $e) {
            log_message('error', 'QRCodeService Scan Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to scan QR code: ' . $e->getMessage(),
                'debug_info' => [
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ]
            ];
        }
    }

    /**
     * Scan QR Code from uploaded file (admin interface)
     */
    public function scanUploadedQR(array $uploadedFile): array
    {
        try {
            if ($uploadedFile['error'] !== UPLOAD_ERR_OK) {
                return [
                    'success' => false,
                    'error' => 'File upload error: ' . $uploadedFile['error']
                ];
            }

            $allowedTypes = ['image/png', 'image/jpeg', 'image/jpg', 'image/gif'];
            if (!in_array($uploadedFile['type'], $allowedTypes)) {
                return [
                    'success' => false,
                    'error' => 'Invalid file type. Please upload an image file.'
                ];
            }

            // Save temporary file
            $tempPath = $this->uploadPath . 'temp_scan_' . time() . '.tmp';
            move_uploaded_file($uploadedFile['tmp_name'], $tempPath);

            // Scan the QR code
            $result = $this->scanQRCode($tempPath);

            // Clean up temporary file
            if (file_exists($tempPath)) {
                unlink($tempPath);
            }

            return $result;

        } catch (\Exception $e) {
            log_message('error', 'QRCodeService Upload Scan Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to process uploaded file: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Verify if QR code file exists and create if missing
     */
    public function ensureQRFileExists(int $orderId): array
    {
        try {
            // Check for PNG files first, then SVG files
            $pngPattern = $this->uploadPath . 'order_' . $orderId . '_*.png';
            $svgPattern = $this->uploadPath . 'order_' . $orderId . '_*.svg';
            
            $pngFiles = glob($pngPattern);
            $svgFiles = glob($svgPattern);
            
            $existingFiles = array_merge($pngFiles, $svgFiles);
            
            if (!empty($existingFiles)) {
                $filePath = $existingFiles[0]; // Use the first found file
                $fileName = basename($filePath);
                $fileExtension = pathinfo($filePath, PATHINFO_EXTENSION);
                
                log_message('info', 'QRCodeService: Found existing QR file for order ' . $orderId . ' (format: ' . strtoupper($fileExtension) . ')');
                
                return [
                    'success' => true,
                    'exists' => true,
                    'file_path' => $filePath,
                    'file_name' => $fileName,
                    'format' => $fileExtension,
                    'url' => base_url('qr/download/' . $fileName)
                ];
            }
            
            log_message('info', 'QRCodeService: No existing QR file found for order ' . $orderId);
            return [
                'success' => true,
                'exists' => false,
                'message' => 'QR file needs to be generated'
            ];
            
        } catch (\Exception $e) {
            log_message('error', 'QRCodeService File Check Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get QR code with enhanced options (logo, label support)
     */
    public function generateEnhancedQR(array $orderData, array $enhancementOptions = []): array
    {
        $options = array_merge([
            'size' => 500, // Increased from 300 to 500 for better scanning
            'margin' => 10,
            'foreground_color' => [0, 0, 0],
            'background_color' => [255, 255, 255],
            'logo_path' => '',
            'logo_width' => 50,
            'label_text' => '',
            'label_color' => [0, 0, 0]
        ], $enhancementOptions);

        return $this->generateOrderQR($orderData, true, $options);
    }

    /**
     * Generate PNG QR code specifically for scanning (requires GD extension)
     */
    public function generateScanableQR(array $orderData): array
    {
        try {
            if (!extension_loaded('gd')) {
                return [
                    'success' => false,
                    'error' => 'GD extension required for generating scannable PNG QR codes',
                    'info' => 'SVG QR codes work for display but cannot be scanned by the admin scanner'
                ];
            }
            
            $qrData = json_encode($orderData);
            $fileName = 'scannable_order_' . $orderData['id'] . '_' . time() . '.png';
            $filePath = $this->uploadPath . $fileName;
            
            log_message('info', 'QRCodeService: Generating scannable PNG QR for order ' . $orderData['id']);
            
            // Force PNG generation for scanning with larger size
            $qrCode = new QrCode(
                data: $qrData,
                encoding: new Encoding('UTF-8'),
                errorCorrectionLevel: ErrorCorrectionLevel::Medium,
                size: 500, // Increased from 300 to 500 for better scanning
                margin: 10,
                roundBlockSizeMode: RoundBlockSizeMode::Margin,
                foregroundColor: new Color(0, 0, 0),
                backgroundColor: new Color(255, 255, 255)
            );

            $writer = new PngWriter();
            $result = $writer->write($qrCode);
            
            file_put_contents($filePath, $result->getString());
            
            log_message('info', 'QRCodeService: Scannable PNG QR generated at ' . $filePath);
            
            return [
                'success' => true,
                'file_path' => $filePath,
                'file_name' => $fileName,
                'format' => 'png',
                'scannable' => true,
                'url' => base_url('qr/download/' . $fileName)
            ];
            
        } catch (\Exception $e) {
            log_message('error', 'QRCodeService Scannable QR Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to generate scannable QR: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Batch scan multiple QR codes (for admin bulk processing)
     */
    public function batchScanQRCodes(array $imagePaths): array
    {
        $results = [];
        
        foreach ($imagePaths as $index => $imagePath) {
            $result = $this->scanQRCode($imagePath);
            $results[$index] = array_merge($result, ['file_path' => $imagePath]);
        }

        $successCount = count(array_filter($results, function($r) { return $r['success']; }));
        
        return [
            'batch_results' => $results,
            'total_processed' => count($imagePaths),
            'successful_scans' => $successCount,
            'failed_scans' => count($imagePaths) - $successCount
        ];
    }

    /**
     * Get system QR generation status and capabilities
     */
    public function getSystemStatus(): array
    {
        $gdAvailable = extension_loaded('gd');
        $gdVersion = $gdAvailable ? (function_exists('gd_info') ? gd_info()['GD Version'] ?? 'Available' : 'Available') : 'Not Available';
        
        // Get encryption service status
        $encryptionStatus = $this->encryptionService ? $this->encryptionService->getServiceStatus() : [
            'encryption_available' => false,
            'error' => 'Encryption service not initialized'
        ];
        
        return [
            'gd_extension' => [
                'available' => $gdAvailable,
                'version' => $gdVersion,
                'status' => $gdAvailable ? 'enabled' : 'disabled'
            ],
            'qr_generation' => [
                'png_support' => $gdAvailable,
                'svg_support' => true,
                'preferred_format' => $gdAvailable ? 'PNG' : 'SVG',
                'fallback_available' => true
            ],
            'qr_scanning' => [
                'png_scanning' => $gdAvailable,
                'svg_scanning' => false,
                'recommendations' => $gdAvailable ? 
                    'System ready for optimal QR generation and scanning' : 
                    'Enable GD extension for PNG generation and scanning support'
            ],
            'qr_encryption' => [
                'enabled' => $encryptionStatus['encryption_available'] ?? false,
                'cipher' => $encryptionStatus['cipher'] ?? 'N/A',
                'status' => $encryptionStatus['encryption_available'] ? 'ready' : 'disabled',
                'key_configured' => $encryptionStatus['key_configured'] ?? false
            ],
            'php_version' => phpversion(),
            'upload_path' => $this->uploadPath,
            'upload_path_writable' => is_writable($this->uploadPath)
        ];
    }
    
    /**
     * Check if QR encryption is available
     */
    public function isEncryptionAvailable(): bool
    {
        return $this->encryptionService !== null && 
               $this->encryptionService->getServiceStatus()['encryption_available'];
    }
    
    /**
     * Generate QR with automatic encryption detection
     */
    public function generateSecureQR(array $orderData, array $options = []): array
    {
        // Use encryption by default if available
        $useEncryption = $options['force_unencrypted'] ?? false ? false : $this->isEncryptionAvailable();
        
        if ($useEncryption) {
            log_message('info', 'QRCodeService: Generating encrypted QR for enhanced security');
            return $this->generateEncryptedOrderQR($orderData, $options);
        } else {
            log_message('info', 'QRCodeService: Generating unencrypted QR (encryption not available or disabled)');
            return $this->generateOrderQR($orderData, false, $options);
        }
    }
}