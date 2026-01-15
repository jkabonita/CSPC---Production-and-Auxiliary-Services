<?php

namespace App\Services;

/**
 * Document Matching Service
 * Cross-validates information across multiple uploaded documents
 * - Name matching (ID vs Student ID)
 * - Plate number matching (OR vs CR vs Plate Photo vs Manual Entry)
 * - Overall confidence scoring
 */
class DocumentMatchingService
{
    /**
     * Validate all documents and return matching report
     */
    public function validateDocuments(array $documents): array
    {
        $results = [
            'overall_confidence' => 0,
            'match_status' => 'pending',
            'validations' => [],
            'issues' => [],
            'recommendations' => []
        ];

        // Extract data from each document
        $idData = $documents['id_document'] ?? null;
        $studentIdData = $documents['student_id'] ?? null;
        $orData = $documents['or_document'] ?? null;
        $crData = $documents['cr_document'] ?? null;
        $platePhotoData = $documents['plate_photo'] ?? null;
        $manualPlate = $documents['manual_plate'] ?? null;

        $confidenceScores = [];

        // Validation 1: Name Matching (ID vs Student ID)
        if ($idData && $studentIdData) {
            $nameMatch = $this->compareNames(
                $idData['name'] ?? '',
                $studentIdData['name'] ?? ''
            );
            $results['validations']['name_match'] = $nameMatch;
            $confidenceScores[] = $nameMatch['confidence'];

            if ($nameMatch['confidence'] < 70) {
                $results['issues'][] = 'Name mismatch between ID and Student ID';
                $results['recommendations'][] = 'Verify that both IDs belong to the same person';
            }
        }

        // Validation 2: Plate Number Matching (OR, CR, Plate Photo, Manual)
        $plateNumbers = [];
        if ($orData && !empty($orData['plate_number'])) {
            $plateNumbers['or'] = $this->normalizePlateNumber($orData['plate_number']);
        }
        if ($crData && !empty($crData['plate_number'])) {
            $plateNumbers['cr'] = $this->normalizePlateNumber($crData['plate_number']);
        }
        if ($platePhotoData && !empty($platePhotoData['plate_number'])) {
            $plateNumbers['plate_photo'] = $this->normalizePlateNumber($platePhotoData['plate_number']);
        }
        if ($manualPlate) {
            $plateNumbers['manual'] = $this->normalizePlateNumber($manualPlate);
        }

        if (count($plateNumbers) >= 2) {
            $plateMatch = $this->comparePlateNumbers($plateNumbers);
            $results['validations']['plate_match'] = $plateMatch;
            $confidenceScores[] = $plateMatch['confidence'];

            if ($plateMatch['confidence'] < 70) {
                $results['issues'][] = 'Plate number inconsistency across documents';
                $results['recommendations'][] = 'Verify plate number on all documents matches';
            }
        }

        // Validation 3: Document Quality Checks
        $docQuality = $this->assessDocumentQuality($documents);
        $results['validations']['document_quality'] = $docQuality;
        $confidenceScores[] = $docQuality['average_confidence'];

        if ($docQuality['average_confidence'] < 60) {
            $results['issues'][] = 'One or more documents have low OCR quality';
            $results['recommendations'][] = 'Consider re-uploading clearer images';
        }

        // Calculate overall confidence
        if (!empty($confidenceScores)) {
            $results['overall_confidence'] = round(array_sum($confidenceScores) / count($confidenceScores), 2);
        }

        // Determine match status
        if ($results['overall_confidence'] >= 85) {
            $results['match_status'] = 'excellent';
        } elseif ($results['overall_confidence'] >= 70) {
            $results['match_status'] = 'good';
        } elseif ($results['overall_confidence'] >= 50) {
            $results['match_status'] = 'warning';
        } else {
            $results['match_status'] = 'poor';
        }

        log_message('info', '[DOCUMENT-MATCHING] Overall confidence: ' . $results['overall_confidence'] . '%, Status: ' . $results['match_status']);

        return $results;
    }

