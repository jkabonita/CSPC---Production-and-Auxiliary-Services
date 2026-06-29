<?php

namespace App\Services;

use thiagoalessio\TesseractOCR\TesseractOCR;
use App\Services\AddressVerificationService;

/**
 * Enhanced OCR Service for Philippine Driver's License
 * Optimized for format: "HUGO, TERESITA INTIA" and license "E07-10-001161"
 */
class OCRService
{
    private $useCloudOCR = true;
    private $ocrSpaceApiKey = null;

    public function __construct()
    {
        $this->useCloudOCR = env('OCR_USE_CLOUD', true);
        $apiKey = env('OCR_SPACE_API_KEY', null);
        
        if ($apiKey) {
            $apiKey = trim($apiKey, "'\"");
        }
        
        $this->ocrSpaceApiKey = $apiKey;
        
        log_message('debug', '[OCR-SERVICE] Initialized - Cloud mode: ' . ($this->useCloudOCR ? 'YES' : 'NO'));
    }

    /**
     * Extract Student ID number from CSPC Student ID Card with conditional legitimacy validation
     * Format: SN: 221001064 (9 digits or alphanumeric)
     * Validates for CSPC authenticity using keywords: "Camarines Sur Polytechnic Colleges Nabua Camarines Sur SN"
     * Validation only applies to @my.cspc.edu.ph emails (students), not @cspc.edu.ph (employees) or other emails
     */
    public function extractStudentIDFromCard(string $imagePath, ?string $userEmail = null): array
    {
        log_message('info', '[OCR-STUDENT-ID] Processing Student ID card: ' . basename($imagePath));

        try {
            $result = $this->extractTextCloudOCR($imagePath);
            
            if (!$result['success']) {
                return [
                    'success' => false,
                    'student_id_number' => null,
                    'student_name' => null,
                    'confidence' => 0,
                    'raw_text' => '',
                    'error' => $result['error'] ?? 'Failed to extract text from Student ID'
                ];
            }
            
            $text = $result['text'] ?? '';
            $rawText = $result['raw_text'] ?? $text;
            
            if (empty($text)) {
                return [
                    'success' => false,
                    'student_id_number' => null,
                    'student_name' => null,
                    'confidence' => 0,
                    'raw_text' => '',
                    'error' => 'No text extracted from Student ID card'
                ];
            }

            log_message('info', '[OCR-STUDENT-ID] Extracted text: ' . substr($text, 0, 500));

            // Determine if CSPC legitimacy validation should be applied
            $shouldValidate = $this->shouldApplyCSPCValidation($userEmail);
            log_message('info', '[OCR-STUDENT-ID] User email: ' . ($userEmail ?: 'NOT PROVIDED') . ', Should validate: ' . ($shouldValidate ? 'YES' : 'NO'));

            // CSPC Legitimacy Check - Only for @my.cspc.edu.ph emails (verified students)
            if ($shouldValidate) {
                $legitimacyCheck = $this->validateCSPCStudentID($text);
                if (!$legitimacyCheck['is_valid']) {
                    log_message('warning', '[OCR-STUDENT-ID] Failed CSPC legitimacy check: ' . $legitimacyCheck['reason']);
                    return [
                        'success' => false,
                        'student_id_number' => null,
                        'student_name' => null,
                        'confidence' => 0,
                        'raw_text' => '', // Hide raw text in response
                        'error' => 'Invalid Student ID: ' . $legitimacyCheck['reason']
                    ];
                }
                log_message('info', '[OCR-STUDENT-ID] ✅ CSPC legitimacy check passed');
            } else {
                log_message('info', '[OCR-STUDENT-ID] ⏭️ Skipping CSPC legitimacy validation (not required for this email type)');
            }

            $studentIdNumber = $this->findStudentIDNumberInText($text);
            $confidence = $this->assessStudentIDExtractionQuality($studentIdNumber, null, $text);

            log_message('info', '[OCR-STUDENT-ID] ID: ' . ($studentIdNumber ?: 'NOT FOUND') . ', Confidence: ' . $confidence . '%');

            return [
                'success' => !empty($studentIdNumber),
                'student_id_number' => $studentIdNumber,
                'student_name' => null,
                'confidence' => $confidence,
                'raw_text' => '', // Hide raw text in response
                'error' => empty($studentIdNumber) ? 'Could not find Student ID number in card. Please ensure the image is clear.' : null
            ];
        } catch (\Exception $e) {
            log_message('error', '[OCR-STUDENT-ID] Error: ' . $e->getMessage());
            return [
                'success' => false,
                'student_id_number' => null,
                'student_name' => null,
                'confidence' => 0,
                'raw_text' => '',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Validate that the extracted text is from a legitimate CSPC Student ID card
     * Checks for required keywords: "Camarines Sur Polytechnic Colleges Nabua Camarines Sur SN"
     */
    private function validateCSPCStudentID(string $text): array
    {
        log_message('debug', '[OCR-CSPC-VALIDATION] Validating CSPC Student ID legitimacy');
        
        // Convert to uppercase for case-insensitive matching
        $upperText = strtoupper($text);
        
        // Required keywords for CSPC Student ID verification
        $requiredKeywords = [
            'CAMARINES SUR' => false,
            'POLYTECHNIC' => false,
            'COLLEGES' => false,
            'NABUA' => false,
            'SN' => false  // Student Number identifier
        ];
        
        // Optional but highly indicative keywords
        $optionalKeywords = [
            'CSPC' => false,
            'STUDENT' => false,
            'IDENTIFICATION' => false,
            'CARD' => false
        ];
        
        // Check for required keywords
        $foundRequired = 0;
        foreach ($requiredKeywords as $keyword => $found) {
            if (strpos($upperText, $keyword) !== false) {
                $requiredKeywords[$keyword] = true;
                $foundRequired++;
                log_message('debug', '[OCR-CSPC-VALIDATION] Found required keyword: ' . $keyword);
            }
        }
        
        // Check for optional keywords
        $foundOptional = 0;
        foreach ($optionalKeywords as $keyword => $found) {
            if (strpos($upperText, $keyword) !== false) {
                $optionalKeywords[$keyword] = true;
                $foundOptional++;
                log_message('debug', '[OCR-CSPC-VALIDATION] Found optional keyword: ' . $keyword);
            }
        }
        
        // Validation logic:
        // Must have at least 4 of 5 required keywords
        // OR at least 3 required + 2 optional keywords
        $isValid = false;
        $reason = '';
        
        if ($foundRequired >= 4) {
            $isValid = true;
            log_message('info', '[OCR-CSPC-VALIDATION] ✅ Passed with ' . $foundRequired . '/5 required keywords');
        } elseif ($foundRequired >= 3 && $foundOptional >= 2) {
            $isValid = true;
            log_message('info', '[OCR-CSPC-VALIDATION] ✅ Passed with ' . $foundRequired . '/5 required + ' . $foundOptional . ' optional keywords');
        } else {
            $reason = 'This does not appear to be a valid CSPC Student ID card. Please upload a clear image of your official CSPC Student ID.';
            
            log_message('warning', '[OCR-CSPC-VALIDATION] ❌ Failed validation: ' . $reason);
            log_message('debug', '[OCR-CSPC-VALIDATION] Found only ' . $foundRequired . '/5 required, ' . $foundOptional . ' optional keywords');
        }
        
        // Additional security check - look for suspicious patterns that indicate fake IDs
        if ($isValid) {
            $suspiciousPatterns = [
                '/FAKE/i',
                '/TEST/i',
                '/SAMPLE/i',
                '/TEMPLATE/i',
                '/DUMMY/i'
            ];
            
            foreach ($suspiciousPatterns as $pattern) {
                if (preg_match($pattern, $text)) {
                    $isValid = false;
                    $reason = 'This appears to be a test, sample, or fake student ID card.';
                    log_message('warning', '[OCR-CSPC-VALIDATION] ❌ Detected suspicious pattern: ' . $pattern);
                    break;
                }
            }
        }
        
        return [
            'is_valid' => $isValid,
            'reason' => $reason,
            'found_required' => $foundRequired,
            'found_optional' => $foundOptional,
            'required_keywords' => $requiredKeywords,
            'optional_keywords' => $optionalKeywords
        ];
    }

    /**
     * Find Student ID number in text
     * Formats: SN: 221001064, Student No: ABC123, ID: 221001064
     */
    private function findStudentIDNumberInText(string $text): ?string
    {
        $lines = explode("\n", $text);
        
        // Priority 1: Look for "SN:" or "Student No:" or "ID:" labels
        $labels = ['SN:', 'SN', 'STUDENT NO', 'STUDENT NUMBER', 'ID NO', 'ID NUMBER', 'STUDENT ID'];
        
        foreach ($lines as $line) {
            foreach ($labels as $label) {
                if (stripos($line, $label) !== false) {
                    // Try to extract alphanumeric ID after the label
                    if (preg_match('/' . preg_quote($label, '/') . '\s*:?\s*([A-Z0-9]{3,50})/i', $line, $matches)) {
                        $studentId = strtoupper(trim($matches[1]));
                        if ($this->isValidStudentIDNumber($studentId)) {
                            log_message('info', '[OCR-STUDENT-ID] Found via label "' . $label . '": ' . $studentId);
                            return $studentId;
                        }
                    }
                }
            }
        }

        // Priority 2: Look for patterns that match student ID formats
        // 9-digit numeric: 221001064
        // Alphanumeric: ABC123, BSIT2024001, etc.
        foreach ($lines as $line) {
            // Match 9-digit numbers
            if (preg_match('/\b(\d{9})\b/', $line, $matches)) {
                $studentId = $matches[1];
                log_message('info', '[OCR-STUDENT-ID] Found 9-digit pattern: ' . $studentId);
                return $studentId;
            }
            
            // Match alphanumeric patterns (3-20 chars, must have both letters and numbers)
            if (preg_match('/\b([A-Z]{2,4}\d{3,})\b/i', $line, $matches)) {
                $studentId = strtoupper($matches[1]);
                if ($this->isValidStudentIDNumber($studentId)) {
                    log_message('info', '[OCR-STUDENT-ID] Found alphanumeric pattern: ' . $studentId);
                    return $studentId;
                }
            }
        }

        log_message('warning', '[OCR-STUDENT-ID] No Student ID number found');
        return null;
    }

    /**
     * Find student name in CSPC Student ID card
     */
    private function findStudentNameInText(string $text): ?string
    {
        $lines = array_filter(array_map('trim', explode("\n", $text)));

        // Look for name patterns - typically all caps, 2-4 words
        foreach ($lines as $line) {
            // Skip lines with numbers (likely student ID or dates)
            if (preg_match('/\d/', $line)) {
                continue;
            }

            // Look for all-caps names with 2-4 words
            if (preg_match('/^[A-Z][A-Z\s]{5,50}$/', $line)) {
                $words = preg_split('/\s+/', $line);
                if (count($words) >= 2 && count($words) <= 4) {
                    if ($this->isValidStudentName($line)) {
                        $name = $this->formatName($line);
                        log_message('info', '[OCR-STUDENT-ID] Found name: ' . $name);
                        return $name;
                    }
                }
            }
        }

        return null;
    }

    /**
     * Validate student ID number format
     */
    private function isValidStudentIDNumber(string $id): bool
    {
        // Must be 3-50 characters
        if (strlen($id) < 3 || strlen($id) > 50) {
            return false;
        }

        // Must be alphanumeric only
        if (!preg_match('/^[A-Z0-9]+$/i', $id)) {
            return false;
        }

        // Exclude common false positives
        $excludePatterns = [
            '/^(CSPC|CAMARINES|SUR|POLY|POLYTECHNIC|COLLEGE|STUDENT|CARD|ID)$/i',
            '/^(ISO|TUV|SUD)$/i',
        ];

        foreach ($excludePatterns as $pattern) {
            if (preg_match($pattern, $id)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Validate student name
     */
    private function isValidStudentName(string $name): bool
    {
        $name = trim($name);
        
        // Must be 5-100 characters
        if (strlen($name) < 5 || strlen($name) > 100) {
            return false;
        }

        // Must contain only letters, spaces, and common name characters
        if (!preg_match('/^[A-Za-z\s\-\.]+$/', $name)) {
            return false;
        }

        // Exclude institution names and common false positives
        $excludedWords = [
            'CSPC', 'CAMARINES', 'SUR', 'POLYTECHNIC', 'COLLEGE', 'COLLEGES',
            'NABUA', 'STUDENT', 'IDENTIFICATION', 'CARD', 'VALID', 'UNTIL',
            'ISSUED', 'SIGNATURE', 'HOLDER', 'BEARER', 'PHOTO'
        ];

        $upperName = strtoupper($name);
        foreach ($excludedWords as $excluded) {
            if (strpos($upperName, $excluded) !== false) {
                return false;
            }
        }

        return true;
    }

    /**
     * Assess quality of student ID extraction
     */
    private function assessStudentIDExtractionQuality(?string $studentIdNumber, ?string $studentName, string $rawText): int
    {
        $score = 0;

        // Found student ID number (70 points)
        if (!empty($studentIdNumber)) {
            $score += 70;

            // Valid format (20 points)
            if ($this->isValidStudentIDNumber($studentIdNumber)) {
                $score += 20;
            }
        }

        // Text quality indicators (10 points)
        $textLength = strlen($rawText);
        if ($textLength > 100) {
            $score += 5; // Good amount of text extracted
        } elseif ($textLength > 50) {
            $score += 3;
        }

        // Contains relevant keywords (10 points)
        $keywords = ['CSPC', 'STUDENT', 'CAMARINES', 'POLYTECHNIC', 'COLLEGE', 'SN'];
        $foundKeywords = 0;
        foreach ($keywords as $keyword) {
            if (stripos($rawText, $keyword) !== false) {
                $foundKeywords++;
            }
        }
        if ($foundKeywords >= 2) {
            $score += 10;
        } elseif ($foundKeywords >= 1) {
            $score += 5;
        }

        return min(100, $score);
    }

    /**
     * Extract text from image using OCR (cloud or local)
     */
    public function extractText(string $imagePath): array
    {
        if ($this->useCloudOCR && $this->ocrSpaceApiKey) {
            return $this->extractTextCloudOCR($imagePath);
        }

        return $this->extractTextTesseract($imagePath);
    }

    /**
     * Extract text using OCR.space cloud API
     * Enhanced with robust error handling for HTML responses and network issues
     */
    private function extractTextCloudOCR(string $imagePath): array
    {
        try {
            // Validate API key first
            if (empty($this->ocrSpaceApiKey)) {
                log_message('error', '[OCR-CLOUD] No API key configured');
                return [
                    'success' => false,
                    'text' => '',
                    'error' => 'OCR service not configured. Please contact administrator.'
                ];
            }

            if (!file_exists($imagePath)) {
                return [
                    'success' => false,
                    'text' => '',
                    'error' => 'File not found: ' . basename($imagePath)
                ];
            }

            $fileSize = filesize($imagePath);
            $maxSize = 1024 * 1024; // 1MB limit for OCR.space API
            
            // If file is too large, compress it
            if ($fileSize > $maxSize) {
                log_message('info', '[OCR-CLOUD] File too large (' . round($fileSize / 1024) . 'KB), compressing...');
                $compressedPath = $this->compressImage($imagePath, $maxSize);
                
                if (!$compressedPath) {
                    return [
                        'success' => false,
                        'text' => '',
                        'error' => 'Image too large and compression failed. Please upload a smaller file (max 1MB).'
                    ];
                }
                
                $imagePath = $compressedPath;
                $fileSize = filesize($imagePath);
                log_message('info', '[OCR-CLOUD] Compressed to ' . round($fileSize / 1024) . 'KB');
            }

            log_message('info', '[OCR-CLOUD] Starting cloud OCR extraction for: ' . basename($imagePath) . ' (' . round($fileSize / 1024) . 'KB)');

            // Prepare API request
            $cFile = new \CURLFile($imagePath);
            $apiUrl = 'https://api.ocr.space/parse/image';

            $postData = [
                'apikey' => $this->ocrSpaceApiKey,
                'file' => $cFile,
                'language' => 'eng',
                'isOverlayRequired' => 'false',
                'detectOrientation' => 'true',
                'scale' => 'true',
                'OCREngine' => '2',
                'isTable' => 'false',
                'filetype' => strtoupper($this->getFileExtension($imagePath))
            ];

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $apiUrl);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 60); // Increased timeout for large files
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_USERAGENT, 'CSPC-VehiclePass-OCR/1.0');

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            $curlErrno = curl_errno($ch);
            curl_close($ch);

            // Handle cURL errors
            if ($curlError || $curlErrno) {
                log_message('error', '[OCR-CLOUD] cURL error (' . $curlErrno . '): ' . $curlError);
                
                // Provide user-friendly error messages
                $userError = 'Network connection error. Please try again.';
                if ($curlErrno == CURLE_OPERATION_TIMEDOUT || $curlErrno == 28) {
                    $userError = 'OCR service timeout. Please try with a smaller or clearer image.';
                } elseif ($curlErrno == CURLE_COULDNT_CONNECT || $curlErrno == 7) {
                    $userError = 'Cannot connect to OCR service. Please check internet connection.';
                } elseif ($curlErrno == CURLE_SSL_CONNECT_ERROR || $curlErrno == 35) {
                    $userError = 'Secure connection failed. Please try again.';
                }
                
                return [
                    'success' => false,
                    'text' => '',
                    'error' => $userError
                ];
            }

            // Handle empty response
            if (empty($response)) {
                log_message('error', '[OCR-CLOUD] Empty response from API');
                return [
                    'success' => false,
                    'text' => '',
                    'error' => 'No response from OCR service. Please try again.'
                ];
            }

            // CRITICAL: Check if response is HTML instead of JSON (common error)
            $trimmedResponse = trim($response);
            if (strpos($trimmedResponse, '<!') === 0 || 
                strpos($trimmedResponse, '<html') === 0 || 
                strpos($trimmedResponse, '<!DOCTYPE') === 0 ||
                strpos($trimmedResponse, '<HTML') === 0) {
                log_message('error', '[OCR-CLOUD] Received HTML instead of JSON. Response: ' . substr($response, 0, 500));
                
                // Try to extract error message from HTML
                $htmlError = 'OCR service returned an error page.';
                if (preg_match('/<title>([^<]+)<\/title>/i', $response, $matches)) {
                    $htmlError = 'OCR Error: ' . strip_tags($matches[1]);
                }
                if (strpos($response, '403') !== false || strpos($response, 'Forbidden') !== false) {
                    $htmlError = 'OCR API access denied. API key may be invalid or rate limit exceeded.';
                }
                if (strpos($response, '429') !== false || strpos($response, 'Too Many') !== false) {
                    $htmlError = 'OCR API rate limit exceeded. Please try again later.';
                }
                if (strpos($response, '503') !== false || strpos($response, 'Service Unavailable') !== false) {
                    $htmlError = 'OCR service temporarily unavailable. Please try again.';
                }
                
                return [
                    'success' => false,
                    'text' => '',
                    'error' => $htmlError
                ];
            }

            // Handle HTTP error codes
            if ($httpCode !== 200) {
                log_message('error', '[OCR-CLOUD] HTTP error: ' . $httpCode . ' Response: ' . substr($response, 0, 500));
                
                $httpError = 'OCR service error (HTTP ' . $httpCode . ')';
                if ($httpCode == 401 || $httpCode == 403) {
                    $httpError = 'OCR API authentication failed. Please contact administrator.';
                } elseif ($httpCode == 429) {
                    $httpError = 'OCR API rate limit exceeded. Please try again in a few minutes.';
                } elseif ($httpCode >= 500) {
                    $httpError = 'OCR service is temporarily down. Please try again later.';
                }
                
                return [
                    'success' => false,
                    'text' => '',
                    'error' => $httpError
                ];
            }

            // Parse JSON response
            $result = json_decode($response, true);
            $jsonError = json_last_error();

            if ($jsonError !== JSON_ERROR_NONE || !$result) {
                log_message('error', '[OCR-CLOUD] JSON decode error (' . $jsonError . '): ' . json_last_error_msg());
                log_message('error', '[OCR-CLOUD] Raw response: ' . substr($response, 0, 1000));
                
                return [
                    'success' => false,
                    'text' => '',
                    'error' => 'Invalid response from OCR service. Please try again.'
                ];
            }

            log_message('debug', '[OCR-CLOUD] API response parsed successfully');

            // Handle OCR API-specific errors
            if (isset($result['OCRExitCode']) && $result['OCRExitCode'] > 1) {
                $errorMsg = $result['ErrorMessage'] ?? 'Unknown API error';
                if (is_array($errorMsg)) {
                    $errorMsg = implode(', ', $errorMsg);
                }
                log_message('error', '[OCR-CLOUD] OCR Exit Code ' . $result['OCRExitCode'] . ': ' . $errorMsg);
                
                // Provide user-friendly error messages
                $userError = 'Failed to process image. Please try a clearer photo.';
                if (strpos($errorMsg, 'File size') !== false) {
                    $userError = 'Image file is too large. Please upload a smaller image.';
                } elseif (strpos($errorMsg, 'API key') !== false || strpos($errorMsg, 'Unauthorized') !== false) {
                    $userError = 'OCR service authorization failed. Please contact administrator.';
                } elseif (strpos($errorMsg, 'limit') !== false) {
                    $userError = 'OCR usage limit reached. Please try again later.';
                }
                
                return [
                    'success' => false,
                    'text' => '',
                    'error' => $userError
                ];
            }

            // Check for processing errors
            if (isset($result['IsErroredOnProcessing']) && $result['IsErroredOnProcessing']) {
                $errorMsg = 'Unknown OCR error';
                if (isset($result['ErrorMessage'])) {
                    $errorMsg = is_array($result['ErrorMessage']) ? $result['ErrorMessage'][0] : $result['ErrorMessage'];
                }
                log_message('error', '[OCR-CLOUD] OCR processing error: ' . $errorMsg);
                
                return [
                    'success' => false,
                    'text' => '',
                    'error' => 'Could not read document. Please ensure the image is clear and try again.'
                ];
            }

            // Validate response structure
            if (!isset($result['ParsedResults']) || !is_array($result['ParsedResults']) || empty($result['ParsedResults'])) {
                log_message('error', '[OCR-CLOUD] Missing or empty ParsedResults in response');
                return [
                    'success' => false,
                    'text' => '',
                    'error' => 'No text could be extracted from the image.'
                ];
            }

            // Extract text from results
            $rawText = $result['ParsedResults'][0]['ParsedText'] ?? '';

            if (empty(trim($rawText))) {
                log_message('warning', '[OCR-CLOUD] No text found in image');
                return [
                    'success' => false,
                    'text' => '',
                    'error' => 'No text found in image. Please ensure the document is clear and readable.'
                ];
            }

            $cleanedText = $this->cleanExtractedText($rawText);

            log_message('info', '[OCR-CLOUD] ✅ Cloud OCR extraction successful. Text length: ' . strlen($cleanedText));

            return [
                'success' => true,
                'text' => $cleanedText,
                'raw_text' => $rawText,
                'error' => null
            ];

        } catch (\Exception $e) {
            log_message('error', '[OCR-CLOUD] ❌ Exception: ' . $e->getMessage());
            log_message('error', '[OCR-CLOUD] Stack trace: ' . $e->getTraceAsString());
            return [
                'success' => false,
                'text' => '',
                'raw_text' => '',
                'error' => 'An unexpected error occurred. Please try again.'
            ];
        }
    }

    /**
     * Extract text using local Tesseract OCR
     */
    private function extractTextTesseract(string $imagePath): array
    {
        try {
            if (!file_exists($imagePath)) {
                return [
                    'success' => false,
                    'text' => '',
                    'error' => 'File not found: ' . $imagePath
                ];
            }

            $fileSize = filesize($imagePath);
            if ($fileSize > 10 * 1024 * 1024) {
                return [
                    'success' => false,
                    'text' => '',
                    'error' => 'File too large. Maximum size is 10MB.'
                ];
            }

            log_message('info', '[OCR-SERVICE] Starting OCR extraction for: ' . basename($imagePath));

            $ocr = new TesseractOCR($imagePath);
            $ocr->lang('eng');
            $ocr->psm(3);
            
            $text = $ocr->run();
            $cleanedText = $this->cleanExtractedText($text);

            log_message('info', '[OCR-SERVICE] ✅ OCR extraction successful. Text length: ' . strlen($cleanedText));

            return [
                'success' => true,
                'text' => $cleanedText,
                'raw_text' => $text,
                'error' => null
            ];

        } catch (\Exception $e) {
            log_message('error', '[OCR-SERVICE] ❌ OCR extraction failed: ' . $e->getMessage());
            
            $errorMsg = $e->getMessage();
            $isTesseractMissing = (strpos($errorMsg, 'tesseract') !== false || strpos($errorMsg, 'Tesseract') !== false) 
                                && (strpos($errorMsg, 'not found') !== false || strpos($errorMsg, 'command') !== false);
            
            if ($isTesseractMissing) {
                return [
                    'success' => false,
                    'text' => '',
                    'raw_text' => '',
                    'error' => 'Tesseract OCR is not installed or not found in system PATH.',
                    'install_required' => true
                ];
            }
            
            return [
                'success' => false,
                'text' => '',
                'raw_text' => '',
                'error' => 'OCR processing failed: ' . $errorMsg
            ];
        }
    }

    /**
     * Extract multiple fields from Philippine Driver's License
     * Optimized for format: "HUGO, TERESITA INTIA" / "E07-10-001161" / "2034/10/01"
     */
    public function extractFieldsFromID(string $imagePath): array
    {
        $result = $this->extractText($imagePath);

        if (!$result['success']) {
            return [
                'success' => false,
                'name' => '',
                'dob' => null,
                'expiry' => null,
                'license_number' => null,
                'raw_text' => '',
                'error' => $result['error'],
                'confidence' => 0,
                'quality_issues' => ['OCR extraction failed']
            ];
        }

        $text = $result['text'];
        $rawText = $result['raw_text'] ?? $text;

        log_message('info', '[OCR-FIELDS-EXTRACT] Raw OCR text: ' . substr($text, 0, 500));

        $name = $this->findNameInText($text, $rawText);
        $dob = $this->findDateInText($text, ['DATE OF BIRTH', 'DOB', 'BIRTH'], true);  // true = isDOB flag
        $expiry = $this->findDateInText($text, ['EXPIRATION DATE', 'EXPIRY', 'EXPIRATION', 'VALID UNTIL', 'VALIDITY'], false);
        $license = $this->findLicenseNumberInText($text, $rawText);
        $address = $this->findAddressInText($text, $rawText);

        log_message('info', '[OCR-EXTRACTED] Name: ' . ($name ?: 'NOT FOUND') . ', DOB: ' . ($dob ?: 'NOT FOUND') . ', Expiry: ' . ($expiry ?: 'NOT FOUND') . ', License: ' . ($license ?: 'NOT FOUND') . ', Address: ' . ($address ?: 'NOT FOUND'));

        // Calculate extraction quality and confidence
        $qualityCheck = $this->assessExtractionQuality($name, $dob, $expiry, $license, $rawText, $address);

        // Determine if extraction is reliable enough
        if ($qualityCheck['confidence'] < 50) {
            return [
                'success' => false,
                'name' => $name,
                'dob' => $dob,
                'expiry' => $expiry,
                'license_number' => $license,
                'address' => $address,
                'raw_text' => $rawText,
                'confidence' => $qualityCheck['confidence'],
                'quality_issues' => $qualityCheck['issues'],
                'error' => 'Low quality extraction detected. Please re-upload a clearer image.'
            ];
        }

        if ($name) {
            return [
                'success' => true,
                'name' => $name,
                'dob' => $dob,
                'expiry' => $expiry,
                'license_number' => $license,
                'address' => $address,
                'raw_text' => $rawText,
                'confidence' => $qualityCheck['confidence'],
                'quality_issues' => $qualityCheck['issues'],
                'error' => null
            ];
        }

        return [
            'success' => false,
            'name' => '',
            'dob' => $dob,
            'expiry' => $expiry,
            'license_number' => $license,
            'address' => $address,
            'raw_text' => $rawText,
            'confidence' => $qualityCheck['confidence'],
            'quality_issues' => $qualityCheck['issues'],
            'error' => 'Could not reliably extract name from ID. Please enter manually.'
        ];
    }

    /**
     * Find address from Philippine Driver's License
     * Addresses are typically multi-line after the name
     * Enhanced to handle various Philippine DL formats
     */
    private function findAddressInText(string $text, string $rawText): ?string
    {
        $lines = array_filter(array_map('trim', explode("\n", $text)));
        $linesArray = array_values($lines); // Re-index array
        
        log_message('debug', '[OCR-ADDRESS] Starting address extraction from ' . count($linesArray) . ' lines');

        // Priority 1: Look for "ADDRESS" label - inline or next line
        $addressLabels = ['ADDRESS', 'ADDR', 'RES ADDRESS', 'RESIDENCE', 'RES. ADDRESS'];
        foreach ($linesArray as $idx => $line) {
            foreach ($addressLabels as $label) {
                if (stripos($line, $label) !== false) {
                    log_message('debug', '[OCR-ADDRESS] Found label "' . $label . '" in line: ' . $line);
                    
                    // Check if address is inline with label (e.g., "ADDRESS: Zone 6...")
                    $inlinePattern = '/' . preg_quote($label, '/') . '[:\s]+(.+)/i';
                    if (preg_match($inlinePattern, $line, $inlineMatch)) {
                        $inlineAddress = trim($inlineMatch[1]);
                        if (strlen($inlineAddress) >= 10 && $this->isValidAddressLine($inlineAddress)) {
                            log_message('info', '[OCR-ADDRESS] Found inline address: ' . $inlineAddress);
                            return $this->cleanAddress($inlineAddress);
                        }
                    }
                    
                    // Collect next 2-4 lines as address (multi-line format)
                    $addressParts = [];
                    for ($i = $idx + 1; $i <= min($idx + 4, count($linesArray) - 1); $i++) {
                        $nextLine = trim($linesArray[$i]);
                        
                        // Stop if we hit another label or field
                        if (preg_match('/(DATE OF BIRTH|DOB|LICENSE|EXPIRY|SIGNATURE|RESTRICTIONS|NATIONALITY|SEX|BLOOD|AGENCY)/i', $nextLine)) {
                            break;
                        }
                        
                        // Add line if it looks like address content
                        if ($this->isValidAddressLine($nextLine)) {
                            $addressParts[] = $nextLine;
                        }
                    }
                    
                    if (!empty($addressParts)) {
                        $address = implode(', ', $addressParts);
                        log_message('info', '[OCR-ADDRESS] Found via label: ' . substr($address, 0, 100));
                        return $this->cleanAddress($address);
                    }
                }
            }
        }

        // Priority 2: Look for Philippine location patterns (Barangay, Zone, Street patterns)
        $locationPatterns = [
            // Zone pattern: "Zone 6, Barangay Name, City"
            '/\b(Zone\s*\d+[,\s]+[A-Za-z\s]+,?\s*[A-Za-z\s]+)/i',
            // Barangay pattern: "Brgy. Name" or "Barangay Name"
            '/\b((?:Brgy\.?|Barangay)\s+[A-Za-z0-9\s,]+(?:,\s*[A-Za-z\s]+)?)/i',
            // Street pattern: "123 Street Name, City"
            '/\b(\d+\s+[A-Za-z\s]+(?:St\.?|Street|Ave\.?|Avenue|Rd\.?|Road)[,\s]+[A-Za-z\s]+)/i',
            // Block/Lot pattern: "Blk. 1 Lot 2, Subdivision, City"
            '/\b((?:Blk\.?|Block)\s*\d+\s*(?:Lot\s*\d+)?[,\s]+[A-Za-z\s,]+)/i',
            // Purok pattern: "Purok 1, Barangay, Municipality"
            '/\b(Purok\s*\d+[,\s]+[A-Za-z\s,]+)/i',
        ];
        
        foreach ($locationPatterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $potentialAddress = trim($matches[1]);
                if (strlen($potentialAddress) >= 15) {
                    log_message('info', '[OCR-ADDRESS] Found via location pattern: ' . $potentialAddress);
                    return $this->cleanAddress($potentialAddress);
                }
            }
        }

        // Priority 3: Look for typical address patterns (after name, before DOB)
        $possibleAddress = [];
        $foundName = false;
        foreach ($linesArray as $line) {
            // Detect if we found the name (LASTNAME, FIRSTNAME format)
            if (preg_match('/^[A-Z][A-Z\s]+,\s+[A-Z][A-Z\s]+$/i', $line)) {
                $foundName = true;
                log_message('debug', '[OCR-ADDRESS] Found name, looking for address after: ' . $line);
                continue;
            }

            // After name, collect lines that look like address
            if ($foundName) {
                // Stop at date patterns (DOB or expiry)
                if (preg_match('/(\d{4}[\/\-]\d{1,2}[\/\-]\d{1,2})/', $line)) {
                    break;
                }

                // Stop at known non-address fields
                if (preg_match('/(DATE OF BIRTH|DOB|LICENSE|EXPIRY|SIGNATURE|RESTRICTIONS|NATIONALITY|SEX|HEIGHT|WEIGHT|BLOOD TYPE|AGENCY)/i', $line)) {
                    break;
                }

                if ($this->isValidAddressLine($line)) {
                    $possibleAddress[] = $line;
                }

                // Usually address is 2-4 lines
                if (count($possibleAddress) >= 4) {
                    break;
                }
            }
        }

        if (!empty($possibleAddress)) {
            $address = implode(', ', $possibleAddress);
            log_message('info', '[OCR-ADDRESS] Found after name: ' . substr($address, 0, 100));
            return $this->cleanAddress($address);
        }

        // Priority 4: Look for lines containing Philippine provinces/cities
        $phLocations = [
            'CAMARINES SUR', 'CAMARINES NORTE', 'ALBAY', 'SORSOGON', 'CATANDUANES', 'MASBATE',
            'NABUA', 'NAGA', 'IRIGA', 'LEGAZPI', 'PILI', 'SIPOCOT', 'LIBMANAN', 'TIGAON',
            'METRO MANILA', 'QUEZON CITY', 'MANILA', 'MAKATI', 'PASIG', 'TAGUIG',
            'CEBU', 'DAVAO', 'CAGAYAN DE ORO', 'ZAMBOANGA', 'ILOILO', 'BACOLOD'
        ];
        
        foreach ($linesArray as $idx => $line) {
            $upperLine = strtoupper($line);
            foreach ($phLocations as $location) {
                if (strpos($upperLine, $location) !== false) {
                    // Found a location, try to get the full address from surrounding lines
                    $addressParts = [];
                    
                    // Get 1-2 lines before (street/barangay)
                    for ($i = max(0, $idx - 2); $i < $idx; $i++) {
                        if (isset($linesArray[$i]) && $this->isValidAddressLine($linesArray[$i])) {
                            $addressParts[] = trim($linesArray[$i]);
                        }
                    }
                    
                    // Add current line
                    $addressParts[] = trim($line);
                    
                    // Get 1 line after (postal code, country)
                    if (isset($linesArray[$idx + 1]) && $this->isValidAddressLine($linesArray[$idx + 1])) {
                        $addressParts[] = trim($linesArray[$idx + 1]);
                    }
                    
                    if (!empty($addressParts)) {
                        $address = implode(', ', $addressParts);
                        log_message('info', '[OCR-ADDRESS] Found via PH location: ' . substr($address, 0, 100));
                        return $this->cleanAddress($address);
                    }
                }
            }
        }

        log_message('warning', '[OCR-ADDRESS] No address found in text');
        return null;
    }

    /**
     * Check if a line looks like valid address content
     * Enhanced for Philippine address formats
     */
    private function isValidAddressLine(string $line): bool
    {
        // Must have some content
        if (strlen($line) < 3) {
            return false;
        }
        
        // Normalize line for checking
        $upperLine = strtoupper(trim($line));

        // Exclude lines that are clearly not addresses
        $excludePatterns = [
            '/^(REPUBLIC|PHILIPPINES|GOVERNMENT|DEPARTMENT|TRANSPORTATION)$/i',
            '/^(DRIVER|LICENSE|LICENCE|CARD|MOTOR VEHICLE)$/i',
            '/^(VALID|UNTIL|EXPIRY|EXPIRATION)$/i',
            '/^\d{4}[\/\-]\d{1,2}[\/\-]\d{1,2}$/', // Pure date line
            '/^[A-Z]\d{2}[\s\-]?\d{2}[\s\-]?\d{6,7}$/i', // License number
            '/^[A-Z]{1,2}$/', // Single letter (restrictions)
            '/^\d+\s*(CM|KG|LBS|M)$/i', // Height/weight measurements only
            '/^(A|B|AB|O)[\+\-]?$/i', // Blood type
            '/^(MALE|FEMALE|M|F)$/i', // Sex
            '/^(FILIPINO|FILIPINA|PHILIPPINE)$/i', // Nationality
            '/^(SIGNATURE|PHOTO|HOLDER|BEARER)$/i', // Card labels
            '/^LAND TRANSPORTATION OFFICE$/i', // LTO
            '/^LTO$/i', // LTO abbreviation
        ];

        foreach ($excludePatterns as $pattern) {
            if (preg_match($pattern, $line)) {
                return false;
            }
        }
        
        // Exclude lines that start with common non-address labels
        $excludePrefixes = [
            'DATE OF BIRTH', 'DOB', 'SEX', 'NATIONALITY', 'BLOOD', 'HEIGHT', 'WEIGHT',
            'RESTRICTIONS', 'CONDITIONS', 'EXPIRY', 'EXPIRATION', 'LICENSE NO',
            'AGENCY CODE', 'SIGNATURE', 'DOCUMENT NO'
        ];
        
        foreach ($excludePrefixes as $prefix) {
            if (stripos($upperLine, $prefix) === 0) {
                return false;
            }
        }
        
        // Exclude lines that are ONLY "Weight (kg) Height(m)" type labels
        if (preg_match('/^\s*(WEIGHT|HEIGHT)\s*\([^)]*\)\s*(WEIGHT|HEIGHT)?\s*\([^)]*\)?\s*$/i', $line)) {
            return false;
        }
        
        // Exclude lines that are only measurements like "55 1.54" or "55, 1.54"
        if (preg_match('/^\d+[\.,\s]+\d+\.\d+$/', trim($line))) {
            return false;
        }

        // Include lines that have typical Philippine address indicators
        $includeIndicators = [
            'ZONE', 'PUROK', 'BRGY', 'BARANGAY', 'STREET', 'ST.', 'AVE', 'AVENUE',
            'ROAD', 'RD.', 'BLOCK', 'BLK', 'LOT', 'PHASE', 'SUBDIVISION', 'SUBD',
            'VILLAGE', 'VILL', 'COMPOUND', 'SITIO', 'NATIONAL HIGHWAY', 'HIGHWAY',
            'POBLACION', 'CENTRO', 'CENTRAL', 'NORTH', 'SOUTH', 'EAST', 'WEST',
            // Common province/city indicators
            'CAMARINES', 'ALBAY', 'SORSOGON', 'NAGA', 'NABUA', 'IRIGA', 'PILI',
            'MANILA', 'QUEZON', 'MAKATI', 'PASIG', 'TAGUIG', 'CEBU', 'DAVAO'
        ];
        
        foreach ($includeIndicators as $indicator) {
            if (stripos($upperLine, $indicator) !== false) {
                log_message('debug', '[OCR-ADDRESS-VALIDATE] Line matches address indicator "' . $indicator . '": ' . $line);
                return true;
            }
        }
        
        // Accept lines that look like typical address content:
        // - Contains numbers (house numbers, zip codes)
        // - Contains commas (address separators)
        // - Has mixed case text with multiple words
        if (preg_match('/\d/', $line) && preg_match('/[a-zA-Z]/', $line) && strlen($line) >= 10) {
            // Has both numbers and letters, and is reasonably long
            log_message('debug', '[OCR-ADDRESS-VALIDATE] Line has numbers + letters: ' . $line);
            return true;
        }
        
        if (preg_match('/,/', $line) && strlen($line) >= 10) {
            // Has commas (address separator) and is reasonably long
            log_message('debug', '[OCR-ADDRESS-VALIDATE] Line has commas: ' . $line);
            return true;
        }
        
        // Accept lines with 3+ words that could be location names
        $words = preg_split('/\s+/', trim($line));
        if (count($words) >= 3 && strlen($line) >= 15) {
            // Check if words look like proper nouns (capitalized)
            $properNounCount = 0;
            foreach ($words as $word) {
                if (preg_match('/^[A-Z]/', $word)) {
                    $properNounCount++;
                }
            }
            if ($properNounCount >= 2) {
                log_message('debug', '[OCR-ADDRESS-VALIDATE] Line has multiple proper nouns: ' . $line);
                return true;
            }
        }

        return false;
    }

    /**
     * Clean and format extracted address
     */
    private function cleanAddress(string $address): string
    {
        // Remove weight/height labels and measurements that may be mixed with address
        // Pattern: "Weight (kg) Height(m), 1.54, Zone 6..." -> "Zone 6..."
        $address = preg_replace('/(WEIGHT|HEIGHT)\s*\([^)]+\)[,\s]*/i', '', $address);
        $address = preg_replace('/^[\d\.]+,\s*/', '', $address); // Remove leading numbers like "1.54, "
        
        // Remove license-related labels that may be captured with address
        // Pattern: "Zone 6 Goyudan Bato Camarines Sur License No" -> "Zone 6 Goyudan Bato Camarines Sur"
        $address = preg_replace('/(LICENSE|LICENCE|LIC|DL)\s*(NO|NUMBER|NUM)?\.?\s*:?\s*$/i', '', $address);
        $address = preg_replace('/,?\s*(LICENSE|LICENCE|LIC|DL)\s*(NO|NUMBER|NUM)?\.?\s*:?\s*/i', '', $address);
        
        // Remove date of birth labels that may be captured
        $address = preg_replace('/(DATE OF BIRTH|DOB|D\.?O\.?B\.?)\s*:?\s*$/i', '', $address);
        
        // Remove expiry/validity labels
        $address = preg_replace('/(EXPIRY|EXPIRATION|VALID|VALIDITY)\s*(DATE)?\s*:?\s*$/i', '', $address);
        
        // Remove extra spaces
        $address = preg_replace('/\s+/', ' ', trim($address));
        
        // Remove duplicate commas
        $address = preg_replace('/,+/', ',', $address);
        
        // Remove leading/trailing commas
        $address = trim($address, ' ,');
        
        // Capitalize properly
        $address = ucwords(strtolower($address));
        
        return $address;
    }

    /**
     * Assess the quality and confidence of OCR extraction
     * Returns confidence score (0-100) and quality issues
     */
    private function assessExtractionQuality(?string $name, ?string $dob, ?string $expiry, ?string $license, string $rawText, ?string $address = null): array
    {
        $confidence = 0;
        $issues = [];

        // Check 1: Name extraction (30 points)
        if ($name && strlen($name) >= 5) {
            // Full name with at least 2 words
            $wordCount = str_word_count($name);
            if ($wordCount >= 2) {
                $confidence += 30;
            } elseif ($wordCount >= 1) {
                $confidence += 15;
                $issues[] = 'Incomplete name detected';
            }
        } else {
            $issues[] = 'Name not found or too short';
        }

        // Check 2: Date of Birth (20 points)
        if ($dob && $this->isValidDateFormat($dob)) {
            $confidence += 20;
            // Validate DOB is in reasonable range (18-100 years ago)
            $dobTimestamp = strtotime($dob);
            $age = (time() - $dobTimestamp) / (365.25 * 24 * 60 * 60);
            if ($age < 18 || $age > 100) {
                $confidence -= 10;
                $issues[] = 'Date of birth seems unrealistic';
            }
        } else {
            $issues[] = 'Date of birth not found or invalid format';
        }

        // Check 3: Expiration Date (20 points)
        if ($expiry && $this->isValidDateFormat($expiry)) {
            $confidence += 20;
            // Validate expiry is in future (not expired more than 10 years ago, not more than 10 years future)
            $expiryTimestamp = strtotime($expiry);
            $yearsFromNow = ($expiryTimestamp - time()) / (365.25 * 24 * 60 * 60);
            if ($yearsFromNow < -10 || $yearsFromNow > 10) {
                $confidence -= 10;
                $issues[] = 'Expiration date seems unrealistic';
            }
        } else {
            $issues[] = 'Expiration date not found or invalid format';
        }

        // Check 4: License Number (25 points)
        if ($license) {
            // Check if matches Philippine format: E07-10-001161
            if (preg_match('/^[A-Z]\d{2}-\d{2}-\d{6,7}$/', $license)) {
                $confidence += 25;
            } elseif (strlen($license) >= 6) {
                $confidence += 12;
                $issues[] = 'License number format may be incorrect';
            } else {
                $confidence += 5;
                $issues[] = 'License number too short';
            }
        } else {
            $issues[] = 'License number not found';
        }

        // Check 5: Address (10 points - bonus)
        if ($address && strlen($address) >= 10) {
            $confidence += 10;
        } elseif ($address && strlen($address) >= 5) {
            $confidence += 5;
        } else {
            // Address is optional, no penalty for missing
        }

        // Check 5: Text quality indicators (bonus points)
        if (!empty($rawText)) {
            $textLength = strlen($rawText);
            
            // Good text length (100-2000 chars)
            if ($textLength > 100 && $textLength < 2000) {
                $confidence += 5;
            } elseif ($textLength < 50) {
                $confidence -= 10;
                $issues[] = 'Very little text detected - image may be blurry';
            }

            // Check for common ID keywords
            $keywords = ['REPUBLIC', 'PHILIPPINES', 'DRIVER', 'LICENSE', 'DEPARTMENT', 'TRANSPORTATION'];
            $foundKeywords = 0;
            foreach ($keywords as $keyword) {
                if (stripos($rawText, $keyword) !== false) {
                    $foundKeywords++;
                }
            }
            if ($foundKeywords >= 3) {
                $confidence += 5;
            } elseif ($foundKeywords === 0) {
                $confidence -= 10;
                $issues[] = 'Document may not be a Philippine driver\'s license';
            }
        }

        // Ensure confidence is between 0-100
        $confidence = max(0, min(100, $confidence));

        log_message('info', '[OCR-QUALITY] Confidence: ' . $confidence . '%, Issues: ' . implode(', ', $issues));

        return [
            'confidence' => $confidence,
            'issues' => $issues
        ];
    }

    /**
     * Validate date format YYYY-MM-DD
     */
    private function isValidDateFormat(?string $date): bool
    {
        if (!$date) {
            return false;
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }

        $parts = explode('-', $date);
        return checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0]);
    }

