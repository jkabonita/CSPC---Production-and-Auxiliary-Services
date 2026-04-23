<?php

namespace App\Controllers;

use App\Services\QRCodeService;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Zxing\QrReader;

class QRConfigTest extends BaseController
{
    private QRCodeService $qrService;

    public function __construct()
    {
        $this->qrService = new QRCodeService();
    }

    /**
     * Test page for QR configuration
     */
    public function index(): string
    {
        return view('qr_config_test');
    }

    /**
     * Test Endroid QR Generation
     */
    public function testGeneration()
    {
        try {
            log_message('info', 'QRConfigTest: Testing QR generation');

            $testData = [
                'id' => 999,
                'student_id' => 'TEST001',
                'total_amount' => 99.99,
                'order_date' => date('Y-m-d H:i:s'),
                'test_purpose' => 'Configuration Test',
                'timestamp' => time()
            ];

            // Test using our QRCodeService
            $result = $this->qrService->generateOrderQR($testData);

            if ($result['success']) {
                log_message('info', 'QRConfigTest: QR generation successful');
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'QR generation successful using QRCodeService',
                    'result' => $result,
                    'test_data' => $testData
                ]);
            } else {
                log_message('error', 'QRConfigTest: QR generation failed via service');
                
                // Fallback: Test direct Endroid usage
                return $this->testDirectEndroid($testData);
            }

        } catch (\Exception $e) {
            log_message('error', 'QRConfigTest Generation Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Test direct Endroid usage
     */
    private function testDirectEndroid(array $testData)
    {
        try {
            log_message('info', 'QRConfigTest: Testing direct Endroid usage');

            $qrData = json_encode($testData);
            $uploadPath = WRITEPATH . 'uploads/qr_codes/';
            
            if (!is_dir($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }

            // Direct Endroid v6.x usage
            $qrCode = new QrCode(
                data: $qrData,
                encoding: new Encoding('UTF-8'),
                errorCorrectionLevel: ErrorCorrectionLevel::Medium,
                size: 300,
                margin: 10,
                foregroundColor: new Color([0, 0, 0]),
                backgroundColor: new Color([255, 255, 255])
            );

            $writer = new PngWriter();
            $result = $writer->write($qrCode);

            $fileName = 'direct_test_' . time() . '.png';
            $filePath = $uploadPath . $fileName;
            file_put_contents($filePath, $result->getString());

            log_message('info', 'QRConfigTest: Direct Endroid generation successful');

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Direct Endroid QR generation successful',
                'file_path' => $filePath,
                'file_name' => $fileName,
                'file_size' => filesize($filePath),
                'download_url' => base_url('qr/download/' . $fileName),
                'test_data' => $testData
            ]);

        } catch (\Exception $e) {
            log_message('error', 'QRConfigTest Direct Endroid Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Direct Endroid failed: ' . $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Test QR Scanning
     */
    public function testScanning()
    {
        try {
            $filePath = $this->request->getPost('file_path');
            
            if (!$filePath || !file_exists($filePath)) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'File path required and must exist'
                ]);
            }

            log_message('info', 'QRConfigTest: Testing QR scanning for: ' . $filePath);

            // Test using QRCodeService
            $result = $this->qrService->scanQRCode($filePath);

            if ($result['success']) {
                log_message('info', 'QRConfigTest: QR scanning successful via service');
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'QR scanning successful using QRCodeService',
                    'result' => $result
                ]);
            } else {
                log_message('warning', 'QRConfigTest: QR scanning failed via service, trying direct');
                
                // Fallback: Test direct scanner usage
                return $this->testDirectScanning($filePath);
            }

        } catch (\Exception $e) {
            log_message('error', 'QRConfigTest Scanning Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Test direct QR scanning
     */
    private function testDirectScanning(string $filePath)
    {
        try {
            log_message('info', 'QRConfigTest: Testing direct QR scanning');

            $qrReader = new QrReader($filePath);
            $scannedText = $qrReader->text();

            if ($scannedText) {
                $decodedData = json_decode($scannedText, true);
                $isValidJson = json_last_error() === JSON_ERROR_NONE;

                log_message('info', 'QRConfigTest: Direct QR scanning successful');

                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Direct QR scanning successful',
                    'raw_text' => $scannedText,
                    'decoded_data' => $decodedData,
                    'is_valid_json' => $isValidJson,
                    'text_length' => strlen($scannedText)
                ]);
            } else {
                log_message('warning', 'QRConfigTest: No QR code detected in image');
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'No QR code detected in the image'
                ]);
            }

        } catch (\Exception $e) {
            log_message('error', 'QRConfigTest Direct Scanning Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Direct scanning failed: ' . $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Test complete round-trip
     */
    public function testRoundTrip()
    {
        try {
            log_message('info', 'QRConfigTest: Starting round-trip test');

            $testData = [
                'id' => 777,
                'student_id' => 'ROUND001',
                'total_amount' => 77.77,
                'order_date' => date('Y-m-d H:i:s'),
                'test_purpose' => 'Round-trip Test',
                'timestamp' => time()
            ];

            // Step 1: Generate QR
            $generationResult = $this->qrService->generateOrderQR($testData);
            
            if (!$generationResult['success']) {
                throw new \Exception('Generation failed: ' . $generationResult['error']);
            }

            // Step 2: Scan the generated QR
            $scanResult = $this->qrService->scanQRCode($generationResult['file_path']);
            
            if (!$scanResult['success']) {
                throw new \Exception('Scanning failed: ' . $scanResult['error']);
            }

            // Step 3: Verify data integrity
            $originalData = $testData;
            $scannedData = $scanResult['decoded_data'];
            $dataMatches = $originalData === $scannedData;

            log_message('info', 'QRConfigTest: Round-trip test completed - Data integrity: ' . ($dataMatches ? 'PASS' : 'FAIL'));

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Round-trip test completed',
                'generation' => $generationResult,
                'scanning' => $scanResult,
                'data_integrity' => $dataMatches,
                'original_data' => $originalData,
                'scanned_data' => $scannedData,
                'test_summary' => [
                    'generation_success' => $generationResult['success'],
                    'scanning_success' => $scanResult['success'],
                    'data_integrity' => $dataMatches,
                    'overall_status' => $dataMatches ? 'PASS' : 'FAIL'
                ]
            ]);

        } catch (\Exception $e) {
            log_message('error', 'QRConfigTest Round-trip Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Get library status
     */
    public function libraryStatus()
    {
        try {
            $status = [
                'endroid_qr' => [
                    'available' => class_exists('Endroid\\QrCode\\QrCode'),
                    'version' => 'v6.x',
                    'classes' => [
                        'QrCode' => class_exists('Endroid\\QrCode\\QrCode'),
                        'PngWriter' => class_exists('Endroid\\QrCode\\Writer\\PngWriter'),
                        'ErrorCorrectionLevel' => class_exists('Endroid\\QrCode\\ErrorCorrectionLevel'),
                        'Color' => class_exists('Endroid\\QrCode\\Color\\Color'),
                        'Encoding' => class_exists('Endroid\\QrCode\\Encoding\\Encoding')
                    ]
                ],
                'qr_scanner' => [
                    'available' => class_exists('Zxing\\QrReader'),
                    'version' => 'v2.x',
                    'classes' => [
                        'QrReader' => class_exists('Zxing\\QrReader')
                    ]
                ],
                'php_info' => [
                    'version' => PHP_VERSION,
                    'extensions' => [
                        'gd' => extension_loaded('gd'),
                        'imagick' => extension_loaded('imagick'),
                        'fileinfo' => extension_loaded('fileinfo')
                    ]
                ],
                'storage' => [
                    'qr_directory' => WRITEPATH . 'uploads/qr_codes/',
                    'directory_exists' => is_dir(WRITEPATH . 'uploads/qr_codes/'),
                    'writable' => is_writable(WRITEPATH . 'uploads/')
                ]
            ];

            return $this->response->setJSON([
                'success' => true,
                'status' => $status,
                'ready_for_use' => $status['endroid_qr']['available'] && $status['qr_scanner']['available']
            ]);

        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
}