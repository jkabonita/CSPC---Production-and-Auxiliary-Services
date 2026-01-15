<?php

/**
 * QR Libraries Test Script
 * Tests both Endroid QR generation and QR scanning functionality
 */

// Include CodeIgniter's autoloader
require_once FCPATH . '../vendor/autoload.php';

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Zxing\QrReader;

class QRLibrariesTest
{
    private string $testDir;

    public function __construct()
    {
        $this->testDir = WRITEPATH . 'uploads/qr_test/';
        if (!is_dir($this->testDir)) {
            mkdir($this->testDir, 0755, true);
        }
    }

    /**
     * Test Endroid QR Code Generation (v6.x)
     */
    public function testQRGeneration(): array
    {
        try {
            echo "Testing Endroid QR Code Generation (v6.x)...\n";

            $testData = json_encode([
                'id' => 123,
                'student_id' => 'STU001',
                'total_amount' => 150.50,
                'order_date' => date('Y-m-d H:i:s'),
                'test' => 'QR Libraries Test'
            ]);

            // Test 1: Basic QR Code using constructor (v6.x API)
            $qrCode = new QrCode(
                data: $testData,
                encoding: new Encoding('UTF-8'),
                errorCorrectionLevel: ErrorCorrectionLevel::Medium,
                size: 300,
                margin: 10,
                foregroundColor: new Color([0, 0, 0]),
                backgroundColor: new Color([255, 255, 255])
            );

            $writer = new PngWriter();
            $result = $writer->write($qrCode);

            $testFile = $this->testDir . 'test_qr_' . time() . '.png';
            file_put_contents($testFile, $result->getString());

            echo " Endroid QR Generation: SUCCESS\n";
            echo "   File: " . basename($testFile) . "\n";
            echo "   Size: " . filesize($testFile) . " bytes\n";
            echo "   Data: " . substr($testData, 0, 50) . "...\n\n";

            return [
                'success' => true,
                'file_path' => $testFile,
                'data' => $testData,
                'file_size' => filesize($testFile)
            ];

        } catch (\Exception $e) {
            echo "Endroid QR Generation: FAILED\n";
            echo "   Error: " . $e->getMessage() . "\n\n";
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Test QR Scanner Library
     */
    public function testQRScanning(string $qrFilePath): array
    {
        try {
            echo "Testing QR Scanner (khanamiryan/qrcode-detector-decoder)...\n";

            if (!file_exists($qrFilePath)) {
                throw new \Exception('QR file not found: ' . $qrFilePath);
            }

            $qrReader = new QrReader($qrFilePath);
            $scannedText = $qrReader->text();

            if ($scannedText) {
                $decodedData = json_decode($scannedText, true);
                $isValidJson = json_last_error() === JSON_ERROR_NONE;

                echo "✅ QR Scanner: SUCCESS\n";
                echo "   Scanned Length: " . strlen($scannedText) . " characters\n";
                echo "   Valid JSON: " . ($isValidJson ? 'Yes' : 'No') . "\n";
                if ($isValidJson && isset($decodedData['id'])) {
                    echo "   Order ID: " . $decodedData['id'] . "\n";
                }
                echo "   Raw Data: " . substr($scannedText, 0, 100) . "...\n\n";

                return [
                    'success' => true,
                    'raw_text' => $scannedText,
                    'decoded_data' => $decodedData,
                    'is_valid_json' => $isValidJson
                ];
            } else {
                echo "QR Scanner: FAILED - No QR code detected\n\n";
                return [
                    'success' => false,
                    'error' => 'No QR code detected in image'
                ];
            }

        } catch (\Exception $e) {
            echo "QR Scanner: FAILED\n";
            echo "   Error: " . $e->getMessage() . "\n\n";
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Test complete round-trip: Generate → Scan → Verify
     */
    public function testRoundTrip(): array
    {
        echo "Testing Complete QR Round-Trip (Generate → Scan → Verify)...\n\n";

        // Step 1: Generate QR
        $generationResult = $this->testQRGeneration();
        if (!$generationResult['success']) {
            return $generationResult;
        }

        // Step 2: Scan the generated QR
        $scanResult = $this->testQRScanning($generationResult['file_path']);
        if (!$scanResult['success']) {
            return $scanResult;
        }

        // Step 3: Verify data integrity
        $originalData = json_decode($generationResult['data'], true);
        $scannedData = $scanResult['decoded_data'];

        $dataMatches = $originalData === $scannedData;

        echo "Data Verification:\n";
        echo "   Original ID: " . $originalData['id'] . "\n";
        echo "   Scanned ID: " . $scannedData['id'] . "\n";
        echo "   Data Integrity: " . ($dataMatches ? 'PERFECT MATCH' : 'MISMATCH') . "\n\n";

        return [
            'success' => true,
            'generation' => $generationResult,
            'scanning' => $scanResult,
            'data_integrity' => $dataMatches,
            'test_file' => $generationResult['file_path']
        ];
    }

    /**
     * Test library versions and compatibility
     */
    public function testLibraryVersions(): void
    {
        echo "Library Information:\n";
        
        // Check Endroid QR Code
        try {
            $reflection = new \ReflectionClass('Endroid\\QrCode\\QrCode');
            $endroidPath = dirname($reflection->getFileName());
            echo "   Endroid QR Code: Loaded from " . $endroidPath . "\n";
        } catch (\Exception $e) {
            echo "   Endroid QR Code: Not found\n";
        }

        // Check QR Scanner
        try {
            $reflection = new \ReflectionClass('Zxing\\QrReader');
            $scannerPath = dirname($reflection->getFileName());
            echo "   QR Scanner: Loaded from " . $scannerPath . "\n";
        } catch (\Exception $e) {
            echo "   QR Scanner: Not found\n";
        }

        // Check PHP version
        echo "   PHP Version: " . PHP_VERSION . "\n";
        echo "   PHP Extensions: GD " . (extension_loaded('gd') ? '✅' : '❌') . 
             ", ImageMagick " . (extension_loaded('imagick') ? '✅' : '❌') . "\n\n";
    }

    /**
     * Run all tests
     */
    public function runAllTests(): array
    {
        echo "QR Libraries Configuration Test\n";
        echo "==================================\n\n";

        $this->testLibraryVersions();
        $result = $this->testRoundTrip();

        echo "Test Summary:\n";
        echo "   Generation: " . ($result['generation']['success'] ? '✅ PASS' : '❌ FAIL') . "\n";
        echo "   Scanning: " . ($result['scanning']['success'] ? '✅ PASS' : '❌ FAIL') . "\n";
        echo "   Data Integrity: " . ($result['data_integrity'] ? '✅ PASS' : '❌ FAIL') . "\n";
        echo "   Overall Status: " . ($result['success'] && $result['data_integrity'] ? '🎉 ALL TESTS PASSED' : '⚠️ ISSUES DETECTED') . "\n\n";

        if (isset($result['test_file'])) {
            echo "📁 Test file created: " . basename($result['test_file']) . "\n";
        }

        return $result;
    }
}

// Run tests if called directly
if (php_sapi_name() === 'cli' || (isset($_GET['run_test']) && $_GET['run_test'] === 'true')) {
    $tester = new QRLibrariesTest();
    $result = $tester->runAllTests();
    
    if (!$result['success'] || !$result['data_integrity']) {
        exit(1); // Exit with error code if tests failed
    }
}