    /**
     * Find date in text - Enhanced for Philippine license YYYY/MM/DD format
     * ONLY searches near specific labels to avoid false positives
     */
    private function findDateInText(string $text, array $labels = [], bool $isDOB = false): ?string
    {
        $lines = array_filter(array_map('trim', explode("\n", $text)));

        // ONLY search lines containing specific labels
        // This prevents extracting wrong dates like document dates
        foreach ($lines as $idx => $line) {
            foreach ($labels as $label) {
                if (stripos($line, $label) !== false) {
                    log_message('info', '[OCR-DATE] Found label "' . $label . '" in line: ' . substr($line, 0, 100));
                    
                    // Check current line (date might be inline with label)
                    // Remove label text first to avoid interference
                    $lineAfterLabel = preg_replace('/' . preg_quote($label, '/') . '/i', '', $line);
                    if ($date = $this->extractDateFromString($lineAfterLabel)) {
                        log_message('info', '[OCR-DATE] Found date in label line "' . $label . '": ' . $date);
                        return $date;
                    }
                    
                    // Also try full line in case label is separate
                    if ($date = $this->extractDateFromString($line)) {
                        log_message('info', '[OCR-DATE] Found date in full label line "' . $label . '": ' . $date);
                        return $date;
                    }
                    
                    // Check next line (common in PH license)
                    if (isset($lines[$idx + 1])) {
                        if ($date = $this->extractDateFromString($lines[$idx + 1])) {
                            log_message('info', '[OCR-DATE] Found date after label "' . $label . '": ' . $date);
                            return $date;
                        }
                    }
                    
                    // Check next 2 lines (in case of spacing)
                    if (isset($lines[$idx + 2])) {
                        if ($date = $this->extractDateFromString($lines[$idx + 2])) {
                            log_message('info', '[OCR-DATE] Found date 2 lines after label "' . $label . '": ' . $date);
                            return $date;
                        }
                    }
                }
            }
        }

        // Smart fallback ONLY for Date of Birth - look for reasonable birth years
        if ($isDOB) {
            log_message('info', '[OCR-DATE] Label-based DOB search failed, trying smart birth year detection');
            $currentYear = date('Y');
            
            foreach ($lines as $line) {
                if ($date = $this->extractDateFromString($line)) {
                    // Parse the year from the date
                    $parts = explode('-', $date);
                    $year = (int)$parts[0];
                    
                    // Only accept dates that could be valid birthdates (18-105 years old)
                    // Year range: 1920 to (currentYear - 18)
                    $minYear = 1920;
                    $maxYear = $currentYear - 18;
                    
                    if ($year >= $minYear && $year <= $maxYear) {
                        log_message('info', '[OCR-DATE] Found valid birth year via smart detection: ' . $date);
                        return $date;
                    }
                }
            }
        }

        // No generic date scanning for other fields - MUST have a label match
        log_message('warning', '[OCR-DATE] No date found for labels: ' . implode(', ', $labels));
        return null;
    }

