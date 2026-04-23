/**
 * Document Matching Validator
 * Real-time cross-document validation UI
 * 
 * Validates:
 * - Name matching (ID vs Student ID)
 * - Plate matching (OR vs CR vs Plate Photo vs Manual)
 * - Overall confidence scoring
 */
class DocumentMatchingValidator {
    constructor() {
        this.documents = {
            or_document: { uploaded: false, data: null },
            cr_document: { uploaded: false, data: null },
            id_document: { uploaded: false, data: null },
            student_id: { uploaded: false, data: null },
            plate_photo: { uploaded: false, data: null }
        };
        
        this.validationResults = null;
        this.panelInitialized = false;
    }

    /**
     * Initialize validation panel in the DOM
     */
    initPanel() {
        if (this.panelInitialized) return;

        const panelHTML = `
            <div id="validationPanel" class="bg-white rounded-lg shadow-lg p-6 mb-6 border-2 border-gray-200">
            <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-800">Document Validation Status</h3>
            <div id="uploadProgress" class="text-sm font-medium text-gray-600">
            <span id="uploadedCount">0</span>/<span id="totalCount">4</span> Required Documents
            </div>
            </div>

                <div class="bg-blue-50 border border-blue-200 rounded-lg p-3 mb-4">
                    <p class="text-xs text-blue-900">
                        <i class="fas fa-info-circle mr-1"></i>
                        <strong>Note:</strong> The validation scores below are for reference only. 
                        You can submit your application regardless of the match percentage. 
                        GSU Admin will review all documents manually.
                    </p>
                </div>

                <!-- Progress Bar -->
                <div class="w-full bg-gray-200 rounded-full h-3 mb-6">
                    <div id="progressBar" class="bg-blue-600 h-3 rounded-full transition-all duration-300" style="width: 0%"></div>
                </div>

                <!-- Validation Items -->
                <div class="space-y-4">
                    <!-- Document Upload Status -->
                    <div id="uploadStatusSection" class="space-y-2">
                        <div class="flex items-center gap-2">
                            <div id="orStatus" class="status-indicator"></div>
                            <span class="text-sm">Official Receipt (OR)</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <div id="crStatus" class="status-indicator"></div>
                            <span class="text-sm">Certificate of Registration (CR)</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <div id="idStatus" class="status-indicator"></div>
                            <span class="text-sm">Valid ID</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <div id="studentIdStatus" class="status-indicator"></div>
                            <span class="text-sm">Student ID</span>
                        </div>
                    </div>

                    <!-- Name Matching -->
                    <div id="nameMatchSection" class="hidden p-4 rounded-lg border-2">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <svg id="nameMatchIcon" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"></svg>
                                <span class="font-medium">Name Matching</span>
                            </div>
                            <span id="nameMatchConfidence" class="text-sm font-semibold"></span>
                        </div>
                        <p id="nameMatchDetails" class="text-sm text-gray-600 mt-2"></p>
                    </div>

                    <!-- Plate Matching -->
                    <div id="plateMatchSection" class="hidden p-4 rounded-lg border-2">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <svg id="plateMatchIcon" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"></svg>
                                <span class="font-medium">Plate Number Matching</span>
                            </div>
                            <span id="plateMatchConfidence" class="text-sm font-semibold"></span>
                        </div>
                        <p id="plateMatchDetails" class="text-sm text-gray-600 mt-2"></p>
                        <div id="plateNumbersList" class="text-xs text-gray-500 mt-2"></div>
                    </div>

                    <!-- Overall Confidence -->
                    <div id="overallSection" class="hidden p-4 rounded-lg border-2">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-lg">Document Match Confidence</span>
                            <span id="overallConfidence" class="text-2xl font-bold"></span>
                        </div>
                        <p class="text-xs text-gray-600 mt-2">
                            <i class="fas fa-info-circle mr-1"></i>
                            This is an automated assessment for reference only. Final verification will be done by GSU Admin.
                        </p>
                        <div id="issuesList" class="mt-3 space-y-1"></div>
                        <div id="recommendationsList" class="mt-3 space-y-1"></div>
                    </div>
                </div>
            </div>

            <style>
                .status-indicator {
                    width: 16px;
                    height: 16px;
                    border-radius: 50%;
                    background-color: #d1d5db; /* gray-300 */
                }
                .status-indicator.uploaded {
                    background-color: #10b981; /* green-500 */
                }
                .status-indicator.processing {
                    background-color: #f59e0b; /* yellow-500 */
                    animation: pulse 1.5s ease-in-out infinite;
                }
                @keyframes pulse {
                    0%, 100% { opacity: 1; }
                    50% { opacity: 0.5; }
                }
            </style>
        `;

        // Find insertion point (before personal information section)
        const personalInfoSection = document.querySelector('h2.text-2xl');
        if (personalInfoSection) {
            personalInfoSection.insertAdjacentHTML('beforebegin', panelHTML);
            this.panelInitialized = true;
            console.log('[VALIDATOR] Panel initialized');
        }
    }

