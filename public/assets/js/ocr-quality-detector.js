// Enhanced OCR Result Modal with Quality Detection
// Add this script to handle confidence scores and quality warnings

// Enhanced processIDScanFile with confidence checking and loading animation
async function processIDScanFile(file) {
    // Show loading overlay
    showOCRLoadingOverlay('Valid ID');
    
    const statusEl = document.getElementById('id_status');
    const icon = statusEl ? statusEl.querySelector('i') : null;
    if (icon) {
        icon.className = 'fas fa-spinner fa-spin text-blue-500 mr-2';
        statusEl.classList.remove('text-gray-600');
        statusEl.classList.add('text-blue-600');
    }

    const formData = new FormData();
    formData.append('id_document', file);
    formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

    try {
        const resp = await fetch('<?= base_url("student/vehicle-pass/process-id-ocr") ?>', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        });

        const data = await resp.json();
        
        // Close loading overlay
        closeOCRLoadingOverlay();

        if (resp.ok && data.success) {
            // Autofill fields
            if (data.name) document.getElementById('applicant_name').value = data.name;
            if (data.dob) document.getElementById('applicant_dob').value = data.dob;
            if (data.expiry) document.getElementById('id_expiry').value = data.expiry;
            if (data.license_number) document.getElementById('license_number').value = data.license_number;

            if (icon) {
                icon.className = 'fas fa-check-circle text-green-500 mr-2';
                statusEl.classList.remove('text-blue-600');
                statusEl.classList.add('text-green-600');
            }

            // Show success modal with confidence score
            showOCRResultModal(true, {
                name: data.name,
                dob: data.dob,
                expiry: data.expiry,
                license_number: data.license_number,
                raw_text: data.raw_text,
                confidence: data.confidence || 100,
                quality_issues: data.quality_issues || []
            });
        } else {
            if (icon) {
                icon.className = 'fas fa-exclamation-circle text-yellow-500 mr-2';
                statusEl.classList.remove('text-blue-600');
                statusEl.classList.add('text-yellow-600');
            }

            const errorMsg = (data && data.error) ? data.error : 'Could not extract information. Please enter manually.';
            
            // Show error/warning modal with quality details
            showOCRResultModal(false, {
                error: errorMsg,
                raw_text: data.raw_text || null,
                confidence: data.confidence || 0,
                quality_issues: data.quality_issues || [],
                install_required: data.install_required || false,
                // Pass partial data if available
                name: data.name || null,
                dob: data.dob || null,
                expiry: data.expiry || null,
                license_number: data.license_number || null
            });
        }
    } catch (err) {
        // Close loading overlay on error
        closeOCRLoadingOverlay();
        
        if (icon) {
            icon.className = 'fas fa-exclamation-circle text-red-500 mr-2';
            statusEl.classList.remove('text-blue-600');
            statusEl.classList.add('text-red-600');
        }

        showOCRResultModal(false, {
            error: 'OCR request failed. Please try again or enter information manually.',
            technical_error: err.message,
            confidence: 0,
            quality_issues: ['Network or server error']
        });
        console.error('OCR error', err);
    }
}