    /**
     * Extract date from string - Enhanced for Philippine format: 2034/10/01 or 1977/10/01
     */
    private function extractDateFromString(string $str): ?string
    {
        // Priority 1: Philippine license format YYYY/MM/DD or YYYY-MM-DD
        if (preg_match('/(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})/', $str, $m)) {
            $year = $m[1];
            $month = str_pad($m[2], 2, '0', STR_PAD_LEFT);
            $day = str_pad($m[3], 2, '0', STR_PAD_LEFT);
            
            if ((int)$month >= 1 && (int)$month <= 12 && (int)$day >= 1 && (int)$day <= 31) {
                // Use checkdate to ensure it's a valid calendar date
                if (checkdate((int)$month, (int)$day, (int)$year)) {
                    log_message('info', '[OCR-DATE] Parsed YYYY/MM/DD: ' . $year . '-' . $month . '-' . $day . ' from input: ' . $str);
                    return $year . '-' . $month . '-' . $day;
                } else {
                    log_message('warning', '[OCR-DATE] Invalid date (failed checkdate): ' . $year . '-' . $month . '-' . $day);
                }
            }
        }

        // Priority 2: Common formats DD/MM/YYYY or DD-MM-YYYY
        if (preg_match('/(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{2,4})/', $str, $m)) {
            $year = (strlen($m[3]) === 2) ? '20' . $m[3] : $m[3];
            $day = str_pad($m[1], 2, '0', STR_PAD_LEFT);
            $month = str_pad($m[2], 2, '0', STR_PAD_LEFT);

            if ((int)$month >= 1 && (int)$month <= 12 && (int)$day >= 1 && (int)$day <= 31) {
                if (checkdate((int)$month, (int)$day, (int)$year)) {
                    return $year . '-' . $month . '-' . $day;
                }
            }

            // Try reversing if validation failed
            $tempDay = $month;
            $month = $day;
            $day = $tempDay;
            if ((int)$month >= 1 && (int)$month <= 12 && (int)$day >= 1 && (int)$day <= 31) {
                if (checkdate((int)$month, (int)$day, (int)$year)) {
                    return $year . '-' . $month . '-' . $day;
                }
            }
        }

        return null;
    }