    /**
     * Mark document as uploaded
     */
    markDocumentUploaded(documentType, data = null) {
        if (this.documents[documentType]) {
            this.documents[documentType].uploaded = true;
            this.documents[documentType].data = data;
            this.updateUploadStatus(documentType, 'uploaded');
            this.updateProgress();
            console.log('[VALIDATOR] Document uploaded:', documentType);
        }
    }

    /**
     * Mark document as processing
     */
    markDocumentProcessing(documentType) {
        if (this.documents[documentType]) {
            this.updateUploadStatus(documentType, 'processing');
        }
    }

    /**
     * Update upload status indicator
     */
    updateUploadStatus(documentType, status) {
        const statusMap = {
            'or_document': 'orStatus',
            'cr_document': 'crStatus',
            'id_document': 'idStatus',
            'student_id': 'studentIdStatus'
        };

        const elementId = statusMap[documentType];
        if (!elementId) return;

        const indicator = document.getElementById(elementId);
        if (indicator) {
            indicator.className = 'status-indicator';
            if (status === 'uploaded') {
                indicator.classList.add('uploaded');
            } else if (status === 'processing') {
                indicator.classList.add('processing');
            }
        }
    }

    /**
     * Update progress bar
     */
    updateProgress() {
        const requiredDocs = ['or_document', 'cr_document', 'id_document', 'student_id'];
        const uploadedCount = requiredDocs.filter(doc => this.documents[doc].uploaded).length;
        const percentage = (uploadedCount / requiredDocs.length) * 100;

        const progressBar = document.getElementById('progressBar');
        const uploadedCountEl = document.getElementById('uploadedCount');

        if (progressBar) {
            progressBar.style.width = `${percentage}%`;
        }
        if (uploadedCountEl) {
            uploadedCountEl.textContent = uploadedCount;
        }

        // Trigger validation if all documents uploaded
        if (uploadedCount === requiredDocs.length) {
            this.triggerValidation();
        }
    }