    /**
     * Compare two names with fuzzy matching
     */
    private function compareNames(string $name1, string $name2): array
    {
        if (empty($name1) || empty($name2)) {
            return [
                'matched' => false,
                'confidence' => 0,
                'name1' => $name1,
                'name2' => $name2,
                'similarity' => 0,
                'notes' => 'One or both names are missing'
            ];
        }

        // Normalize names
        $name1 = $this->normalizeName($name1);
        $name2 = $this->normalizeName($name2);

        // Exact match
        if ($name1 === $name2) {
            return [
                'matched' => true,
                'confidence' => 100,
                'name1' => $name1,
                'name2' => $name2,
                'similarity' => 100,
                'notes' => 'Exact match'
            ];
        }

        // Calculate similarity
        similar_text($name1, $name2, $percent);
        $levenshtein = levenshtein($name1, $name2);
        $maxLen = max(strlen($name1), strlen($name2));
        $levenshteinPercent = (($maxLen - $levenshtein) / $maxLen) * 100;

        // Average of both methods
        $similarity = round(($percent + $levenshteinPercent) / 2, 2);

        // Check if names contain same words (different order)
        $words1 = explode(' ', $name1);
        $words2 = explode(' ', $name2);
        $commonWords = array_intersect($words1, $words2);
        $wordMatchPercent = (count($commonWords) / max(count($words1), count($words2))) * 100;

        // Boost similarity if word overlap is high
        if ($wordMatchPercent > 60) {
            $similarity = max($similarity, $wordMatchPercent);
        }

        $matched = $similarity >= 70;
        $notes = '';
        if ($similarity >= 90) {
            $notes = 'Very close match';
        } elseif ($similarity >= 70) {
            $notes = 'Names are similar (possible middle name or ordering difference)';
        } else {
            $notes = 'Names appear different';
        }

        return [
            'matched' => $matched,
            'confidence' => round($similarity, 2),
            'name1' => $name1,
            'name2' => $name2,
            'similarity' => round($similarity, 2),
            'notes' => $notes
        ];
    }

    /**
     * Compare multiple plate numbers
     */
    private function comparePlateNumbers(array $plateNumbers): array
    {
        if (count($plateNumbers) < 2) {
            return [
                'matched' => false,
                'confidence' => 0,
                'plates' => $plateNumbers,
                'consensus' => null,
                'notes' => 'Not enough plate numbers to compare'
            ];
        }

        // Count occurrences
        $plateCounts = array_count_values($plateNumbers);
        arsort($plateCounts);
        $consensus = key($plateCounts);
        $consensusCount = $plateCounts[$consensus];
        $totalPlates = count($plateNumbers);

        // Calculate confidence based on agreement
        $agreementPercent = ($consensusCount / $totalPlates) * 100;

        // Check for complete match
        if ($consensusCount === $totalPlates) {
            return [
                'matched' => true,
                'confidence' => 100,
                'plates' => $plateNumbers,
                'consensus' => $consensus,
                'notes' => 'All plate numbers match perfectly'
            ];
        }

        // Partial match
        $matched = $agreementPercent >= 60;
        $notes = '';
        if ($agreementPercent >= 75) {
            $notes = 'Majority of plate numbers match';
        } else {
            $notes = 'Plate number inconsistency detected';
        }

        return [
            'matched' => $matched,
            'confidence' => round($agreementPercent, 2),
            'plates' => $plateNumbers,
            'consensus' => $consensus,
            'agreement_count' => $consensusCount,
            'total_count' => $totalPlates,
            'notes' => $notes
        ];
    }

    /**
     * Assess overall document quality
     */
    private function assessDocumentQuality(array $documents): array
    {
        $qualityScores = [];
        $details = [];

        foreach ($documents as $docType => $data) {
            if (isset($data['confidence'])) {
                $qualityScores[] = $data['confidence'];
                $details[$docType] = [
                    'confidence' => $data['confidence'],
                    'quality' => $this->getQualityLabel($data['confidence'])
                ];
            }
        }

        $avgConfidence = !empty($qualityScores) 
            ? round(array_sum($qualityScores) / count($qualityScores), 2)
            : 0;

        return [
            'average_confidence' => $avgConfidence,
            'document_details' => $details,
            'total_documents' => count($details)
        ];
    }

    /**
     * Normalize name for comparison
     */
    private function normalizeName(string $name): string
    {
        // Convert to lowercase
        $name = strtolower($name);
        
        // Remove extra spaces
        $name = preg_replace('/\s+/', ' ', trim($name));
        
        // Remove common prefixes/suffixes
        $name = preg_replace('/\b(mr|mrs|ms|dr|jr|sr|ii|iii|iv)\b\.?/i', '', $name);
        
        // Remove punctuation
        $name = preg_replace('/[^\w\s]/', '', $name);
        
        return trim($name);
    }

    /**
     * Normalize plate number for comparison
     */
    private function normalizePlateNumber(string $plate): string
    {
        // Remove spaces, dashes, and convert to uppercase
        $plate = strtoupper(preg_replace('/[\s\-]/', '', $plate));
        
        // Remove special characters
        $plate = preg_replace('/[^A-Z0-9]/', '', $plate);
        
        return $plate;
    }

    /**
     * Get quality label from confidence score
     */
    private function getQualityLabel(float $confidence): string
    {
        if ($confidence >= 85) return 'Excellent';
        if ($confidence >= 70) return 'Good';
        if ($confidence >= 50) return 'Fair';
        return 'Poor';
    }
}