    /**
     * Find license number - Enhanced for Philippine format: E07-10-001161
     */
    private function findLicenseNumberInText(string $text, string $rawText = ''): ?string
    {
        $lines = array_filter(array_map('trim', explode("\n", $text)));

        // Priority 1: Philippine license pattern E07-10-001161 or E07 10 001161
        foreach ($lines as $line) {
            if (preg_match('/([A-Z]\d{2})[\s\-]*(\d{2})[\s\-]*(\d{6,7})/i', $line, $m)) {
                $license = strtoupper($m[1] . '-' . $m[2] . '-' . $m[3]);
                log_message('info', '[OCR-LICENSE] Found PH format: ' . $license);
                return $license;
            }
        }

        // Priority 2: Look for "License No" label
        $labels = ['LICENSE NO', 'LIC NO', 'LICENSE NUMBER', 'LICENCE NO', 'DL NO'];
        foreach ($lines as $idx => $line) {
            foreach ($labels as $label) {
                if (stripos($line, $label) !== false) {
                    // Check same line
                    if (preg_match('/([A-Z]\d{2})[\s\-]*(\d{2})[\s\-]*(\d{6,7})/i', $line, $m)) {
                        return strtoupper($m[1] . '-' . $m[2] . '-' . $m[3]);
                    }
                    
                    // Check next line
                    if (isset($lines[$idx + 1])) {
                        $nextLine = $lines[$idx + 1];
                        if (preg_match('/([A-Z]\d{2})[\s\-]*(\d{2})[\s\-]*(\d{6,7})/i', $nextLine, $m)) {
                            log_message('info', '[OCR-LICENSE] Found after label: ' . $m[1] . '-' . $m[2] . '-' . $m[3]);
                            return strtoupper($m[1] . '-' . $m[2] . '-' . $m[3]);
                        }
                    }
                }
            }
        }

        // Priority 3: Generic alphanumeric pattern
        foreach ($lines as $line) {
            if (preg_match('/\b([A-Z0-9]{6,20})\b/i', $line, $m)) {
                $token = $m[1];
                if (!preg_match('/\d{4}/', $token) || strlen($token) > 6) {
                    return strtoupper($token);
                }
            }
        }

        return null;
    }

    /**
     * Find name - Enhanced for Philippine format: "HUGO, TERESITA INTIA"
     */
    private function findNameInText(string $text, string $rawText): ?string
    {
        $lines = array_filter(array_map('trim', explode("\n", $text)));

        // Priority 1: Philippine format "LASTNAME, FIRSTNAME MIDDLENAME"
        foreach ($lines as $line) {
            if (preg_match('/^([A-Z][A-Z\s]+),\s+([A-Z][A-Z\s]+)$/i', $line, $matches)) {
                $lastName = trim($matches[1]);
                $firstName = trim($matches[2]);
                
                if ($this->isValidName($lastName) && $this->isValidName($firstName)) {
                    $name = $this->formatName($firstName . ' ' . $lastName);
                    log_message('info', '[OCR-NAME] Found PH format: ' . $name);
                    return $name;
                }
            }
        }

        // Priority 2: Look for label "Last Name: First Name, Middle Name"
        foreach ($lines as $idx => $line) {
            if (preg_match('/Last Name.*First Name/i', $line) && isset($lines[$idx + 1])) {
                $nextLine = $lines[$idx + 1];
                if (preg_match('/([A-Z][A-Z\s]+),\s+([A-Z][A-Z\s]+)/i', $nextLine, $m)) {
                    $name = $this->formatName($m[2] . ' ' . $m[1]);
                    log_message('info', '[OCR-NAME] Found via label: ' . $name);
                    return $name;
                }
            }
        }

        // Priority 3: Lines with 2-4 capitalized words
        foreach ($lines as $line) {
            $words = preg_split('/\s+/', $line);
            if (count($words) >= 2 && count($words) <= 4) {
                $allValid = true;
                foreach ($words as $word) {
                    if (!preg_match('/^[A-Z][a-z]{1,}$/', $word)) {
                        $allValid = false;
                        break;
                    }
                }
                if ($allValid) {
                    $name = implode(' ', $words);
                    if ($this->isValidName($name)) {
                        return $this->formatName($name);
                    }
                }
            }
        }

        // Priority 4: All uppercase lines
        foreach ($lines as $line) {
            if (preg_match('/^[A-Z\s]{5,50}$/', $line)) {
                if ($this->isValidName($line)) {
                    return $this->formatName($line);
                }
            }
        }

        return null;
    }

    private function isValidName(string $name): bool
    {
        $name = preg_replace('/\s+/', ' ', trim($name));
        
        if (strlen($name) < 2 || strlen($name) > 50) {
            return false;
        }

        if (!preg_match('/^[A-Za-z\s\-\.]+$/', $name)) {
            return false;
        }

        if (!preg_match('/[A-Za-z]/', $name)) {
            return false;
        }

        $excludedWords = [
            'REPUBLIC', 'PHILIPPINES', 'GOVERNMENT', 'ISSUED', 'DRIVER', 'LICENSE',
            'STUDENT', 'IDENTIFICATION', 'CARD', 'VALID', 'UNTIL', 'DATE', 'BIRTH',
            'ADDRESS', 'SIGNATURE', 'PHOTO', 'NUMBER', 'NATIONALITY', 'SEX',
            'HEIGHT', 'WEIGHT', 'BLOOD', 'TYPE', 'RESTRICTIONS', 'EXPIRY', 'DEPARTMENT',
            'TRANSPORTATION', 'LAND', 'OFFICE'
        ];

        $upperName = strtoupper($name);
        foreach ($excludedWords as $excluded) {
            if (strpos($upperName, $excluded) !== false) {
                return false;
            }
        }

        return true;
    }

    private function formatName(string $name): string
    {
        $name = preg_replace('/\s+/', ' ', trim($name));
        $name = ucwords(strtolower($name));
        
        $name = preg_replace_callback('/\b(de|del|dela|delos|delas|von|van|san|santa)\b/i', function($matches) {
            return strtolower($matches[1]);
        }, $name);
        
        return $name;
    }

    private function cleanExtractedText(string $text): string
    {
        $text = str_replace("\0", '', $text);
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        
        $lines = explode("\n", $text);
        $cleanedLines = array_map(function($line) {
            return preg_replace('/\s+/', ' ', trim($line));
        }, $lines);
        
        $cleanedLines = array_filter($cleanedLines, function($line) {
            return !empty($line);
        });
        
        return implode("\n", $cleanedLines);
    }

    private function getFileExtension(string $filePath): string
    {
        $extension = pathinfo($filePath, PATHINFO_EXTENSION);
        return strtolower($extension);
    }