// Enhanced showOCRResultModal with confidence and quality indicators
function showOCRResultModal(success, data) {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4';
    modal.id = 'ocrResultModal';
    
    let modalContent = '';
    const confidence = data.confidence || 0;
    const qualityIssues = data.quality_issues || [];
    
    // Determine confidence level styling
    let confidenceColor = 'text-red-600';
    let confidenceBg = 'bg-red-50';
    let confidenceBorder = 'border-red-200';
    if (confidence >= 75) {
        confidenceColor = 'text-green-600';
        confidenceBg = 'bg-green-50';
        confidenceBorder = 'border-green-200';
    } else if (confidence >= 50) {
        confidenceColor = 'text-yellow-600';
        confidenceBg = 'bg-yellow-50';
        confidenceBorder = 'border-yellow-200';
    }
    
    if (success) {
        modalContent = `
            <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
                <div class="p-6 border-b border-gray-200 bg-green-50">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 w-12 h-12 bg-green-500 rounded-full flex items-center justify-center">
                                <i class="fas fa-check text-white text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-xl font-bold text-gray-900">Information Auto-Filled Successfully!</h3>
                                <p class="text-sm text-gray-600 mt-1">Your driver's license has been scanned</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-2xl font-bold ${confidenceColor}">${confidence}%</div>
                            <div class="text-xs text-gray-500">Confidence</div>
                        </div>
                    </div>
                </div>
                
                <div class="p-6 space-y-4">
                    <!-- Confidence Indicator -->
                    ${confidence < 75 ? `
                        <div class="${confidenceBg} border ${confidenceBorder} rounded-lg p-4">
                            <div class="flex items-start">
                                <i class="fas fa-exclamation-triangle ${confidenceColor} mr-3 mt-1"></i>
                                <div class="flex-1">
                                    <p class="text-sm font-medium ${confidenceColor}">Moderate Quality Detection</p>
                                    <p class="text-sm text-gray-700 mt-1">Some information may need verification. Please review carefully.</p>
                                    ${qualityIssues.length > 0 ? `
                                        <ul class="text-xs text-gray-600 mt-2 list-disc list-inside space-y-1">
                                            ${qualityIssues.map(issue => `<li>${escapeHtml(issue)}</li>`).join('')}
                                        </ul>
                                    ` : ''}
                                </div>
                            </div>
                        </div>
                    ` : ''}
                    
                    <!-- Extracted Data -->
                    <div class="bg-gray-50 rounded-lg p-4 space-y-3">
                        ${data.name ? `
                            <div class="flex items-start">
                                <i class="fas fa-user text-primary mr-3 mt-1"></i>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-500">Full Name</p>
                                    <p class="text-base font-semibold text-gray-900">${escapeHtml(data.name)}</p>
                                </div>
                            </div>
                        ` : ''}
                        
                        ${data.dob ? `
                            <div class="flex items-start">
                                <i class="fas fa-calendar text-primary mr-3 mt-1"></i>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-500">Date of Birth</p>
                                    <p class="text-base font-semibold text-gray-900">${escapeHtml(data.dob)}</p>
                                </div>
                            </div>
                        ` : ''}
                        
                        ${data.expiry ? `
                            <div class="flex items-start">
                                <i class="fas fa-clock text-primary mr-3 mt-1"></i>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-500">ID Expiration Date</p>
                                    <p class="text-base font-semibold text-gray-900">${escapeHtml(data.expiry)}</p>
                                </div>
                            </div>
                        ` : ''}
                        
                        ${data.license_number ? `
                            <div class="flex items-start">
                                <i class="fas fa-id-card text-primary mr-3 mt-1"></i>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-500">License Number</p>
                                    <p class="text-base font-semibold text-gray-900">${escapeHtml(data.license_number)}</p>
                                </div>
                            </div>
                        ` : ''}
                    </div>
                    
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <div class="flex items-start">
                            <i class="fas fa-info-circle text-blue-600 mr-3 mt-1"></i>
                            <div>
                                <p class="text-sm font-medium text-blue-900">Please verify the information</p>
                                <p class="text-sm text-blue-700 mt-1">Make sure all extracted information is correct. You can edit any field before submitting.</p>
                            </div>
                        </div>
                    </div>
                    
                    ${data.raw_text ? `
                        <details class="mt-4">
                            <summary class="cursor-pointer text-sm font-medium text-gray-700 hover:text-primary">View Raw OCR Text</summary>
                            <div class="mt-2 p-3 bg-gray-100 rounded text-xs text-gray-600 font-mono whitespace-pre-wrap max-h-40 overflow-y-auto">${escapeHtml(data.raw_text)}</div>
                        </details>
                    ` : ''}
                </div>
                
                <div class="p-6 border-t border-gray-200 bg-gray-50 flex gap-3">
                    ${confidence < 60 ? `
                        <button onclick="retryOCR()" class="flex-1 px-6 py-3 bg-yellow-500 text-white font-semibold rounded-lg hover:bg-yellow-600 transition-colors">
                            <i class="fas fa-redo mr-2"></i>Re-scan for Better Quality
                        </button>
                        <button onclick="closeOCRModal()" class="flex-1 px-6 py-3 bg-primary text-white font-semibold rounded-lg hover:bg-primary/90 transition-colors">
                            <i class="fas fa-check mr-2"></i>Use Anyway
                        </button>
                    ` : `
                        <button onclick="closeOCRModal()" class="w-full px-6 py-3 bg-primary text-white font-semibold rounded-lg hover:bg-primary/90 transition-colors">
                            <i class="fas fa-check mr-2"></i>Continue with Application
                        </button>
                    `}
                </div>
            </div>
        `;
    } else {
        // Low quality or failed extraction
        const hasPartialData = data.name || data.dob || data.expiry || data.license_number;
        
        modalContent = `
            <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
                <div class="p-6 border-b border-gray-200 bg-red-50">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 w-12 h-12 bg-red-500 rounded-full flex items-center justify-center">
                                <i class="fas fa-exclamation-triangle text-white text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-xl font-bold text-gray-900">Poor Quality Detection</h3>
                                <p class="text-sm text-gray-600 mt-1">Image quality is too low for accurate extraction</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-2xl font-bold text-red-600">${confidence}%</div>
                            <div class="text-xs text-gray-500">Confidence</div>
                        </div>
                    </div>
                </div>
                
                <div class="p-6 space-y-4">
                    <!-- Main Error Message -->
                    <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                        <div class="flex items-start">
                            <i class="fas fa-exclamation-circle text-red-600 mr-3 mt-1"></i>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-red-900">Quality Issues Detected</p>
                                <p class="text-sm text-red-700 mt-1">${escapeHtml(data.error)}</p>
                                ${qualityIssues.length > 0 ? `
                                    <ul class="text-sm text-red-700 mt-2 list-disc list-inside space-y-1">
                                        ${qualityIssues.map(issue => `<li>${escapeHtml(issue)}</li>`).join('')}
                                    </ul>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                    
                    <!-- Partial Data if Available -->
                    ${hasPartialData ? `
                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                            <p class="text-sm font-medium text-yellow-900 mb-2">Partial Information Detected:</p>
                            <div class="space-y-2">
                                ${data.name ? `<p class="text-sm text-gray-700"><strong>Name:</strong> ${escapeHtml(data.name)}</p>` : ''}
                                ${data.dob ? `<p class="text-sm text-gray-700"><strong>DOB:</strong> ${escapeHtml(data.dob)}</p>` : ''}
                                ${data.expiry ? `<p class="text-sm text-gray-700"><strong>Expiry:</strong> ${escapeHtml(data.expiry)}</p>` : ''}
                                ${data.license_number ? `<p class="text-sm text-gray-700"><strong>License:</strong> ${escapeHtml(data.license_number)}</p>` : ''}
                            </div>
                            <p class="text-xs text-yellow-700 mt-2 italic">This data may be inaccurate - please verify manually</p>
                        </div>
                    ` : ''}
                    
                    <!-- Improvement Tips -->
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <div class="flex items-start">
                            <i class="fas fa-lightbulb text-blue-600 mr-3 mt-1"></i>
                            <div>
                                <p class="text-sm font-medium text-blue-900">Tips for better scanning:</p>
                                <ul class="text-sm text-blue-700 mt-2 space-y-1 list-disc list-inside">
                                    <li><strong>Better lighting:</strong> Use natural light or bright indoor lighting</li>
                                    <li><strong>No glare:</strong> Avoid reflections and shadows on the ID</li>
                                    <li><strong>Hold steady:</strong> Keep your phone/camera still while capturing</li>
                                    <li><strong>Full frame:</strong> Make sure entire ID is visible and in focus</li>
                                    <li><strong>Clean lens:</strong> Wipe your camera lens before taking photo</li>
                                    <li><strong>Flat surface:</strong> Place ID on a flat, contrasting background</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    ${data.raw_text ? `
                        <details class="mt-4">
                            <summary class="cursor-pointer text-sm font-medium text-gray-700 hover:text-primary">View Raw OCR Text (Debug)</summary>
                            <div class="mt-2 p-3 bg-gray-100 rounded text-xs text-gray-600 font-mono whitespace-pre-wrap max-h-40 overflow-y-auto">${escapeHtml(data.raw_text)}</div>
                        </details>
                    ` : ''}
                </div>
                
                <div class="p-6 border-t border-gray-200 bg-gray-50 flex gap-3">
                    <button onclick="retryOCR()" 
                            class="flex-1 px-6 py-4 bg-primary text-white font-semibold rounded-lg hover:bg-primary/90 transition-colors flex items-center justify-center">
                        <i class="fas fa-redo mr-2"></i>Re-scan with Better Quality
                    </button>
                    <button onclick="closeOCRModal()" 
                            class="flex-1 px-6 py-4 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300 transition-colors flex items-center justify-center">
                        <i class="fas fa-edit mr-2"></i>Enter Manually
                    </button>
                </div>
            </div>
        `;
    }
    
    modal.innerHTML = modalContent;
    document.body.appendChild(modal);
    
    // Close on background click
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeOCRModal();
        }
    });
}

function closeOCRModal() {
    const modal = document.getElementById('ocrResultModal');
    if (modal) {
        modal.remove();
    }
}

function retryOCR() {
    closeOCRModal();
    const idInput = document.getElementById('id_document');
    if (idInput) {
        removeFile('id_document');
        setTimeout(() => {
            // Check if camera is available
            if (typeof idCamera !== 'undefined' && idCamera) {
                // Show options modal: camera or file
                showRetryChoiceModal(idInput, idCamera);
            } else {
                idInput.click();
            }
        }, 100);
    }
}

// Modal for retry choice (replaces confirm dialog)
function showRetryChoiceModal(idInput, idCamera) {
    const modal = document.createElement('div');
    modal.id = 'retryChoiceModal';
    modal.className = 'fixed inset-0 z-[60] flex items-center justify-center bg-black bg-opacity-50';
    modal.innerHTML = `
        <div class="bg-white rounded-lg shadow-xl max-w-sm w-full mx-4 p-6 transform transition-all">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-gray-900">Choose Capture Method</h3>
            </div>
            <p class="text-gray-600 mb-6">How would you like to capture your ID?</p>
            <div class="space-y-3">
                <button id="cameraChoiceBtn" class="w-full px-4 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-medium flex items-center justify-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                    Scan with Camera (Recommended)
                </button>
                <button id="fileChoiceBtn" class="w-full px-4 py-3 bg-gray-100 text-gray-800 rounded-lg hover:bg-gray-200 transition-colors font-medium flex items-center justify-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                    Upload from Files
                </button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
    
    document.getElementById('cameraChoiceBtn').addEventListener('click', () => {
        modal.remove();
        idCamera.openCamera();
    });
    
    document.getElementById('fileChoiceBtn').addEventListener('click', () => {
        modal.remove();
        idInput.click();
    });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Show OCR loading overlay
function showOCRLoadingOverlay(documentType) {
    const overlay = document.createElement('div');
    overlay.id = 'ocrLoadingOverlay';
    overlay.className = 'fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-[60]';
    overlay.innerHTML = `
        <div class="bg-white rounded-lg shadow-2xl p-8 max-w-md mx-4 text-center">
            <div class="mb-4">
                <div class="inline-block">
                    <svg class="animate-spin h-16 w-16 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </div>
            </div>
            <h3 class="text-xl font-semibold text-gray-900 mb-2">
                <i class="fas fa-magic mr-2 text-blue-600"></i>
                Processing ${documentType}
            </h3>
            <p class="text-gray-600 mb-4">Extracting information from your document...</p>
            <div class="space-y-2 text-sm text-gray-500">
                <div class="flex items-center justify-center">
                    <div class="animate-pulse flex items-center">
                        <i class="fas fa-file-image text-blue-500 mr-2"></i>
                        <span>Reading document</span>
                    </div>
                </div>
                <div class="flex items-center justify-center">
                    <div class="animate-pulse flex items-center" style="animation-delay: 0.2s;">
                        <i class="fas fa-brain text-blue-500 mr-2"></i>
                        <span>Analyzing with OCR</span>
                    </div>
                </div>
                <div class="flex items-center justify-center">
                    <div class="animate-pulse flex items-center" style="animation-delay: 0.4s;">
                        <i class="fas fa-check-double text-blue-500 mr-2"></i>
                        <span>Validating data</span>
                    </div>
                </div>
            </div>
            <div class="mt-6 flex items-center justify-center space-x-1">
                <div class="w-2 h-2 bg-blue-600 rounded-full animate-bounce" style="animation-delay: 0s;"></div>
                <div class="w-2 h-2 bg-blue-600 rounded-full animate-bounce" style="animation-delay: 0.1s;"></div>
                <div class="w-2 h-2 bg-blue-600 rounded-full animate-bounce" style="animation-delay: 0.2s;"></div>
            </div>
            <p class="text-xs text-gray-400 mt-4">
                <i class="fas fa-clock mr-1"></i>
                This usually takes 2-5 seconds
            </p>
        </div>
    `;
    document.body.appendChild(overlay);
}

// Close OCR loading overlay
function closeOCRLoadingOverlay() {
    const overlay = document.getElementById('ocrLoadingOverlay');
    if (overlay) {
        overlay.remove();
    }
}
