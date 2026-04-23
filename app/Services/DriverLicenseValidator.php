<?php

namespace App\Services;

/**
 * Philippine Driver's License Validator
 * Validates that uploaded ID is a genuine Philippine LTO Driver's License
 * Based on official LTO format
 */
class DriverLicenseValidator
{
    /**
     * Required text markers that must appear on a valid Philippine Driver's License
     * ALL FOUR markers are MANDATORY - no exceptions
     */
    private const REQUIRED_MARKERS = [
        'REPUBLIC OF THE PHILIPPINES',
        'DEPARTMENT OF TRANSPORTATION',
        'LAND TRANSPORTATION OFFICE',
        "DRIVER'S LICENSE"
    ];
    
    /**
     * All 4 markers are mandatory
     */
    private const MINIMUM_MARKERS_REQUIRED = 4;

    /**
     * Validate if the OCR text contains required markers for Philippine Driver's License
     * 
     * @param string $ocrText - Raw text extracted from ID document
     * @return array - Validation result with details
     */
    public function validateDriverLicense(string $ocrText): array
    {
        $ocrText = $this->normalizeText($ocrText);
        $results = [
            'is_valid' => false,
            'confidence' => 0,
            'found_markers' => [],
            'missing_markers' => [],
            'errors' => [],
            'warnings' => []
        ];

        // Check for required text markers - ONLY this matters
        $markerScore = $this->checkRequiredMarkers($ocrText, $results);
        
        // Calculate confidence based on markers found
        $markerCount = count($results['found_markers']);
        $results['confidence'] = ($markerCount / 4) * 100;

        // STRICT validation: ALL 4 markers MUST be present
        $hasAllMarkers = $markerCount === 4;
        
        // Must have all 4 markers to pass
        $results['is_valid'] = $hasAllMarkers;

        // Add validation messages
        if (!$results['is_valid']) {
            $results['errors'][] = 'This is not a valid Philippine Drivers License. Required text not found.';
            
            if ($markerCount > 0) {
                $results['errors'][] = 'Found ' . $markerCount . ' out of 4 required markers.';
            }
            
            if (!empty($results['missing_markers'])) {
                $results['errors'][] = 'Missing: ' . implode(', ', $results['missing_markers']);
            }
        } else {
            if ($results['confidence'] < 85) {
                $results['warnings'][] = 'Document validated, but image quality could be improved for better accuracy.';
            }
        }

        log_message('info', '[DRIVER-LICENSE-VALIDATOR] Validation completed - Valid: ' . 
                    ($results['is_valid'] ? 'YES' : 'NO') . ', Confidence: ' . 
                    round($results['confidence'], 2) . '%');

        return $results;
    }

    /**
     * Check for required text markers - EXACT MATCH ONLY
     * All 4 markers must be present
     */
    private function checkRequiredMarkers(string $text, array &$results): int
    {
        $score = 0;
        $maxScore = 40; // 40 points for markers
        $pointsPerMarker = $maxScore / count(self::REQUIRED_MARKERS);

        foreach (self::REQUIRED_MARKERS as $marker) {
            // Check for exact marker (case-insensitive)
            $found = stripos($text, $marker) !== false;

            if ($found) {
                $results['found_markers'][] = $marker;
                $score += $pointsPerMarker;
            } else {
                $results['missing_markers'][] = $marker;
            }
        }

        return $score;
    }

    /**
     * Normalize text for better matching
     */
    private function normalizeText(string $text): string
    {
        // Remove extra whitespace
        $text = preg_replace('/\s+/', ' ', $text);
        
        // Remove special characters that might interfere
        $text = str_replace(['\n', '\r', '\t'], ' ', $text);
        
        return trim($text);
    }

    /**
     * Quick validation check - returns true/false only
     */
    public function isValidDriverLicense(string $ocrText): bool
    {
        $result = $this->validateDriverLicense($ocrText);
        return $result['is_valid'];
    }

    /**
     * Get validation details as human-readable string
     */
    public function getValidationMessage(array $validationResult): string
    {
        if ($validationResult['is_valid']) {
            $message = "✓ Valid Philippine Driver's License detected";
            if (!empty($validationResult['warnings'])) {
                $message .= "\n⚠ " . implode("\n⚠ ", $validationResult['warnings']);
            }
            return $message;
        }

        $message = "✗ Invalid Document\n";
        if (!empty($validationResult['errors'])) {
            $message .= implode("\n", $validationResult['errors']);
        }

        if (!empty($validationResult['missing_markers'])) {
            $message .= "\n\nMissing required text:\n- " . 
                       implode("\n- ", $validationResult['missing_markers']);
        }

        return $message;
    }
}