    public function checkTesseractInstallation(): array
    {
        try {
            $ocr = new TesseractOCR();
            $version = $ocr->version();
            
            return [
                'installed' => true,
                'version' => $version,
                'error' => null
            ];
        } catch (\Exception $e) {
            return [
                'installed' => false,
                'version' => null,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Extract plate number from OR document
     */
    public function extractPlateFromOR(string $imagePath): array
    {
        log_message('info', '[OCR-OR] Processing OR document: ' . basename($imagePath));

        try {
            $result = $this->extractTextCloudOCR($imagePath);
            
            // Handle both array and string responses
            if (is_array($result)) {
                if (!$result['success']) {
                    return [
                        'success' => false,
                        'plate_number' => null,
                        'confidence' => 0,
                        'raw_text' => '',
                        'error' => $result['error'] ?? 'Failed to extract text from OR'
                    ];
                }
                $text = $result['text'] ?? '';
            } else {
                $text = $result;
            }
            
            if (empty($text)) {
                return [
                    'success' => false,
                    'plate_number' => null,
                    'confidence' => 0,
                    'raw_text' => '',
                    'error' => 'No text extracted from OR document'
                ];
            }

            $plateNumber = $this->findPlateNumberInText($text);
            $confidence = $this->assessPlateExtractionQuality($plateNumber, $text);

            log_message('info', '[OCR-OR] Plate: ' . ($plateNumber ?: 'NOT FOUND') . ', Confidence: ' . $confidence . '%');

            return [
                'success' => !empty($plateNumber),
                'plate_number' => $plateNumber,
                'confidence' => $confidence,
                'raw_text' => $text,
                'error' => empty($plateNumber) ? 'Could not find plate number in document' : null
            ];
        } catch (\Exception $e) {
            log_message('error', '[OCR-OR] Error: ' . $e->getMessage());
            return [
                'success' => false,
                'plate_number' => null,
                'confidence' => 0,
                'raw_text' => '',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Extract plate number from CR document
     */
    public function extractPlateFromCR(string $imagePath): array
    {
        log_message('info', '[OCR-CR] Processing CR document: ' . basename($imagePath));

        try {
            $result = $this->extractTextCloudOCR($imagePath);
            
            // Handle both array and string responses
            if (is_array($result)) {
                if (!$result['success']) {
                    return [
                        'success' => false,
                        'plate_number' => null,
                        'confidence' => 0,
                        'raw_text' => '',
                        'error' => $result['error'] ?? 'Failed to extract text from CR'
                    ];
                }
                $text = $result['text'] ?? '';
            } else {
                $text = $result;
            }
            
            if (empty($text)) {
                return [
                    'success' => false,
                    'plate_number' => null,
                    'confidence' => 0,
                    'raw_text' => '',
                    'error' => 'No text extracted from CR document'
                ];
            }

            $plateNumber = $this->findPlateNumberInText($text);
            $confidence = $this->assessPlateExtractionQuality($plateNumber, $text);

            log_message('info', '[OCR-CR] Plate: ' . ($plateNumber ?: 'NOT FOUND') . ', Confidence: ' . $confidence . '%');

            return [
                'success' => !empty($plateNumber),
                'plate_number' => $plateNumber,
                'confidence' => $confidence,
                'raw_text' => $text,
                'error' => empty($plateNumber) ? 'Could not find plate number in document' : null
            ];
        } catch (\Exception $e) {
            log_message('error', '[OCR-CR] Error: ' . $e->getMessage());
            return [
                'success' => false,
                'plate_number' => null,
                'confidence' => 0,
                'raw_text' => '',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Extract plate number from direct photo
     */
    public function extractPlateFromPhoto(string $imagePath): array
    {
        log_message('info', '[OCR-PLATE-PHOTO] Processing plate photo: ' . basename($imagePath));

        try {
            $result = $this->extractTextCloudOCR($imagePath);
            
            // Handle both array and string responses
            if (is_array($result)) {
                if (!$result['success']) {
                    return [
                        'success' => false,
                        'plate_number' => null,
                        'confidence' => 0,
                        'raw_text' => '',
                        'error' => $result['error'] ?? 'Failed to extract text from plate photo'
                    ];
                }
                $text = $result['text'] ?? '';
            } else {
                $text = $result;
            }
            
            if (empty($text)) {
                return [
                    'success' => false,
                    'plate_number' => null,
                    'confidence' => 0,
                    'raw_text' => '',
                    'error' => 'No text extracted from plate photo'
                ];
            }

            $plateNumber = $this->findPlateNumberInText($text);
            $confidence = $this->assessPlateExtractionQuality($plateNumber, $text);

            log_message('info', '[OCR-PLATE-PHOTO] Plate: ' . ($plateNumber ?: 'NOT FOUND') . ', Confidence: ' . $confidence . '%');

            return [
                'success' => !empty($plateNumber),
                'plate_number' => $plateNumber,
                'confidence' => $confidence,
                'raw_text' => $text,
                'error' => empty($plateNumber) ? 'Could not find plate number in photo' : null
            ];
        } catch (\Exception $e) {
            log_message('error', '[OCR-PLATE-PHOTO] Error: ' . $e->getMessage());
            return [
                'success' => false,
                'plate_number' => null,
                'confidence' => 0,
                'raw_text' => '',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Find plate number in text using Philippine plate formats
     * Formats: ABC1234, ABC123, 12ABC34, XYZ-123, etc.
     */
    private function findPlateNumberInText(string $text): ?string
    {
        $lines = explode("\n", $text);
        $platePatterns = [
            // Standard format: ABC1234 or ABC123
            '/\b([A-Z]{3}[\s\-]?\d{3,4})\b/i',
            // Old format: 12ABC34
            '/\b(\d{2}[A-Z]{3}\d{2})\b/i',
            // With dash: ABC-123 or XYZ-1234
            '/\b([A-Z]{2,3}[\s\-]\d{3,4})\b/i',
            // Conduction sticker format
            '/\b([A-Z]{2}\d{4}[A-Z]{2})\b/i',
        ];

        // Look for "PLATE" or "PLATE NO" keywords
        foreach ($lines as $i => $line) {
            if (preg_match('/plate\s*no\.?\s*[:=]?/i', $line)) {
                // Check current line and next few lines
                for ($j = $i; $j <= min($i + 3, count($lines) - 1); $j++) {
                    $checkLine = $lines[$j];
                    foreach ($platePatterns as $pattern) {
                        if (preg_match($pattern, $checkLine, $matches)) {
                            $plate = strtoupper(str_replace([' ', '-'], '', $matches[1]));
                            if ($this->isValidPlateNumber($plate)) {
                                log_message('info', '[OCR-PLATE] Found near PLATE keyword: ' . $plate);
                                return $plate;
                            }
                        }
                    }
                }
            }
        }

        // If not found near keywords, search entire text
        foreach ($platePatterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $plate = strtoupper(str_replace([' ', '-'], '', $matches[1]));
                if ($this->isValidPlateNumber($plate)) {
                    log_message('info', '[OCR-PLATE] Found in text: ' . $plate);
                    return $plate;
                }
            }
        }

        log_message('warning', '[OCR-PLATE] No plate number found');
        return null;
    }

    /**
     * Validate Philippine plate number format
     */
    private function isValidPlateNumber(?string $plate): bool
    {
        if (empty($plate)) {
            return false;
        }
        
        return $this->validatePlatFormat($plate);
    }
    
    /**
     * Helper method for plate validation
     */
    private function validatePlatFormat(string $plate): bool
    {
        // Remove spaces and dashes
        $plate = strtoupper(str_replace([' ', '-'], '', $plate));

        // Check length (typical range 6-8 characters)
        if (strlen($plate) < 6 || strlen($plate) > 8) {
            return false;
        }

        // Check common Philippine formats
        $validFormats = [
            '/^[A-Z]{3}\d{3,4}$/',     // ABC1234 or ABC123
            '/^\d{2}[A-Z]{3}\d{2}$/',   // 12ABC34
            '/^[A-Z]{2}\d{4}[A-Z]{2}$/', // Conduction: AB1234CD
        ];

        foreach ($validFormats as $format) {
            if (preg_match($format, $plate)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Assess quality of plate extraction
     */
    private function assessPlateExtractionQuality(?string $plateNumber, string $rawText): int
    {
        $score = 0;

        // Found plate number (50 points)
        if (!empty($plateNumber)) {
            $score += 50;

            // Valid format (25 points)
            if ($this->isValidPlateNumber($plateNumber)) {
                $score += 25;
            }
        }

        // Text quality indicators (25 points)
        $textLength = strlen($rawText);
        if ($textLength > 100) {
            $score += 15; // Good amount of text extracted
        } elseif ($textLength > 50) {
            $score += 10;
        } elseif ($textLength > 20) {
            $score += 5;
        }

        // Contains relevant keywords (10 points)
        if (preg_match('/(plate|registration|certificate|official|receipt)/i', $rawText)) {
            $score += 10;
        }

        return min(100, $score);
    }

    /**
     * Compress image to fit within size limit while maintaining quality
     * @param string $imagePath Original image path
     * @param int $maxSize Maximum file size in bytes (default 1MB)
     * @return string|false Path to compressed image or false on failure
     */
    private function compressImage(string $imagePath, int $maxSize = 1048576)
    {
        try {
            // Get image info
            $imageInfo = getimagesize($imagePath);
            if (!$imageInfo) {
                log_message('error', '[OCR-COMPRESS] Could not get image info');
                return false;
            }

            $mimeType = $imageInfo['mime'];
            $width = $imageInfo[0];
            $height = $imageInfo[1];

            // Load image based on type
            switch ($mimeType) {
                case 'image/jpeg':
                    $image = imagecreatefromjpeg($imagePath);
                    break;
                case 'image/png':
                    $image = imagecreatefrompng($imagePath);
                    break;
                case 'image/gif':
                    $image = imagecreatefromgif($imagePath);
                    break;
                case 'image/webp':
                    $image = imagecreatefromwebp($imagePath);
                    break;
                default:
                    log_message('error', '[OCR-COMPRESS] Unsupported image type: ' . $mimeType);
                    return false;
            }

            if (!$image) {
                log_message('error', '[OCR-COMPRESS] Failed to load image');
                return false;
            }

            // Create compressed version filename
            $pathInfo = pathinfo($imagePath);
            $compressedPath = $pathInfo['dirname'] . '/compressed_' . $pathInfo['basename'];
            $compressedPath = str_replace(['png', 'gif', 'webp'], 'jpg', $compressedPath);

            // Start with 85% quality
            $quality = 85;
            $attempts = 0;
            $maxAttempts = 10;

            do {
                // For very large images, also reduce dimensions
                if ($width > 1920 || $height > 1920) {
                    $scale = min(1920 / $width, 1920 / $height, 1);
                    $newWidth = (int)($width * $scale);
                    $newHeight = (int)($height * $scale);
                    
                    $resized = imagecreatetruecolor($newWidth, $newHeight);
                    imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                    imagedestroy($image);
                    $image = $resized;
                    $width = $newWidth;
                    $height = $newHeight;
                }

                // Save with current quality
                imagejpeg($image, $compressedPath, $quality);
                $compressedSize = filesize($compressedPath);

                log_message('debug', '[OCR-COMPRESS] Attempt ' . ($attempts + 1) . ': Quality=' . $quality . ', Size=' . round($compressedSize / 1024) . 'KB');

                // If size is acceptable, we're done
                if ($compressedSize <= $maxSize) {
                    imagedestroy($image);
                    log_message('info', '[OCR-COMPRESS] ✅ Successfully compressed to ' . round($compressedSize / 1024) . 'KB');
                    return $compressedPath;
                }

                // Reduce quality for next attempt
                $quality -= 10;
                $attempts++;

            } while ($quality >= 40 && $attempts < $maxAttempts);

            // Cleanup
            imagedestroy($image);
            
            // If still too large, try more aggressive dimension reduction
            if ($compressedSize > $maxSize) {
                log_message('warning', '[OCR-COMPRESS] Could not compress to target size with quality reduction. Trying dimension reduction...');
                return $this->aggressiveCompress($imagePath, $maxSize);
            }

            return $compressedPath;

        } catch (\Exception $e) {
            log_message('error', '[OCR-COMPRESS] Compression failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Aggressive compression by reducing dimensions significantly
     */
    private function aggressiveCompress(string $imagePath, int $maxSize): string|false
    {
        try {
            $imageInfo = getimagesize($imagePath);
            if (!$imageInfo) {
                return false;
            }

            $mimeType = $imageInfo['mime'];
            $width = $imageInfo[0];
            $height = $imageInfo[1];

            // Load image
            switch ($mimeType) {
                case 'image/jpeg':
                    $image = imagecreatefromjpeg($imagePath);
                    break;
                case 'image/png':
                    $image = imagecreatefrompng($imagePath);
                    break;
                case 'image/gif':
                    $image = imagecreatefromgif($imagePath);
                    break;
                case 'image/webp':
                    $image = imagecreatefromwebp($imagePath);
                    break;
                default:
                    return false;
            }

            if (!$image) {
                return false;
            }

            $pathInfo = pathinfo($imagePath);
            $compressedPath = $pathInfo['dirname'] . '/compressed_' . $pathInfo['basename'];
            $compressedPath = str_replace(['png', 'gif', 'webp'], 'jpg', $compressedPath);
            
          

            // Reduce to max 1280px on longest side
            $scale = min(1280 / max($width, $height), 1);
            $newWidth = (int)($width * $scale);
            $newHeight = (int)($height * $scale);

            $resized = imagecreatetruecolor($newWidth, $newHeight);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($image);

            // Save with 70% quality
            imagejpeg($resized, $compressedPath, 70);
            imagedestroy($resized);

            $finalSize = filesize($compressedPath);
            log_message('info', '[OCR-COMPRESS] Aggressive compression: ' . round($finalSize / 1024) . 'KB');

            if ($finalSize <= $maxSize) {
                return $compressedPath;
            }

            return false;

        } catch (\Exception $e) {
            log_message('error', '[OCR-COMPRESS-AGGRESSIVE] Failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Determine if CSPC Student ID validation should be applied based on email domain
     * @param string|null $userEmail The user's email address
     * @return bool True if validation should be applied, false otherwise
     */
    private function shouldApplyCSPCValidation(?string $userEmail): bool
    {
        if (empty($userEmail)) {
            // If no email provided, apply validation for safety
            log_message('debug', '[OCR-EMAIL-CHECK] No email provided, defaulting to validation required');
            return true;
        }
        
        $email = strtolower(trim($userEmail));
        
        // Only apply validation to @my.cspc.edu.ph emails (verified students)
        if (str_ends_with($email, '@my.cspc.edu.ph')) {
            log_message('debug', '[OCR-EMAIL-CHECK] Student email detected: ' . $email . ' - Validation REQUIRED');
            return true;
        }
        
        // Skip validation for @cspc.edu.ph (employees) and other emails
        if (str_ends_with($email, '@cspc.edu.ph')) {
            log_message('debug', '[OCR-EMAIL-CHECK] Employee email detected: ' . $email . ' - Validation SKIPPED');
            return false;
        }
        
        // Skip validation for other domains (visitors, external users)
        log_message('debug', '[OCR-EMAIL-CHECK] External email detected: ' . $email . ' - Validation SKIPPED');
        return false;
    }

    /**
     * Extract information from Philippine Driver's License
     * @param string $imagePath Path to the driver's license image
     * @return array Result array with success status and extracted data
     */
    public function extractDriversLicenseInfo(string $imagePath): array
    {
        log_message('info', '[OCR-DL] Processing driver\'s license: ' . basename($imagePath));

        try {
            // Extract text using OCR
            $result = $this->extractTextCloudOCR($imagePath);
            
            if (!$result['success']) {
                return [
                    'success' => false,
                    'name' => null,
                    'dob' => null,
                    'expiry' => null,
                    'license_number' => null,
                    'address' => null,
                    'confidence' => 0,
                    'raw_text' => '',
                    'message' => $result['error'] ?? 'Failed to extract text from driver\'s license'
                ];
            }
            
            $text = $result['text'] ?? '';
            $rawText = $result['raw_text'] ?? $text;
            
            if (empty($text)) {
                return [
                    'success' => false,
                    'name' => null,
                    'dob' => null,
                    'expiry' => null,
                    'license_number' => null,
                    'address' => null,
                    'confidence' => 0,
                    'raw_text' => '',
                    'message' => 'No text extracted from driver\'s license'
                ];
            }

            log_message('info', '[OCR-DL] Extracted text length: ' . strlen($text) . ' chars');

            // Extract individual fields
            $name = $this->findNameInText($text, $rawText);
            $dob = $this->findDateInText($text, ['DATE OF BIRTH', 'DOB', 'BIRTH DATE'], true);
            $expiry = $this->findDateInText($text, ['EXPIRATION DATE', 'VALID UNTIL', 'EXPIRES', 'EXPIRY'], false);
            $licenseNumber = $this->findLicenseNumberInText($text, $rawText);
            $address = $this->findAddressInText($text, $rawText);

            // Calculate confidence score
            $fieldsFound = 0;
            $totalFields = 5;
            if ($name) $fieldsFound++;
            if ($dob) $fieldsFound++;
            if ($expiry) $fieldsFound++;
            if ($licenseNumber) $fieldsFound++;
            if ($address) $fieldsFound++;
            
            $confidence = ($fieldsFound / $totalFields) * 100;

            $success = $fieldsFound >= 3; // At least 3 fields must be found

            log_message('info', '[OCR-DL] Extraction complete: ' . $fieldsFound . '/' . $totalFields . ' fields found');
            log_message('info', '[OCR-DL] Name: ' . ($name ?: 'NOT FOUND'));
            log_message('info', '[OCR-DL] DOB: ' . ($dob ?: 'NOT FOUND'));
            log_message('info', '[OCR-DL] Expiry: ' . ($expiry ?: 'NOT FOUND'));
            log_message('info', '[OCR-DL] License#: ' . ($licenseNumber ?: 'NOT FOUND'));
            log_message('info', '[OCR-DL] Address: ' . ($address ? substr($address, 0, 50) . '...' : 'NOT FOUND'));

            return [
                'success' => $success,
                'name' => $name,
                'dob' => $dob,
                'expiry' => $expiry,
                'license_number' => $licenseNumber,
                'address' => $address,
                'confidence' => round($confidence),
                'raw_text' => $text,
                'message' => $success ? 'Successfully extracted driver\'s license information' : 'Could not extract enough information from driver\'s license'
            ];
        } catch (\Exception $e) {
            log_message('error', '[OCR-DL] Exception: ' . $e->getMessage());
            log_message('error', '[OCR-DL] Stack trace: ' . $e->getTraceAsString());
            return [
                'success' => false,
                'name' => null,
                'dob' => null,
                'expiry' => null,
                'license_number' => null,
                'address' => null,
                'confidence' => 0,
                'raw_text' => '',
                'message' => 'Error processing driver\'s license: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Extract comprehensive fields from Certificate of Registration (CR)
     * Fields: Plate Number, Year Model, Make/Manufacturer, Series, Body Type
     * Optimized for Philippine LTO CR documents
     * 
     * @param string $imagePath Path to the CR document image
     * @return array Result array with success status and extracted vehicle data
     */
    public function extractFieldsFromCR(string $imagePath): array
    {
        log_message('info', '[OCR-CR] Processing Certificate of Registration: ' . basename($imagePath));

        try {
            // Extract text using OCR
            $result = $this->extractTextCloudOCR($imagePath);
            
            if (!$result['success']) {
                return [
                    'success' => false,
                    'plate_number' => null,
                    'year_model' => null,
                    'make' => null,
                    'series' => null,
                    'body_type' => null,
                    'engine_number' => null,
                    'chassis_number' => null,
                    'mv_file_no' => null,
                    'confidence' => 0,
                    'raw_text' => '',
                    'message' => $result['error'] ?? 'Failed to extract text from CR document'
                ];
            }
            
            $text = $result['text'] ?? '';
            $rawText = $result['raw_text'] ?? $text;
            
            if (empty($text)) {
                return [
                    'success' => false,
                    'plate_number' => null,
                    'year_model' => null,
                    'make' => null,
                    'series' => null,
                    'body_type' => null,
                    'engine_number' => null,
                    'chassis_number' => null,
                    'mv_file_no' => null,
                    'confidence' => 0,
                    'raw_text' => '',
                    'message' => 'No text extracted from CR document'
                ];
            }

            log_message('info', '[OCR-CR] Extracted text length: ' . strlen($text) . ' chars');
            log_message('debug', '[OCR-CR] Raw text: ' . substr($text, 0, 500));

            // Validate that this is a legitimate LTO Certificate of Registration
            $legitimacyCheck = $this->validateLTOCertificateOfRegistration($text);
            if (!$legitimacyCheck['is_valid']) {
                log_message('warning', '[OCR-CR] Failed CR legitimacy check: ' . $legitimacyCheck['reason']);
                return [
                    'success' => false,
                    'plate_number' => null,
                    'year_model' => null,
                    'make' => null,
                    'series' => null,
                    'body_type' => null,
                    'engine_number' => null,
                    'chassis_number' => null,
                    'mv_file_no' => null,
                    'confidence' => 0,
                    'raw_text' => '',
                    'message' => 'Invalid Document: ' . $legitimacyCheck['reason']
                ];
            }
            log_message('info', '[OCR-CR] ✅ CR legitimacy check passed');

            // Extract individual fields using optimized patterns
            $plateNumber = $this->findCRPlateNumber($text, $rawText);
            $yearModel = $this->findCRYearModel($text, $rawText);
            $make = $this->findCRMake($text, $rawText);

            // Calculate confidence score
            $fieldsFound = 0;
            $totalFields = 3; // Primary fields: plate, year, make
            if ($plateNumber) $fieldsFound++;
            if ($yearModel) $fieldsFound++;
            if ($make) $fieldsFound++;
            
            $confidence = ($fieldsFound / $totalFields) * 100;

            // Consider success if at least 2 key fields found (plate + one other)
            $success = $fieldsFound >= 2 && $plateNumber;

            log_message('info', '[OCR-CR] Extraction complete: ' . $fieldsFound . '/' . $totalFields . ' fields found');
            log_message('info', '[OCR-CR] Plate#: ' . ($plateNumber ?: 'NOT FOUND'));
            log_message('info', '[OCR-CR] Year: ' . ($yearModel ?: 'NOT FOUND'));
            log_message('info', '[OCR-CR] Make: ' . ($make ?: 'NOT FOUND'));

            return [
                'success' => $success,
                'plate_number' => $plateNumber,
                'year_model' => $yearModel,
                'make' => $make,
                'series' => null,
                'body_type' => null,
                'engine_number' => null,
                'chassis_number' => null,
                'mv_file_no' => null,
                'confidence' => round($confidence),
                'raw_text' => $text,
                'message' => $success ? 'Successfully extracted CR information' : 'Could not extract enough information from CR document'
            ];
        } catch (\Exception $e) {
            log_message('error', '[OCR-CR] Exception: ' . $e->getMessage());
            log_message('error', '[OCR-CR] Stack trace: ' . $e->getTraceAsString());
            return [
                'success' => false,
                'plate_number' => null,
                'year_model' => null,
                'make' => null,
                'series' => null,
                'body_type' => null,
                'engine_number' => null,
                'chassis_number' => null,
                'mv_file_no' => null,
                'confidence' => 0,
                'raw_text' => '',
                'message' => 'Error processing CR document: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Validate that the extracted text is from a legitimate Philippine LTO Certificate of Registration
     * Checks for required keywords: "Land Transportation Office", "Department of Transportation", "Certificate of Registration"
     */
    private function validateLTOCertificateOfRegistration(string $text): array
    {
        log_message('debug', '[OCR-CR-VALIDATION] Validating LTO Certificate of Registration legitimacy');
        
        // Convert to uppercase for case-insensitive matching
        $upperText = strtoupper($text);
        
        // Required keywords for LTO CR verification
        $requiredKeywords = [
            'LAND TRANSPORTATION OFFICE' => false,
            'DEPARTMENT OF TRANSPORTATION' => false,
            'CERTIFICATE OF REGISTRATION' => false,
        ];
        
        // Alternative/partial keywords that can also indicate legitimacy
        $alternativeKeywords = [
            'LTO' => false,                    // Short form of Land Transportation Office
            'DOTR' => false,                   // Department of Transportation abbreviation
            'DOT' => false,                    // Older abbreviation
            'TRANSPORTATION OFFICE' => false,  // Partial match
            'REPUBLIC OF THE PHILIPPINES' => false,
            'MOTOR VEHICLE' => false,
            'MV FILE' => false,
            'PLATE NO' => false,               // CR-specific field
            'CHASSIS NO' => false,             // CR-specific field
            'ENGINE NO' => false,              // CR-specific field
            'YEAR MODEL' => false,             // CR-specific field
            'BODY TYPE' => false,              // CR-specific field
        ];
        
        // Check for required keywords
        $foundRequired = 0;
        foreach ($requiredKeywords as $keyword => $found) {
            if (strpos($upperText, $keyword) !== false) {
                $requiredKeywords[$keyword] = true;
                $foundRequired++;
                log_message('debug', '[OCR-CR-VALIDATION] Found required keyword: ' . $keyword);
            }
        }
        
        // Check for alternative keywords
        $foundAlternative = 0;
        foreach ($alternativeKeywords as $keyword => $found) {
            if (strpos($upperText, $keyword) !== false) {
                $alternativeKeywords[$keyword] = true;
                $foundAlternative++;
                log_message('debug', '[OCR-CR-VALIDATION] Found alternative keyword: ' . $keyword);
            }
        }
        
        // Validation logic:
        // Pass if: 
        // - At least 2 of 3 required keywords found, OR
        // - At least 1 required + 3 alternative keywords, OR
        // - At least 5 alternative keywords (covers cases where header is cut off but document is clearly a CR)
        $isValid = false;
        $reason = '';
        
        if ($foundRequired >= 2) {
            $isValid = true;
            log_message('info', '[OCR-CR-VALIDATION] ✅ Passed with ' . $foundRequired . '/3 required keywords');
        } elseif ($foundRequired >= 1 && $foundAlternative >= 3) {
            $isValid = true;
            log_message('info', '[OCR-CR-VALIDATION] ✅ Passed with ' . $foundRequired . ' required + ' . $foundAlternative . ' alternative keywords');
        } elseif ($foundAlternative >= 5) {
            $isValid = true;
            log_message('info', '[OCR-CR-VALIDATION] ✅ Passed with ' . $foundAlternative . ' alternative keywords (CR fields detected)');
        } else {
            $reason = 'This does not appear to be a valid LTO Certificate of Registration. Please upload a clear image of your vehicle\'s Certificate of Registration (CR) from the Land Transportation Office.';
            
            log_message('warning', '[OCR-CR-VALIDATION] ❌ Failed validation: ' . $reason);
            log_message('debug', '[OCR-CR-VALIDATION] Found only ' . $foundRequired . '/3 required, ' . $foundAlternative . ' alternative keywords');
        }
        
        // Additional security check - look for suspicious patterns that indicate fake documents
        if ($isValid) {
            $suspiciousPatterns = [
                '/\bFAKE\b/i',
                '/\bTEST\b/i',
                '/\bSAMPLE\b/i',
                '/\bTEMPLATE\b/i',
                '/\bDUMMY\b/i',
                '/\bSPECIMEN\b/i',
                '/\bNOT VALID\b/i',
            ];
            
            foreach ($suspiciousPatterns as $pattern) {
                if (preg_match($pattern, $text)) {
                    $isValid = false;
                    $reason = 'This appears to be a test, sample, or fake Certificate of Registration.';
                    log_message('warning', '[OCR-CR-VALIDATION] ❌ Detected suspicious pattern: ' . $pattern);
                    break;
                }
            }
        }
        
        return [
            'is_valid' => $isValid,
            'reason' => $reason,
            'found_required' => $foundRequired,
            'found_alternative' => $foundAlternative,
            'required_keywords' => $requiredKeywords,
            'alternative_keywords' => $alternativeKeywords
        ];
    }

    /**
     * Find plate number from CR document
     * Based on Philippine LTO CR format:
     * - Field label: "PLATE NO." (in header row)
     * - Value appears on the line with vehicle specs (e.g., TG6288)
     * Philippine plate formats: ABC1234, ABC 1234, TG6288 (motorcycle), etc.
     */
    private function findCRPlateNumber(string $text, string $rawText): ?string
    {
        $normalizedText = strtoupper($text);
        $lines = array_filter(array_map('trim', explode("\n", $normalizedText)));
        
        log_message('debug', '[OCR-CR-PLATE] Searching for plate number in ' . count($lines) . ' lines');
        
        // Pattern 1: Look for "PLATE NO" or "PLATE NO." label - Philippine LTO CR format
        // The plate number appears after the label, either on same line or next line
        foreach ($lines as $idx => $line) {
            // Match "PLATE NO" or "PLATE NO." label
            if (preg_match('/PLATE\s*NO\.?/i', $line)) {
                log_message('debug', '[OCR-CR-PLATE] Found PLATE NO label in line: ' . $line);
                
                // Check same line for plate number after label
                // Pattern: PLATE NO. followed by alphanumeric plate
                if (preg_match('/PLATE\s*NO\.?\s*[:\s]*([A-Z]{2,3}[\s\-]?\d{3,5})/i', $line, $matches)) {
                    $plate = preg_replace('/[\s\-]/', '', $matches[1]);
                    log_message('info', '[OCR-CR-PLATE] Found inline with label: ' . $plate);
                    return $plate;
                }
                
                // Check next line for plate number
                if (isset($lines[$idx + 1])) {
                    $nextLine = trim($lines[$idx + 1]);
                    // Philippine plate: 2-3 letters + 3-5 digits (e.g., TG6288, ABC1234)
                    if (preg_match('/^([A-Z]{2,3}[\s\-]?\d{3,5})$/i', $nextLine, $matches)) {
                        $plate = preg_replace('/[\s\-]/', '', $matches[1]);
                        log_message('info', '[OCR-CR-PLATE] Found on next line: ' . $plate);
                        return $plate;
                    }
                    // Also try to extract from within the next line
                    if (preg_match('/([A-Z]{2,3}[\s\-]?\d{3,5})/i', $nextLine, $matches)) {
                        $plate = preg_replace('/[\s\-]/', '', $matches[1]);
                        if ($this->isValidPhilippinePlate($plate)) {
                            log_message('info', '[OCR-CR-PLATE] Extracted from next line: ' . $plate);
                            return $plate;
                        }
                    }
                }
            }
        }
        
        // Pattern 2: Look for standalone plate patterns in the entire text
        // Philippine standard formats
        $platePatterns = [
            // Motorcycle plate: 2 letters + 4-5 digits (e.g., TG6288)
            '/\b([A-Z]{2}\d{4,5})\b/',
            // Standard format: 3 letters + 3-4 digits (e.g., ABC1234)
            '/\b([A-Z]{3}\d{3,4})\b/',
            // With space/dash: ABC 1234, TG-6288
            '/\b([A-Z]{2,3}[\s\-]\d{3,5})\b/',
            // Older format: digits + letters (e.g., 1234-AB)
            '/\b(\d{3,4}[\s\-]?[A-Z]{2,3})\b/',
        ];
        
        foreach ($platePatterns as $pattern) {
            if (preg_match($pattern, $normalizedText, $matches)) {
                $plate = preg_replace('/[\s\-]/', '', $matches[1]);
                // Validate it's a proper plate (not a year or other code)
                if ($this->isValidPhilippinePlate($plate)) {
                    log_message('info', '[OCR-CR-PLATE] Found via standalone pattern: ' . $plate);
                    return $plate;
                }
            }
        }
        
        log_message('warning', '[OCR-CR-PLATE] No plate number found');
        return null;
    }
    
    /**
     * Validate Philippine plate number format
     * Formats: TG6288 (motorcycle), ABC1234 (car), etc.
     */
    private function isValidPhilippinePlate(string $plate): bool
    {
        $plate = strtoupper(preg_replace('/[\s\-]/', '', $plate));
        
        // Must be 5-8 characters
        if (strlen($plate) < 5 || strlen($plate) > 8) {
            return false;
        }
        
        // Must have both letters and numbers
        if (!preg_match('/[A-Z]/', $plate) || !preg_match('/\d/', $plate)) {
            return false;
        }
        
        // Should NOT be a year pattern (1990-2030)
        if (preg_match('/^(19|20)\d{2}$/', $plate)) {
            return false;
        }
        
        // Valid Philippine formats:
        // - 2 letters + 4-5 digits (motorcycle): TG6288
        // - 3 letters + 3-4 digits (car): ABC1234
        // - Older format: digits + letters
        $validFormats = [
            '/^[A-Z]{2}\d{4,5}$/',   // TG6288, AB12345
            '/^[A-Z]{3}\d{3,4}$/',   // ABC1234, ABC123
            '/^\d{3,4}[A-Z]{2,3}$/', // 1234AB
        ];
        
        foreach ($validFormats as $format) {
            if (preg_match($format, $plate)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Find year model from CR document
     * Based on Philippine LTO CR format:
     * - Field label: "YEAR MODEL" (in header row on right side)
     * - Value appears below or inline (e.g., 2003)
     * Looking for 4-digit year between 1970-current year + 1
     */
    private function findCRYearModel(string $text, string $rawText): ?string
    {
        $normalizedText = strtoupper($text);
        $lines = array_filter(array_map('trim', explode("\n", $normalizedText)));
        
        log_message('debug', '[OCR-CR-YEAR] Searching for year model in ' . count($lines) . ' lines');
        
        $currentYear = (int)date('Y');
        
        // Pattern 1: Look for "YEAR MODEL" label - exact match for LTO CR format
        foreach ($lines as $idx => $line) {
            if (preg_match('/YEAR\s*MODEL/i', $line)) {
                log_message('debug', '[OCR-CR-YEAR] Found YEAR MODEL label in line: ' . $line);
                
                // Check same line for year after label
                if (preg_match('/YEAR\s*MODEL\s*[:\s]*(\d{4})/i', $line, $matches)) {
                    $year = $matches[1];
                    if ((int)$year >= 1970 && (int)$year <= $currentYear + 1) {
                        log_message('info', '[OCR-CR-YEAR] Found inline with label: ' . $year);
                        return $year;
                    }
                }
                
                // Check next line for year
                if (isset($lines[$idx + 1])) {
                    $nextLine = trim($lines[$idx + 1]);
                    if (preg_match('/(\d{4})/', $nextLine, $matches)) {
                        $year = $matches[1];
                        if ((int)$year >= 1970 && (int)$year <= $currentYear + 1) {
                            log_message('info', '[OCR-CR-YEAR] Found on next line: ' . $year);
                            return $year;
                        }
                    }
                }
            }
        }
        
        // Pattern 2: Look for other year-related labels
        $labelPatterns = [
            '/(?:YR|YEAR)\.?\s*(?:MODEL|MDL)?\.?\s*[:\-]?\s*(\d{4})/i',
            '/MODEL\s*(?:YEAR|YR)?\.?\s*[:\-]?\s*(\d{4})/i',
            '/MV\s*YEAR\s*[:\-]?\s*(\d{4})/i',
        ];
        
        foreach ($labelPatterns as $pattern) {
            if (preg_match($pattern, $normalizedText, $matches)) {
                $year = $matches[1];
                if ((int)$year >= 1970 && (int)$year <= $currentYear + 1) {
                    log_message('info', '[OCR-CR-YEAR] Found via label pattern: ' . $year);
                    return $year;
                }
            }
        }
        
        // Pattern 3: Look for standalone 4-digit years with context validation
        // Only accept years that appear near vehicle-related terms
        if (preg_match_all('/((?:19|20)\d{2})/', $normalizedText, $matches)) {
            foreach ($matches[1] as $potentialYear) {
                $year = (int)$potentialYear;
                // Accept years from 1970 to current year + 1
                if ($year >= 1970 && $year <= $currentYear + 1) {
                    // Check context - should be near MODEL, MAKE, or vehicle terms
                    $pos = strpos($normalizedText, $potentialYear);
                    $context = substr($normalizedText, max(0, $pos - 50), 100);
                    if (preg_match('/(?:MODEL|YEAR|YR|MAKE|VEHICLE|MV|MOTOR|BODY)/i', $context)) {
                        log_message('info', '[OCR-CR-YEAR] Found with context: ' . $potentialYear);
                        return $potentialYear;
                    }
                }
            }
            
            // Fallback: Return most recent valid vehicle year found
            // Filter out years that look like dates (registration dates, OR dates)
            $validYears = array_filter($matches[1], function($y) use ($currentYear) {
                $yr = (int)$y;
                // Accept 1970 to current+1, exclude current year if it appears multiple times (likely date)
                return $yr >= 1970 && $yr <= $currentYear + 1;
            });
            
            if (!empty($validYears)) {
                // Sort and get most recent reasonable year for a vehicle
                rsort($validYears);
                foreach ($validYears as $yr) {
                    // Skip if year is too new (might be a date)
                    if ((int)$yr <= $currentYear) {
                        log_message('info', '[OCR-CR-YEAR] Using fallback valid year: ' . $yr);
                        return $yr;
                    }
                }
            }
        }
        
        log_message('warning', '[OCR-CR-YEAR] No year model found');
        return null;
    }

    /**
     * Find vehicle make/manufacturer from CR document
     * Based on Philippine LTO CR format:
     * - Field label: "MAKE" (in left column of vehicle specs)
     * - Value appears below the label (e.g., Kymco, Toyota, Honda)
     * Common Philippine vehicle makes included
     */
    private function findCRMake(string $text, string $rawText): ?string
    {
        $normalizedText = strtoupper($text);
        $lines = array_filter(array_map('trim', explode("\n", $normalizedText)));
        
        log_message('debug', '[OCR-CR-MAKE] Searching for vehicle make in ' . count($lines) . ' lines');
        
        // Comprehensive list of vehicle manufacturers common in Philippines
        $vehicleMakes = [
            // Japanese brands (most common in PH)
            'TOYOTA', 'HONDA', 'MITSUBISHI', 'NISSAN', 'SUZUKI', 'ISUZU', 'MAZDA',
            'SUBARU', 'YAMAHA', 'KAWASAKI', 'HINO', 'DAIHATSU', 'LEXUS', 'INFINITI',
            // Korean brands
            'HYUNDAI', 'KIA', 'GENESIS', 'DAEWOO', 'SSANGYONG',
            // American brands
            'FORD', 'CHEVROLET', 'CHEVY', 'CHRYSLER', 'DODGE', 'JEEP', 'GMC', 'CADILLAC',
            'LINCOLN', 'BUICK', 'HUMMER', 'TESLA',
            // European brands
            'BMW', 'MERCEDES', 'MERCEDES-BENZ', 'BENZ', 'VOLKSWAGEN', 'VW', 'AUDI',
            'PORSCHE', 'VOLVO', 'PEUGEOT', 'RENAULT', 'FIAT', 'ALFA ROMEO', 'FERRARI',
            'LAMBORGHINI', 'MASERATI', 'JAGUAR', 'LAND ROVER', 'RANGE ROVER', 'MINI',
            'ROLLS ROYCE', 'BENTLEY', 'ASTON MARTIN', 'OPEL', 'SKODA', 'SEAT',
            // Chinese brands (growing presence)
            'GEELY', 'CHERY', 'BYD', 'FOTON', 'CHANGAN', 'JAC', 'GREAT WALL', 'HAVAL',
            'MG', 'MAXUS', 'BAIC', 'GAC', 'JETOUR', 'DONGFENG',
            // Indian brands
            'TATA', 'MAHINDRA', 'BAJAJ', 'TVS', 'HERO',
            // Motorcycle brands (important for PH market)
            'KYMCO', 'SYM', 'RUSI', 'MOTORSTAR', 'BENELLI', 'DUCATI', 'HARLEY',
            'HARLEY-DAVIDSON', 'VESPA', 'PIAGGIO', 'APRILIA', 'KTM', 'BMW MOTORRAD',
            'TRIUMPH', 'ROYAL ENFIELD', 'ZONGSHEN', 'LIFAN', 'CFMOTO',
            // Others
            'PROTON', 'PERODUA'
        ];
        
        // Pattern 1: Look for "MAKE" label - exact match for LTO CR format
        foreach ($lines as $idx => $line) {
            // Match "MAKE" as a standalone label or at start of line
            if (preg_match('/^MAKE$/i', $line) || preg_match('/^MAKE\s*[:\-]?$/i', $line)) {
                log_message('debug', '[OCR-CR-MAKE] Found MAKE label in line: ' . $line);
                
                // Check next line for make value
                if (isset($lines[$idx + 1])) {
                    $nextLine = trim($lines[$idx + 1]);
                    // Check if it matches a known make
                    foreach ($vehicleMakes as $make) {
                        if (stripos($nextLine, $make) === 0 || strtoupper($nextLine) === $make) {
                            log_message('info', '[OCR-CR-MAKE] Found on next line: ' . $make);
                            return $make;
                        }
                    }
                    // If not a known make but looks like a brand name (single word, uppercase)
                    if (preg_match('/^([A-Z][A-Z0-9]+)$/i', $nextLine, $matches)) {
                        $potentialMake = strtoupper($matches[1]);
                        if (strlen($potentialMake) >= 2 && strlen($potentialMake) <= 20) {
                            log_message('info', '[OCR-CR-MAKE] Found unknown make on next line: ' . $potentialMake);
                            return $potentialMake;
                        }
                    }
                }
            }
            
            // Also check for "MAKE" with value on same line
            if (preg_match('/^MAKE\s*[:\-]?\s*([A-Z][A-Z0-9\s\-]+)/i', $line, $matches)) {
                $potentialMake = trim($matches[1]);
                foreach ($vehicleMakes as $make) {
                    if (stripos($potentialMake, $make) === 0 || $potentialMake === $make) {
                        log_message('info', '[OCR-CR-MAKE] Found inline with label: ' . $make);
                        return $make;
                    }
                }
            }
        }
        
        // Pattern 2: Look for MAKE/MANUFACTURER labels with various formats
        $labelPatterns = [
            '/MAKE\s*[:\-]?\s*([A-Z][A-Z0-9\s\-]+)/i',
            '/MANUFACTURER\s*[:\-]?\s*([A-Z][A-Z0-9\s\-]+)/i',
            '/MFR\.?\s*[:\-]?\s*([A-Z][A-Z0-9\s\-]+)/i',
            '/BRAND\s*[:\-]?\s*([A-Z][A-Z0-9\s\-]+)/i',
        ];
        
        foreach ($labelPatterns as $pattern) {
            if (preg_match($pattern, $normalizedText, $matches)) {
                $potentialMake = trim($matches[1]);
                // Take first word if multiple words
                $words = preg_split('/\s+/', $potentialMake);
                $firstWord = $words[0];
                
                // Check if it matches a known make
                foreach ($vehicleMakes as $make) {
                    if (stripos($firstWord, $make) === 0 || $firstWord === $make) {
                        log_message('info', '[OCR-CR-MAKE] Found via label pattern: ' . $make);
                        return $make;
                    }
                }
            }
        }
        
        // Pattern 3: Search for known makes anywhere in text
        foreach ($vehicleMakes as $make) {
            // Create pattern that matches the make as a whole word
            $escapedMake = preg_quote($make, '/');
            if (preg_match('/\b' . $escapedMake . '\b/i', $normalizedText)) {
                log_message('info', '[OCR-CR-MAKE] Found in text: ' . $make);
                return $make;
            }
        }
        
        log_message('warning', '[OCR-CR-MAKE] No make found');
        return null;
    }

    /**
     * Find vehicle series/model from CR document
     * Based on Philippine LTO CR format:
     * - Field label: "SERIES" (in vehicle specs section)
     * - Value appears below the label (e.g., LX150, VIOS, CIVIC)
     * Common Philippine vehicle models included
     */
    private function findCRSeries(string $text, string $rawText): ?string
    {
        $normalizedText = strtoupper($text);
        $lines = array_filter(array_map('trim', explode("\n", $normalizedText)));
        
        log_message('debug', '[OCR-CR-SERIES] Searching for vehicle series in ' . count($lines) . ' lines');
        
        // Common vehicle models in Philippines
        $commonModels = [
            // Toyota
            'VIOS', 'COROLLA', 'CAMRY', 'FORTUNER', 'INNOVA', 'HILUX', 'HIACE', 'AVANZA',
            'WIGO', 'RUSH', 'RAV4', 'LAND CRUISER', 'PRADO', 'ALPHARD', 'GRANDIA', 'FJ CRUISER',
            // Honda
            'CIVIC', 'CITY', 'ACCORD', 'CR-V', 'CRV', 'HR-V', 'HRV', 'BR-V', 'BRV', 'BRIO',
            'JAZZ', 'FIT', 'MOBILIO', 'ODYSSEY', 'PILOT',
            // Mitsubishi
            'MONTERO', 'PAJERO', 'STRADA', 'XPANDER', 'MIRAGE', 'LANCER', 'ASX', 'OUTLANDER',
            'L300', 'L200', 'ADVENTURE', 'CANTER',
            // Nissan
            'NAVARA', 'TERRA', 'PATROL', 'X-TRAIL', 'XTRAIL', 'ALMERA', 'JUKE', 'URVAN',
            'NV350', 'SYLPHY', 'KICKS', 'LEAF',
            // Hyundai
            'ACCENT', 'ELANTRA', 'TUCSON', 'SANTA FE', 'STAREX', 'REINA', 'CRETA',
            'KONA', 'PALISADE', 'STARIA',
            // Kia
            'PICANTO', 'RIO', 'FORTE', 'SELTOS', 'SPORTAGE', 'SORENTO', 'CARNIVAL', 'STONIC',
            // Ford
            'RANGER', 'EVEREST', 'TERRITORY', 'ECOSPORT', 'EXPEDITION', 'EXPLORER', 'MUSTANG',
            // Suzuki
            'SWIFT', 'DZIRE', 'ERTIGA', 'VITARA', 'JIMNY', 'CELERIO', 'S-PRESSO', 'XL7', 'APV',
            // Mazda
            'MAZDA2', 'MAZDA3', 'MAZDA6', 'CX-3', 'CX-30', 'CX-5', 'CX-8', 'CX-9', 'BT-50',
            // Isuzu
            'D-MAX', 'DMAX', 'MU-X', 'MUX', 'CROSSWIND', 'TRAVIZ', 'ELF', 'GIGA',
            // Motorcycles - common model codes
            'CLICK', 'BEAT', 'PCX', 'ADV', 'NMAX', 'AEROX', 'MIO', 'SNIPER', 'XRM', 'TMX',
            'RAIDER', 'SKYDRIVE', 'BARAKO', 'ROUSER', 'PULSAR', 'DOMINAR', 'CT125', 'CRF',
            // Kymco specific models
            'LX150', 'LX125', 'LIKE', 'SUPER8', 'AGILITY', 'DOWNTOWN', 'XCITING', 'AK550',
            // Other motorcycle model codes (alphanumeric)
            'RS150', 'RS125', 'WAVE', 'CBR', 'CB', 'XR', 'CG125', 'TMX155', 'TMX125',
        ];
        
        // Pattern 1: Look for "SERIES" label - exact match for LTO CR format
        foreach ($lines as $idx => $line) {
            // Match "SERIES" as a standalone label
            if (preg_match('/^SERIES$/i', $line) || preg_match('/^SERIES\s*[:\-]?$/i', $line)) {
                log_message('debug', '[OCR-CR-SERIES] Found SERIES label in line: ' . $line);
                
                // Check next line for series value
                if (isset($lines[$idx + 1])) {
                    $nextLine = trim($lines[$idx + 1]);
                    // Check if it matches a known model
                    foreach ($commonModels as $model) {
                        if (stripos($nextLine, $model) === 0 || strtoupper($nextLine) === $model) {
                            log_message('info', '[OCR-CR-SERIES] Found on next line: ' . $model);
                            return $model;
                        }
                    }
                    // If not a known model but looks like a series code (alphanumeric, e.g., LX150)
                    if (preg_match('/^([A-Z0-9][A-Z0-9\-]+)$/i', $nextLine, $matches)) {
                        $potentialSeries = strtoupper($matches[1]);
                        if (strlen($potentialSeries) >= 2 && strlen($potentialSeries) <= 20) {
                            log_message('info', '[OCR-CR-SERIES] Found series code on next line: ' . $potentialSeries);
                            return $potentialSeries;
                        }
                    }
                }
            }
            
            // Also check for "SERIES" with value on same line
            if (preg_match('/^SERIES\s*[:\-]?\s*([A-Z0-9][A-Z0-9\s\-\.]+)/i', $line, $matches)) {
                $potentialSeries = trim($matches[1]);
                // Clean up and take first word/code
                $words = preg_split('/\s+/', $potentialSeries);
                $firstWord = $words[0];
                
                foreach ($commonModels as $model) {
                    if (stripos($firstWord, $model) === 0 || $firstWord === $model) {
                        log_message('info', '[OCR-CR-SERIES] Found inline with label: ' . $model);
                        return $model;
                    }
                }
                // Return the first word if it looks like a series code
                if (preg_match('/^[A-Z0-9][A-Z0-9\-]+$/i', $firstWord) && strlen($firstWord) >= 2 && strlen($firstWord) <= 20) {
                    log_message('info', '[OCR-CR-SERIES] Found series code inline: ' . $firstWord);
                    return strtoupper($firstWord);
                }
            }
        }
        
        // Pattern 2: Look for MODEL/MDL labels
        foreach ($lines as $idx => $line) {
            if (preg_match('/^MODEL$/i', $line) || preg_match('/^MDL\.?$/i', $line)) {
                log_message('debug', '[OCR-CR-SERIES] Found MODEL label in line: ' . $line);
                
                if (isset($lines[$idx + 1])) {
                    $nextLine = trim($lines[$idx + 1]);
                    if (preg_match('/^([A-Z0-9][A-Z0-9\-]+)$/i', $nextLine, $matches)) {
                        $potentialSeries = strtoupper($matches[1]);
                        if (strlen($potentialSeries) >= 2 && strlen($potentialSeries) <= 20) {
                            log_message('info', '[OCR-CR-SERIES] Found via MODEL label: ' . $potentialSeries);
                            return $potentialSeries;
                        }
                    }
                }
            }
        }
        
        // Pattern 3: Look for SERIES/MODEL labels with various inline formats
        $labelPatterns = [
            '/SERIES\s*[:\-]?\s*([A-Z0-9][A-Z0-9\s\-\.]+)/i',
            '/MODEL\s*[:\-]?\s*([A-Z0-9][A-Z0-9\s\-\.]+)/i',
            '/MDL\.?\s*[:\-]?\s*([A-Z0-9][A-Z0-9\s\-\.]+)/i',
        ];
        
        foreach ($labelPatterns as $pattern) {
            if (preg_match($pattern, $normalizedText, $matches)) {
                $potentialSeries = trim($matches[1]);
                $potentialSeries = preg_replace('/\s+/', ' ', $potentialSeries);
                $words = explode(' ', $potentialSeries);
                if (count($words) > 0) {
                    $firstWord = $words[0];
                    foreach ($commonModels as $model) {
                        if ($firstWord === $model || stripos($firstWord, $model) === 0) {
                            log_message('info', '[OCR-CR-SERIES] Found via label pattern: ' . $model);
                            return $model;
                        }
                    }
                    // Return first word if it looks like a valid series code
                    if (strlen($firstWord) >= 2 && strlen($firstWord) <= 20) {
                        log_message('info', '[OCR-CR-SERIES] Found via label pattern (generic): ' . $firstWord);
                        return strtoupper($firstWord);
                    }
                }
            }
        }
        
        // Pattern 4: Search for known models anywhere in text
        foreach ($commonModels as $model) {
            $escapedModel = preg_quote($model, '/');
            if (preg_match('/\b' . $escapedModel . '\b/i', $normalizedText)) {
                log_message('info', '[OCR-CR-SERIES] Found in text: ' . $model);
                return $model;
            }
        }
        
        log_message('warning', '[OCR-CR-SERIES] No series found');
        return null;
    }

    /**
     * Find body type from CR document
     * Based on Philippine LTO CR format:
     * - Field label: "BODY TYPE" (in vehicle specs section)
     * - Value appears below the label (e.g., MOTORCYCLE, SEDAN, SUV)
     * Common Philippine vehicle body types included
     */
    private function findCRBodyType(string $text, string $rawText): ?string
    {
        $normalizedText = strtoupper($text);
        $lines = array_filter(array_map('trim', explode("\n", $normalizedText)));
        
        log_message('debug', '[OCR-CR-BODY] Searching for body type in ' . count($lines) . ' lines');
        
        // Common body types in Philippines
        $bodyTypes = [
            // Two-wheelers
            'MOTORCYCLE', 'MOTORBIKE', 'SCOOTER', 'UNDERBONE', 'MOPED',
            'TRICYCLE', 'E-BIKE', 'ELECTRIC BIKE', 'CYCLE WITHOUT SIDECAR', 'CYCLE WITH SIDECAR',
            // Cars
            'SEDAN', 'HATCHBACK', 'SUV', 'CROSSOVER', 'MPV', 'COUPE', 'CONVERTIBLE',
            'SPORTS CAR', 'SPORTS', 'ROADSTER',
            // Vans & Utility
            'VAN', 'MINIVAN', 'WAGON', 'STATION WAGON', 'AUV', 'UTILITY VEHICLE', 'UV',
            // Pickup & Trucks
            'PICKUP', 'PICK-UP', 'PICK UP', 'TRUCK', 'LIGHT TRUCK',
            // Jeep types
            'JEEP', 'JEEPNEY', 'PUJ', 'PUBLIC UTILITY JEEP',
            // Commercial
            'BUS', 'MINI BUS', 'MINIBUS', 'MICROBUS',
            'CLOSED VAN', 'OPEN VAN', 'PANEL VAN', 'WING VAN',
            'DUMP TRUCK', 'TRAILER', 'TANKER', 'CARGO',
        ];
        
        // Pattern 1: Look for "BODY TYPE" label - exact match for LTO CR format
        foreach ($lines as $idx => $line) {
            // Match "BODY TYPE" as standalone or at start
            if (preg_match('/^BODY\s*TYPE$/i', $line) || preg_match('/^BODY\s*TYPE\s*[:\-]?$/i', $line)) {
                log_message('debug', '[OCR-CR-BODY] Found BODY TYPE label in line: ' . $line);
                
                // Check next line for body type value
                if (isset($lines[$idx + 1])) {
                    $nextLine = trim($lines[$idx + 1]);
                    // Check if it matches a known body type
                    foreach ($bodyTypes as $bodyType) {
                        if (stripos($nextLine, $bodyType) !== false || strtoupper($nextLine) === $bodyType) {
                            log_message('info', '[OCR-CR-BODY] Found on next line: ' . $bodyType);
                            return $bodyType;
                        }
                    }
                    // If not a known type but looks like a body type (single/double word)
                    if (preg_match('/^([A-Z][A-Z\s]+)$/i', $nextLine, $matches)) {
                        $potentialBody = strtoupper(trim($matches[1]));
                        if (strlen($potentialBody) >= 3 && strlen($potentialBody) <= 30) {
                            log_message('info', '[OCR-CR-BODY] Found body type on next line: ' . $potentialBody);
                            return $potentialBody;
                        }
                    }
                }
            }
            
            // Also check for "BODY TYPE" with value on same line
            if (preg_match('/BODY\s*TYPE\s*[:\-]?\s*([A-Z][A-Z\s\-]+)/i', $line, $matches)) {
                $potentialBody = trim($matches[1]);
                foreach ($bodyTypes as $bodyType) {
                    if (stripos($potentialBody, $bodyType) !== false) {
                        log_message('info', '[OCR-CR-BODY] Found inline with label: ' . $bodyType);
                        return $bodyType;
                    }
                }
            }
        }
        
        // Pattern 2: Look for "BODY" label alone (some CR formats)
        foreach ($lines as $idx => $line) {
            if (preg_match('/^BODY$/i', $line)) {
                log_message('debug', '[OCR-CR-BODY] Found BODY label in line: ' . $line);
                
                if (isset($lines[$idx + 1])) {
                    $nextLine = trim($lines[$idx + 1]);
                    foreach ($bodyTypes as $bodyType) {
                        if (stripos($nextLine, $bodyType) !== false) {
                            log_message('info', '[OCR-CR-BODY] Found via BODY label: ' . $bodyType);
                            return $bodyType;
                        }
                    }
                }
            }
        }
        
        // Pattern 3: Look for BODY/TYPE/CLASSIFICATION labels with various formats
        $labelPatterns = [
            '/BODY\s*(?:TYPE)?\s*[:\-]?\s*([A-Z][A-Z\s\-]+)/i',
            '/TYPE\s*(?:OF)?\s*(?:BODY)?\s*[:\-]?\s*([A-Z][A-Z\s\-]+)/i',
            '/CLASSIFICATION\s*[:\-]?\s*([A-Z][A-Z\s\-]+)/i',
            '/DENOMINATION\s*[:\-]?\s*([A-Z][A-Z\s\-]+)/i',
        ];
        
        foreach ($labelPatterns as $pattern) {
            if (preg_match($pattern, $normalizedText, $matches)) {
                $potentialBody = trim($matches[1]);
                foreach ($bodyTypes as $bodyType) {
                    if (stripos($potentialBody, $bodyType) !== false) {
                        log_message('info', '[OCR-CR-BODY] Found via label pattern: ' . $bodyType);
                        return $bodyType;
                    }
                }
            }
        }
        
        // Pattern 4: Search for known body types anywhere in text
        foreach ($bodyTypes as $bodyType) {
            $escapedType = preg_quote($bodyType, '/');
            if (preg_match('/\b' . $escapedType . '\b/i', $normalizedText)) {
                log_message('info', '[OCR-CR-BODY] Found in text: ' . $bodyType);
                return $bodyType;
            }
        }
        
        log_message('warning', '[OCR-CR-BODY] No body type found');
        return null;
    }

    /**
     * Find engine number from CR document
     */
    private function findCREngineNumber(string $text, string $rawText): ?string
    {
        $normalizedText = strtoupper($text);
        
        $patterns = [
            '/ENGINE\s*(?:NO\.?|NUMBER|#)?\s*[:\-]?\s*([A-Z0-9][A-Z0-9\-]{5,20})/i',
            '/ENG\.?\s*(?:NO\.?|#)?\s*[:\-]?\s*([A-Z0-9][A-Z0-9\-]{5,20})/i',
            '/MOTOR\s*(?:NO\.?|NUMBER)?\s*[:\-]?\s*([A-Z0-9][A-Z0-9\-]{5,20})/i',
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $normalizedText, $matches)) {
                $engineNo = trim($matches[1]);
                if (strlen($engineNo) >= 6 && strlen($engineNo) <= 25) {
                    log_message('debug', '[OCR-CR-ENGINE] Found: ' . $engineNo);
                    return $engineNo;
                }
            }
        }
        
        return null;
    }

    /**
     * Find chassis number from CR document
     */
    private function findCRChassisNumber(string $text, string $rawText): ?string
    {
        $normalizedText = strtoupper($text);
        
        $patterns = [
            '/CHASSIS\s*(?:NO\.?|NUMBER|#)?\s*[:\-]?\s*([A-Z0-9][A-Z0-9\-]{10,25})/i',
            '/FRAME\s*(?:NO\.?|NUMBER)?\s*[:\-]?\s*([A-Z0-9][A-Z0-9\-]{10,25})/i',
            '/VIN\s*[:\-]?\s*([A-Z0-9][A-Z0-9\-]{10,25})/i',
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $normalizedText, $matches)) {
                $chassisNo = trim($matches[1]);
                if (strlen($chassisNo) >= 10 && strlen($chassisNo) <= 30) {
                    log_message('debug', '[OCR-CR-CHASSIS] Found: ' . $chassisNo);
                    return $chassisNo;
                }
            }
        }
        
        return null;
    }

    /**
     * Find MV File Number from CR document
     */
    private function findCRMVFileNo(string $text, string $rawText): ?string
    {
        $normalizedText = strtoupper($text);
        
        $patterns = [
            '/MV\s*FILE\s*(?:NO\.?|NUMBER|#)?\s*[:\-]?\s*([A-Z0-9][A-Z0-9\-]{5,20})/i',
            '/MVF\s*(?:NO\.?|#)?\s*[:\-]?\s*([A-Z0-9][A-Z0-9\-]{5,20})/i',
            '/FILE\s*(?:NO\.?|NUMBER)?\s*[:\-]?\s*([A-Z0-9]{6,15})/i',
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $normalizedText, $matches)) {
                $mvFileNo = trim($matches[1]);
                if (strlen($mvFileNo) >= 5 && strlen($mvFileNo) <= 20) {
                    log_message('debug', '[OCR-CR-MVFILE] Found: ' . $mvFileNo);
                    return $mvFileNo;
                }
            }
        }
        
        return null;
    }
}