    /**
     * Trigger validation via API
     */
    async triggerValidation() {
        console.log('[VALIDATOR] Triggering validation...');
        
        try {
            const response = await fetch('/student/vehicle-pass/validate-documents', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ documents: this.documents })
            });

            if (!response.ok) {
                throw new Error('Validation request failed');
            }

            const result = await response.json();
            console.log('[VALIDATOR] Validation results:', result);

            if (result.success) {
                this.validationResults = result.validation;
                this.displayValidationResults();
            } else {
                console.error('[VALIDATOR] Validation failed:', result.message);
            }
        } catch (error) {
            console.error('[VALIDATOR] Validation error:', error);
        }
    }

    /**
     * Display validation results
     */
    displayValidationResults() {
        if (!this.validationResults) return;

        const results = this.validationResults;

        // Name Matching
        if (results.validations.name_match) {
            this.displayNameMatch(results.validations.name_match);
        }

        // Plate Matching
        if (results.validations.plate_match) {
            this.displayPlateMatch(results.validations.plate_match);
        }

        // Overall Confidence
        this.displayOverallConfidence(results);
    }

    /**
     * Display name matching results
     */
    displayNameMatch(nameMatch) {
        const section = document.getElementById('nameMatchSection');
        const icon = document.getElementById('nameMatchIcon');
        const confidence = document.getElementById('nameMatchConfidence');
        const details = document.getElementById('nameMatchDetails');

        if (!section) return;

        section.classList.remove('hidden');

        // Set color and icon based on match status
        if (nameMatch.confidence >= 85) {
            section.className = 'p-4 rounded-lg border-2 border-green-500 bg-green-50';
            icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>';
            icon.className = 'w-6 h-6 text-green-600';
            confidence.className = 'text-sm font-semibold text-green-700';
        } else if (nameMatch.confidence >= 70) {
            section.className = 'p-4 rounded-lg border-2 border-yellow-500 bg-yellow-50';
            icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>';
            icon.className = 'w-6 h-6 text-yellow-600';
            confidence.className = 'text-sm font-semibold text-yellow-700';
        } else {
            section.className = 'p-4 rounded-lg border-2 border-red-500 bg-red-50';
            icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>';
            icon.className = 'w-6 h-6 text-red-600';
            confidence.className = 'text-sm font-semibold text-red-700';
        }

        confidence.textContent = `${nameMatch.confidence}% Match`;
        details.textContent = nameMatch.notes || 'Names compared between ID and Student ID';
    }

    /**
     * Display plate matching results
     */
    displayPlateMatch(plateMatch) {
        const section = document.getElementById('plateMatchSection');
        const icon = document.getElementById('plateMatchIcon');
        const confidence = document.getElementById('plateMatchConfidence');
        const details = document.getElementById('plateMatchDetails');
        const platesList = document.getElementById('plateNumbersList');

        if (!section) return;

        section.classList.remove('hidden');

        // Set color and icon based on match status
        if (plateMatch.confidence >= 85) {
            section.className = 'p-4 rounded-lg border-2 border-green-500 bg-green-50';
            icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>';
            icon.className = 'w-6 h-6 text-green-600';
            confidence.className = 'text-sm font-semibold text-green-700';
        } else if (plateMatch.confidence >= 60) {
            section.className = 'p-4 rounded-lg border-2 border-yellow-500 bg-yellow-50';
            icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>';
            icon.className = 'w-6 h-6 text-yellow-600';
            confidence.className = 'text-sm font-semibold text-yellow-700';
        } else {
            section.className = 'p-4 rounded-lg border-2 border-red-500 bg-red-50';
            icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>';
            icon.className = 'w-6 h-6 text-red-600';
            confidence.className = 'text-sm font-semibold text-red-700';
        }

        confidence.textContent = `${plateMatch.confidence}% Match`;
        details.textContent = plateMatch.notes || 'Plate numbers compared across documents';

        // Display individual plate numbers
        if (plateMatch.plates) {
            const platesHTML = Object.entries(plateMatch.plates)
                .map(([source, plate]) => `<div>${source.toUpperCase()}: <strong>${plate}</strong></div>`)
                .join('');
            platesList.innerHTML = platesHTML;
        }

        // Auto-fill plate number field if consensus exists
        if (plateMatch.consensus) {
            const plateInput = document.getElementById('plate_number');
            if (plateInput && !plateInput.value) {
                plateInput.value = plateMatch.consensus;
                console.log('[VALIDATOR] Auto-filled plate number:', plateMatch.consensus);
            }
        }
    }

    /**
     * Display overall confidence
     */
    displayOverallConfidence(results) {
        const section = document.getElementById('overallSection');
        const confidence = document.getElementById('overallConfidence');
        const issuesList = document.getElementById('issuesList');
        const recommendationsList = document.getElementById('recommendationsList');

        if (!section) return;

        section.classList.remove('hidden');

        // Set color based on overall confidence
        if (results.overall_confidence >= 85) {
            section.className = 'p-4 rounded-lg border-2 border-green-500 bg-green-50';
            confidence.className = 'text-2xl font-bold text-green-700';
        } else if (results.overall_confidence >= 70) {
            section.className = 'p-4 rounded-lg border-2 border-yellow-500 bg-yellow-50';
            confidence.className = 'text-2xl font-bold text-yellow-700';
        } else if (results.overall_confidence >= 50) {
            section.className = 'p-4 rounded-lg border-2 border-orange-500 bg-orange-50';
            confidence.className = 'text-2xl font-bold text-orange-700';
        } else {
            section.className = 'p-4 rounded-lg border-2 border-red-500 bg-red-50';
            confidence.className = 'text-2xl font-bold text-red-700';
        }

        confidence.textContent = `${results.overall_confidence}%`;

        // Display issues (as warnings, not blockers)
        if (results.issues && results.issues.length > 0) {
            issuesList.innerHTML = '<div class="font-medium text-yellow-700 mb-1"><i class="fas fa-exclamation-triangle mr-1"></i>Potential Issues Detected:</div>' +
                results.issues.map(issue => `<div class="text-sm text-yellow-600">• ${issue}</div>`).join('');
        }

        // Display recommendations
        if (results.recommendations && results.recommendations.length > 0) {
            recommendationsList.innerHTML = '<div class="font-medium text-blue-700 mb-1 mt-2"><i class="fas fa-lightbulb mr-1"></i>Recommendations:</div>' +
                results.recommendations.map(rec => `<div class="text-sm text-blue-600">• ${rec}</div>`).join('');
        }

        // Add submission note
        if (!document.getElementById('submissionNote')) {
            const noteDiv = document.createElement('div');
            noteDiv.id = 'submissionNote';
            noteDiv.className = 'mt-3 p-3 bg-green-50 border border-green-200 rounded-lg';
            noteDiv.innerHTML = `
                <p class="text-sm text-green-800">
                    <i class="fas fa-check-circle mr-1"></i>
                    <strong>You can proceed with your application.</strong> All documents have been uploaded and will be reviewed by GSU Admin.
                </p>
            `;
            section.appendChild(noteDiv);
        }
    }

    /**
     * Reset validator
     */
    reset() {
        this.documents = {
            or_document: { uploaded: false, data: null },
            cr_document: { uploaded: false, data: null },
            id_document: { uploaded: false, data: null },
            student_id: { uploaded: false, data: null },
            plate_photo: { uploaded: false, data: null }
        };
        this.validationResults = null;
        
        // Reset UI
        this.updateProgress();
        document.getElementById('nameMatchSection')?.classList.add('hidden');
        document.getElementById('plateMatchSection')?.classList.add('hidden');
        document.getElementById('overallSection')?.classList.add('hidden');
        
        console.log('[VALIDATOR] Reset');
    }
}

// Global instance
window.documentValidator = new DocumentMatchingValidator();

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    window.documentValidator.initPanel();
});
