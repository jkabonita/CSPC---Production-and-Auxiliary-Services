<!-- Student ID Setup Modal with OCR -->
<div id="student-id-setup-modal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[999] hidden items-center justify-center p-4">
    <div class="bg-white border border-stroke shadow-6 rounded-xl max-w-2xl w-full max-h-[95vh] overflow-y-auto relative">
        <!-- Modal Header -->
        <div class="text-center p-6 border-b border-stroke bg-gradient-to-r from-primary/10 to-purple/10">
            <div class="w-16 h-16 bg-primary/10 rounded-xl flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V4a2 2 0 114 0v2m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/>
                </svg>
            </div>
            <h3 class="text-title-sm font-bold text-black mb-2">Verify Your CSPC Student ID</h3>
            <p class="text-bodydark text-sm">
                Scan or upload your CSPC Student ID card for automatic verification
            </p>
        </div>
        
        <!-- Upload Method Selection -->
        <div class="p-6 border-b border-stroke bg-gray-50">
            <p class="text-sm font-medium text-black mb-4 text-center">Choose verification method:</p>
            <div class="grid grid-cols-2 gap-4">
                <!-- Camera Capture Button -->
                <button type="button" onclick="startCamera()" 
                        class="flex flex-col items-center justify-center p-6 bg-white border-2 border-stroke rounded-xl hover:border-primary hover:bg-primary/5 transition-all duration-200 group">
                    <div class="w-12 h-12 bg-primary/10 rounded-full flex items-center justify-center mb-3 group-hover:bg-primary/20 transition-all">
                        <i class="fas fa-camera text-primary text-xl"></i>
                    </div>
                    <span class="font-semibold text-black group-hover:text-primary">Use Camera</span>
                    <span class="text-xs text-bodydark mt-1">Take a photo now</span>
                </button>
                
                <!-- File Upload Button -->
                <button type="button" onclick="document.getElementById('student-id-upload').click()" 
                        class="flex flex-col items-center justify-center p-6 bg-white border-2 border-stroke rounded-xl hover:border-primary hover:bg-primary/5 transition-all duration-200 group">
                    <div class="w-12 h-12 bg-primary/10 rounded-full flex items-center justify-center mb-3 group-hover:bg-primary/20 transition-all">
                        <i class="fas fa-upload text-primary text-xl"></i>
                    </div>
                    <span class="font-semibold text-black group-hover:text-primary">Upload File</span>
                    <span class="text-xs text-bodydark mt-1">Choose from device</span>
                </button>
            </div>
            <input type="file" id="student-id-upload" accept="image/*" class="hidden" onchange="handleFileUpload(this)">
        </div>

        <!-- Camera View (Hidden by default) -->
        <div id="camera-view" class="hidden p-6 border-b border-stroke">
            <div class="relative bg-black rounded-xl overflow-hidden" style="aspect-ratio: 4/3;">
                <video id="camera-stream" autoplay playsinline class="w-full h-full object-cover"></video>
                
                <!-- Camera Overlay Guide -->
                <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                    <div class="border-4 border-primary border-dashed rounded-xl opacity-50" style="width: 80%; height: 70%;"></div>
                </div>
                
                <!-- Camera Controls -->
                <div class="absolute bottom-4 left-0 right-0 flex justify-center gap-4">
                    <button type="button" onclick="capturePhoto()" 
                            class="px-6 py-3 bg-primary text-white font-semibold rounded-lg hover:bg-primary/90 transition-colors shadow-lg">
                        <i class="fas fa-camera mr-2"></i>Capture Photo
                    </button>
                    <button type="button" onclick="stopCamera()" 
                            class="px-6 py-3 bg-gray-600 text-white font-semibold rounded-lg hover:bg-gray-700 transition-colors shadow-lg">
                        <i class="fas fa-times mr-2"></i>Cancel
                    </button>
                </div>
            </div>
            <p class="text-xs text-bodydark text-center mt-3">
                <i class="fas fa-info-circle mr-1"></i>
                Position your CSPC Student ID card within the frame. Make sure it's clear and readable.
            </p>
        </div>

        <!-- Image Preview (Hidden by default) -->
        <div id="image-preview" class="hidden p-6 border-b border-stroke bg-gradient-to-r from-gray/5 to-stroke/5">
            <!-- Preview content will be dynamically inserted here via innerHTML -->
            <div id="preview-content" class="flex items-start space-x-4">
                <!-- Thumbnail and action buttons will be inserted dynamically -->
            </div>
        </div>

        <!-- OCR Results Display -->
        <div id="ocr-results-display" class="hidden p-6 border-b border-stroke bg-gradient-to-r from-primary/5 to-purple/5">
            <div class="mb-4">
                <h4 class="text-lg font-bold text-black flex items-center">
                    <i class="fas fa-check-circle text-meta-3 mr-2"></i>
                    OCR Scan Results
                </h4>
                <p class="text-sm text-bodydark">Information extracted from your Student ID card</p>
            </div>
            
            <div class="space-y-4">
                <!-- Extracted Student ID -->
                <div class="bg-white rounded-xl p-4 border-2 border-primary/20 shadow-sm">
                    <label class="block text-xs font-medium text-bodydark mb-2 uppercase tracking-wide">
                        <i class="fas fa-id-card mr-2 text-primary"></i>Extracted Student ID Number
                    </label>
                    <p id="extracted-student-id" class="text-2xl font-bold text-primary font-mono text-center py-2">-</p>
                </div>
                
                <!-- Extracted Student Name - REMOVED: Only extracting Student ID, not name -->
                
                <!-- OCR Confidence -->
                <div class="bg-white rounded-xl p-4 border-2 border-primary/20 shadow-sm">
                    <label class="block text-xs font-medium text-bodydark mb-2 uppercase tracking-wide">
                        <i class="fas fa-chart-bar mr-2 text-primary"></i>Confidence Score
                    </label>
                    <div class="flex items-center justify-center space-x-3">
                        <div class="flex-1 bg-gray-200 rounded-full h-3 overflow-hidden">
                            <div id="confidence-bar" class="bg-gradient-to-r from-primary to-purple h-full transition-all duration-500" style="width: 0%"></div>
                        </div>
                        <span id="confidence-text" class="text-lg font-bold text-primary min-w-[50px] text-right">0%</span>
                    </div>
                </div>
                
                <!-- Raw OCR Text (Collapsible) -->
                <div class="bg-white rounded-xl border-2 border-bodydark/20 shadow-sm overflow-hidden">
                    <button type="button" 
                            onclick="toggleRawOCRText()"
                            class="w-full px-4 py-3 flex items-center justify-between hover:bg-gray-50 transition-colors">
                        <div class="flex items-center">
                            <i class="fas fa-file-alt mr-2 text-bodydark"></i>
                            <span class="text-sm font-medium text-black">Raw OCR Text Output</span>
                        </div>
                        <i id="raw-ocr-toggle-icon" class="fas fa-chevron-down text-bodydark transition-transform duration-200"></i>
                    </button>
                    <div id="raw-ocr-content" class="hidden border-t border-bodydark/10">
                        <div class="p-4 bg-gray-50">
                            <p class="text-xs text-bodydark mb-2">Complete text recognized by OCR engine:</p>
                            <pre id="raw-ocr-text" class="text-xs font-mono text-black bg-white border border-stroke rounded-lg p-3 overflow-auto max-h-48 whitespace-pre-wrap">No OCR data available</pre>
                        </div>
                    </div>
                </div>
                
                <!-- Duplicate Student ID Alert -->
                <div id="duplicate-student-alert" class="hidden bg-meta-1/10 border border-meta-1 rounded-xl p-4">
                    <div class="flex items-start space-x-3">
                        <div class="w-12 h-12 rounded-full overflow-hidden flex-shrink-0 border-2 border-meta-1">
                            <img id="duplicate-student-photo" src="" alt="Student" class="w-full h-full object-cover">
                        </div>
                        <div class="flex-1">
                            <p class="font-semibold text-meta-1 text-sm mb-1">⚠️ Student ID Already in Use</p>
                            <p class="text-xs text-meta-1/90 mb-2">This Student ID is currently registered to:</p>
                            <div class="bg-white/50 rounded-lg p-2">
                                <p id="duplicate-student-name" class="font-medium text-black text-sm"></p>
                                <p id="duplicate-student-email" class="text-xs text-bodydark"></p>
                            </div>
                            <p class="text-xs text-meta-1/80 mt-2">If this is you, contact PAXS office. Otherwise, please scan a different ID card.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Manual Entry Form -->
        <div id="manual-entry-form" class="p-6">
            <form id="student-id-setup-form" class="space-y-4">

                <!-- Hidden fields for extracted data -->
                <input type="hidden" id="setup-student-id" name="student_id_number">
                <input type="hidden" id="student-id-image-data" name="student_id_image">
                <input type="hidden" id="verification-method" name="verification_method" value="manual">
                
                <!-- Instructions -->
                <div class="bg-meta-3/10 border border-meta-3/20 rounded-xl p-4">
                    <div class="flex items-start space-x-3">
                        <div class="w-8 h-8 bg-meta-3 rounded-lg flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-info-circle text-white"></i>
                        </div>
                        <div class="flex-1">
                            <p class="font-medium text-meta-3 text-sm mb-2">How to verify your Student ID:</p>
                            <ol class="text-xs text-meta-3/80 space-y-1 list-decimal list-inside">
                                <li>Choose <strong>Use Camera</strong> or <strong>Upload File</strong> above</li>
                                <li>Capture or select your CSPC Student ID card</li>
                                <li>Click <strong>"Scan ID with OCR"</strong> to extract your Student ID number</li>
                                <li>Review the extracted information</li>
                                <li>Click <strong>"Verify Student ID"</strong> to complete setup</li>
                            </ol>
                        </div>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="flex space-x-3 pt-4">
                    <button type="button" 
                            onclick="showStudentIdHelp()"
                            class="px-4 py-3 bg-gray text-black font-medium rounded-xl hover:bg-stroke transition-colors duration-200">
                        <i class="fas fa-question-circle mr-2"></i>Need Help?
                    </button>
                    <button type="submit" 
                            id="student-id-setup-btn"
                            disabled
                            class="flex-1 px-6 py-3 bg-primary text-white font-semibold rounded-xl hover:bg-primary/90 transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed">
                        <i class="fas fa-check-circle mr-2"></i>Verify Student ID
                    </button>
                </div>
            </form>
        </div>

        <!-- Student ID Info (Collapsible) -->
        <div class="p-6 border-t border-stroke bg-meta-3/5">
            <details>
                <summary class="cursor-pointer text-sm font-medium text-meta-3 hover:text-primary flex items-center">
                    <i class="fas fa-info-circle mr-2"></i>
                    Where to find your CSPC Student ID
                    <i class="fas fa-chevron-down ml-auto"></i>
                </summary>
                <div class="mt-4 space-y-3 text-xs text-meta-3/80">
                    <div class="bg-white/50 rounded-lg p-3">
                        <p class="font-medium text-meta-3 mb-2">Your Student ID can be found on:</p>
                        <ul class="space-y-1 ml-4">
                            <li>• Your CSPC Student ID Card (front side: "SN: XXXXXXXXX")</li>
                            <li>• Certificate of Registration (COR)</li>
                            <li>• Certificate of Enrollment (COE)</li>
                            <li>• Official Grade Reports</li>
                            <li>• CSPC SIAS Portal</li>
                        </ul>
                    </div>
                    <div class="bg-white/50 rounded-lg p-3">
                        <p class="font-medium text-meta-3 mb-2">Example Formats:</p>
                        <div class="flex gap-2">
                            <span class="font-mono bg-white px-3 py-1 rounded border border-meta-3/20">221001064</span>
               
                        </div>
                    </div>
                </div>
            </details>
        </div>
    </div>
</div>

<!-- Full Screen Image Viewer Modal -->
<div id="fullScreenImageModal" class="fixed inset-0 bg-black/95 z-[10000] hidden items-center justify-center p-4" onclick="closeFullScreenImage()">
    <div class="relative max-w-7xl w-full" onclick="event.stopPropagation()">
        <!-- Close Button -->
        <button type="button" 
                onclick="closeFullScreenImage()"
                class="absolute -top-4 -right-4 w-12 h-12 bg-white text-black rounded-full hover:bg-gray-200 transition-colors duration-200 flex items-center justify-center shadow-xl z-10">
            <i class="fas fa-times text-xl"></i>
        </button>
        
        <!-- Full Screen Image Container -->
        <div class="bg-white rounded-2xl shadow-2xl overflow-hidden">
            <!-- Image Display -->
            <div class="relative bg-black flex items-center justify-center" style="max-height: 80vh;">
                <img id="fullScreenImage" src="" alt="Student ID Card - Full View" class="max-w-full max-h-[80vh] w-auto h-auto object-contain">
            </div>
            
            <!-- Action Bar -->
            <div class="bg-gradient-to-r from-primary/10 to-purple/10 px-6 py-4 border-t border-stroke">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-bold text-black">CSPC Student ID Card</h3>
                        <p class="text-sm text-bodydark">Review your ID card image before scanning</p>
                    </div>
                    <div class="flex items-center space-x-3">
                        <button type="button" 
                                onclick="processStudentIDOCR(); closeFullScreenImage()"
                                class="px-6 py-3 bg-primary text-white font-semibold rounded-lg hover:bg-primary/90 transition-all duration-200 flex items-center space-x-2 shadow-md">
                            <i class="fas fa-robot"></i>
                            <span>Scan with OCR</span>
                        </button>
                        <button type="button" 
                                onclick="closeFullScreenImage()"
                                class="px-6 py-3 bg-gray text-black font-medium rounded-lg hover:bg-stroke transition-all duration-200 flex items-center space-x-2">
                            <i class="fas fa-times"></i>
                            <span>Close</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Student ID Help Modal -->
<div id="student-id-help-modal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[1000] hidden flex items-center justify-center p-4">
    <div class="bg-white border border-stroke shadow-6 rounded-xl max-w-lg w-full p-8">
        <div class="text-center mb-6">
            <div class="w-16 h-16 bg-primary/10 rounded-xl flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <h3 class="text-title-sm font-bold text-black mb-2">Finding Your CSPC Student ID</h3>
            <p class="text-bodydark">Your CSPC Student ID can be found on various CSPC documents</p>
        </div>
        
        <div class="space-y-6">
            <div>
                <h4 class="font-semibold text-black mb-3">Where to find your CSPC Student ID:</h4>
                <div class="space-y-3">
                    <div class="flex items-start space-x-3">
                        <div class="w-6 h-6 bg-primary/10 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                            <span class="text-xs font-bold text-primary">1</span>
                        </div>
                        <div>
                            <p class="font-medium text-black">CSPC Student ID Card</p>
                            <p class="text-sm text-bodydark">Look for your student ID number on your physical or digital student ID</p>
                        </div>
                    </div>
                    <div class="flex items-start space-x-3">
                        <div class="w-6 h-6 bg-primary/10 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                            <span class="text-xs font-bold text-primary">2</span>
                        </div>
                        <div>
                            <p class="font-medium text-black">Enrollment Documents</p>
                            <p class="text-sm text-bodydark">Certificate of Registration, Grade Report, or other official documents</p>
                        </div>
                    </div>
                    <div class="flex items-start space-x-3">
                        <div class="w-6 h-6 bg-primary/10 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                            <span class="text-xs font-bold text-primary">3</span>
                        </div>
                        <div>
                            <p class="font-medium text-black">CSPC Student Portal</p>
                            <p class="text-sm text-bodydark">Log into the official CSPC student portal to view your ID number</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="bg-meta-3/10 border border-meta-3/20 rounded-xl p-4">
                <div class="flex items-center space-x-3">
                    <div class="w-8 h-8 bg-meta-3 rounded-lg flex items-center justify-center flex-shrink-0">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="font-medium text-meta-3 text-sm">Example Formats</p>
                        <p class="text-sm text-meta-3/80">Examples: <span class="font-mono bg-white px-2 py-1 rounded">221001064</span> or <span class="font-mono bg-white px-2 py-1 rounded">ABC123</span></p>
                    </div>
                </div>
            </div>
            
            <div class="flex space-x-3">
                <button onclick="closeStudentIdHelp()" 
                        class="flex-1 px-6 py-3 bg-gray text-black font-semibold rounded-xl hover:bg-stroke transition-colors duration-200">
                    Close
                </button>
                <button onclick="closeStudentIdHelp(); document.getElementById('setup-student-id').focus();" 
                        class="flex-1 px-6 py-3 bg-primary text-white font-semibold rounded-xl hover:bg-primary/90 transition-colors duration-200">
                    Got It
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// === COMPREHENSIVE MODAL DEBUGGING ===
// Add global error handler to catch any JavaScript errors
window.addEventListener('error', function(e) {
    console.error('❌ [GLOBAL-ERROR] JavaScript error:', {
        message: e.message,
        filename: e.filename,
        lineno: e.lineno,
        colno: e.colno,
        error: e.error
    });
});

// Add unhandled promise rejection handler
window.addEventListener('unhandledrejection', function(e) {
    console.error('❌ [GLOBAL-ERROR] Unhandled promise rejection:', e.reason);
});

console.log('🔧 [MODAL-DEBUG] === STUDENT ID MODAL SCRIPT STARTING ===');
console.log('🔧 [MODAL-DEBUG] Script load timestamp:', new Date().toISOString());
console.log('🔧 [MODAL-DEBUG] Document ready state:', document.readyState);
console.log('🔧 [MODAL-DEBUG] Window location:', window.location.href);

// Global variables - MUST be outside DOMContentLoaded for cross-function access
let currentImageBlob = null;
let extractedData = null;

document.addEventListener('DOMContentLoaded', function() {
    console.log('🔧 [MODAL-DEBUG] === STUDENT ID MODAL DOM LOADED ===');
    
    const form = document.getElementById('student-id-setup-form');
    const submitBtn = document.getElementById('student-id-setup-btn');
    const duplicateAlert = document.getElementById('duplicate-student-alert');
    const duplicatePhoto = document.getElementById('duplicate-student-photo');
    const duplicateName = document.getElementById('duplicate-student-name');
    const duplicateEmail = document.getElementById('duplicate-student-email');
    
    console.log('🔧 [MODAL-DEBUG] Form elements found:', {
        form: !!form,
        submitBtn: !!submitBtn,
        duplicateAlert: !!duplicateAlert,
        duplicatePhoto: !!duplicatePhoto,
        duplicateName: !!duplicateName,
        duplicateEmail: !!duplicateEmail
    });
    
    // Form submission
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        console.log('🚀 [FORM-SUBMIT] === FORM SUBMISSION STARTED ===');
        console.log('🚀 [FORM-SUBMIT] Event object:', e);
        console.log('🚀 [FORM-SUBMIT] Current timestamp:', new Date().toISOString());
        
        // VALIDATION 1: Check if image has been uploaded/captured
        if (!currentImageBlob) {
            window.Utils?.showToast('❌ Please capture or upload your Student ID card image first.', 'error');
            console.error('❌ [VALIDATION] No image blob available - user must upload/capture image');
            return;
        }
        
        // VALIDATION 2: Verify image blob is valid
        if (!currentImageBlob.size || currentImageBlob.size === 0) {
            window.Utils?.showToast('❌ The uploaded image appears to be invalid. Please try again.', 'error');
            console.error('❌ [VALIDATION] Image blob size is zero or invalid');
            return;
        }
        
        // VALIDATION 3: Check image type
        if (!currentImageBlob.type || !currentImageBlob.type.startsWith('image/')) {
            window.Utils?.showToast('❌ Invalid file type. Please upload a valid image file.', 'error');
            console.error('❌ [VALIDATION] Invalid image type:', currentImageBlob.type);
            return;
        }
        
        // VALIDATION 4: Check if OCR data has been extracted
        if (!extractedData || !extractedData.student_id_number) {
            window.Utils?.showToast('❌ Please scan your Student ID card with OCR first.', 'error');
            console.error('❌ [VALIDATION] No OCR data - user must run OCR scan');
            return;
        }
        
        // VALIDATION 5: Check for duplicate
        if (duplicateAlert && !duplicateAlert.classList.contains('hidden')) {
            window.Utils?.showToast('❌ This Student ID is already registered to another student.', 'error');
            console.error('❌ [VALIDATION] Duplicate Student ID detected');
            return;
        }
        
        // Log validation success
        console.log('✅ [VALIDATION] All checks passed:');
        console.log('  ✅ Image blob exists:', !!currentImageBlob);
        console.log('  ✅ Image size:', currentImageBlob.size, 'bytes');
        console.log('  ✅ Image type:', currentImageBlob.type);
        console.log('  ✅ OCR data extracted:', !!extractedData);
        console.log('  ✅ Student ID:', extractedData.student_id_number);
        console.log('  ✅ No duplicates detected');
        
        console.log('🔧 [FORM-SUBMIT] About to create FormData...');
        console.log('🔧 [FORM-SUBMIT] APP_CONFIG available:', !!window.APP_CONFIG);
        console.log('🔧 [FORM-SUBMIT] Base URL:', window.APP_CONFIG?.baseUrl);
        console.log('🔧 [FORM-SUBMIT] CSRF Token:', window.APP_CONFIG?.csrfToken ? '[PRESENT]' : '[MISSING]');
        
        try {
            submitBtn.disabled = true;
            submitBtn.innerHTML = `
                <svg class="animate-spin w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                Verifying...
            `;
            
            // DEBUG: Log form submission state
            console.log('🚀 [STUDENT ID SETUP] Form submission started');
            console.log('📊 currentImageBlob exists:', !!currentImageBlob);
            console.log('📊 currentImageBlob size:', currentImageBlob?.size);
            console.log('📊 currentImageBlob type:', currentImageBlob?.type);
            console.log('📊 extractedData:', extractedData);
            console.log('📊 verification_method:', document.getElementById('verification-method').value);
            
            // Create FormData for image upload
            const formData = new FormData();
            formData.append('student_id_number', extractedData.student_id_number);
            formData.append('verification_method', document.getElementById('verification-method').value);
            
            // Student name extraction removed - only extracting Student ID number
            
            // CRITICAL: Always send the image blob directly - this is the PRIMARY method
            if (currentImageBlob) {
                formData.append('student_id_image', currentImageBlob, 'student_id_card.jpg');
                console.log('✅ [STUDENT ID SETUP] Image blob added to FormData (PRIMARY METHOD)');
                console.log('📊 Blob details:', {
                    size: currentImageBlob.size,
                    type: currentImageBlob.type,
                    name: 'student_id_card.jpg'
                });
            } else {
                console.error('❌ [STUDENT ID SETUP] CRITICAL: No image blob available for upload!');
                throw new Error('No image available. Please capture or upload your Student ID card again.');
            }
            
            // Also add temp file reference if available (secondary method for OCR temp files)
            if (extractedData.temp_file) {
                formData.append('temp_file', extractedData.temp_file);
                console.log('ℹ️ [STUDENT ID SETUP] Temp file reference also added:', extractedData.temp_file);
            }
            
            const apiUrl = window.APP_CONFIG.baseUrl + '/api/profile/setup-student-id';
            console.log('🌐 [API-REQUEST] Making request to:', apiUrl);
            console.log('🌐 [API-REQUEST] Headers:', {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': window.APP_CONFIG.csrfToken ? '[PRESENT]' : '[MISSING]'
            });
            console.log('🌐 [API-REQUEST] FormData entries:');
            for (let [key, value] of formData.entries()) {
                if (value instanceof File || value instanceof Blob) {
                    console.log(`  ${key}: [${value.constructor.name}] ${value.size} bytes, type: ${value.type}`);
                } else {
                    console.log(`  ${key}: ${value}`);
                }
            }
            
            const response = await fetch(apiUrl, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': window.APP_CONFIG.csrfToken
                },
                body: formData
            });
            
            console.log('🌐 [API-RESPONSE] Response received:', {
                status: response.status,
                statusText: response.statusText,
                ok: response.ok,
                headers: Object.fromEntries(response.headers.entries())
            });
            
            const responseText = await response.text();
            console.log('🌐 [API-RESPONSE] Raw response text:', responseText);
            
            let result;
            try {
                result = JSON.parse(responseText);
                console.log('🌐 [API-RESPONSE] Parsed JSON result:', result);
            } catch (parseError) {
                console.error('❌ [API-RESPONSE] Failed to parse JSON:', parseError);
                console.error('❌ [API-RESPONSE] Response was not valid JSON:', responseText);
                throw new Error('Server returned invalid response: ' + responseText.substring(0, 200));
            }
            
            if (result.success) {
                window.Utils?.showToast(result.message, 'success');
                closeStudentIdSetupModal();
                
                // Remove student_id from required list and clear all requirements
                if (window.studentSetupRequired) {
                    window.studentSetupRequired = window.studentSetupRequired.filter(item => item !== 'student_id');
                }
                
                // All setup complete, clear requirements and redirect to dashboard
                window.studentSetupRequired = [];
                setTimeout(() => {
                    window.location.href = window.APP_CONFIG.baseUrl + '/student/dashboard';
                }, 1500);
            } else {
                // Check if it's a duplicate student ID error
                if (result.is_duplicate) {
                    // Show special error modal for duplicates
                    showDuplicateStudentIdModal(result.message);
                } else {
                    throw new Error(result.message || 'Failed to setup Student ID');
                }
            }
            
        } catch (error) {
            console.error('❌ [FORM-SUBMIT] === ERROR OCCURRED ===');
            console.error('❌ [FORM-SUBMIT] Error type:', error.constructor.name);
            console.error('❌ [FORM-SUBMIT] Error message:', error.message);
            console.error('❌ [FORM-SUBMIT] Error stack:', error.stack);
            console.error('❌ [FORM-SUBMIT] Full error object:', error);
            
            window.Utils?.showToast(error.message || 'Something went wrong. Please try again.', 'error');
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-check-circle mr-2"></i>Verify Student ID';
        }
    });
});

// Camera Functions
let cameraStream = null;

// Processing Status Updates
function updateProcessingStatus(message, type = 'info') {
    const statusElement = document.getElementById('processing-status');
    if (statusElement) {
        statusElement.textContent = message;
        console.log('OCR Status:', message);
    }
}

// Debug function to check image state
function debugImageState() {
    const preview = document.getElementById('preview-image');
    const fileInput = document.getElementById('student-id-upload');
    
    console.log('=== IMAGE DEBUG INFO ===');
    console.log('Preview element exists:', !!preview);
    console.log('Preview src:', preview?.src);
    console.log('Preview src length:', preview?.src?.length);
    console.log('Preview naturalWidth:', preview?.naturalWidth);
    console.log('Preview naturalHeight:', preview?.naturalHeight);
    console.log('Preview complete:', preview?.complete);
    console.log('File input files:', fileInput?.files?.length);
    console.log('Current image blob exists:', !!currentImageBlob);
    console.log('Current image blob size:', currentImageBlob?.size);
    console.log('Current image blob type:', currentImageBlob?.type);
    console.log('Preview visible:', !document.getElementById('image-preview')?.classList.contains('hidden'));
    console.log('=====================');
}

// Initialize on modal open
function initializeModal() {
    console.log('🔧 [MODAL-DEBUG] === INITIALIZING MODAL ===');
    console.log('🔧 [MODAL-DEBUG] Global variables:', {
        currentImageBlob: !!currentImageBlob,
        extractedData: !!extractedData,
        windowUtils: !!window.Utils,
        windowAPPConfig: !!window.APP_CONFIG
    });
    
    updateProcessingStatus('Select an upload method to begin...');
    console.log('Student ID Setup Modal initialized');
    console.log('🔧 [MODAL-DEBUG] Initialization complete');
}

async function startCamera() {
    const cameraView = document.getElementById('camera-view');
    const videoElement = document.getElementById('camera-stream');
    
    try {
        // Check if getUserMedia is supported
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            throw new Error('Camera API is not supported in this browser. Please use the Upload File option instead.');
        }

        cameraStream = await navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: 'environment', // Prefer back camera
                width: { ideal: 1920 },
                height: { ideal: 1080 }
            }
        });
        
        videoElement.srcObject = cameraStream;
        cameraView.classList.remove('hidden');
        
        // Update verification method
        document.getElementById('verification-method').value = 'ocr_camera';
        
        console.log('✅ Camera started successfully');
        
    } catch (error) {
        console.error('Camera access error:', error);
        
        // Provide more specific error messages based on error type
        let errorMessage = 'Could not access camera. ';
        
        if (error.name === 'NotAllowedError') {
            errorMessage += 'Please allow camera permission in your browser settings.';
        } else if (error.name === 'NotFoundError') {
            errorMessage += 'No camera found on your device.';
        } else if (error.name === 'NotReadableError') {
            errorMessage += 'Camera is already in use by another application.';
        } else if (error.name === 'AbortError') {
            errorMessage += 'Camera timeout. Please close other apps using the camera and try again.';
        } else if (error.name === 'SecurityError') {
            errorMessage += 'Camera access blocked. This feature requires HTTPS on mobile devices.';
        } else {
            errorMessage += error.message || 'Please try the Upload File option instead.';
        }
        
        window.Utils?.showToast(errorMessage, 'error');
    }
}

function stopCamera() {
    if (cameraStream) {
        cameraStream.getTracks().forEach(track => {
            track.stop();
            console.log('✅ Camera track stopped:', track.kind);
        });
        cameraStream = null;
    }
    
    const cameraView = document.getElementById('camera-view');
    const videoElement = document.getElementById('camera-stream');
    
    if (videoElement) {
        videoElement.srcObject = null;
    }
    
    if (cameraView) {
        cameraView.classList.add('hidden');
    }
    
    console.log('✅ Camera stopped and view hidden');
}

function capturePhoto() {
    const videoElement = document.getElementById('camera-stream');
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d');
    
    // Set canvas dimensions to match video
    canvas.width = videoElement.videoWidth;
    canvas.height = videoElement.videoHeight;
    
    // Draw video frame to canvas
    context.drawImage(videoElement, 0, 0);
    
    // Convert to blob
    canvas.toBlob(blob => {
        currentImageBlob = blob;
        
        // Hide camera view
        document.getElementById('camera-view').classList.add('hidden');
        stopCamera();
        
        // Create object URL for preview
        const objectUrl = URL.createObjectURL(blob);
        
        // Build preview HTML dynamically (vehicle pass approach)
        const previewContent = document.getElementById('preview-content');
        previewContent.innerHTML = `
            <!-- Optimized Preview Thumbnail -->
            <div class="relative flex-shrink-0" style="width: 160px; height: 100px; min-width: 160px; min-height: 100px;">
                <img id="preview-image" src="${objectUrl}" alt="Student ID Preview" 
                     class="rounded-lg border-2 border-primary shadow-md"
                     style="width: 160px; height: 100px; display: block; object-fit: cover; background: white;">
                <button type="button" onclick="clearImage()" 
                        class="absolute -top-2 -right-2 w-6 h-6 bg-meta-1 text-white rounded-full hover:bg-meta-1/90 transition-colors flex items-center justify-center shadow-md z-10">
                    <i class="fas fa-times text-xs"></i>
                </button>
                <div class="absolute bottom-1 left-1 right-1 bg-black/50 text-white text-xs px-2 py-1 rounded text-center z-5">
                    CSPC Student ID
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="flex-1 space-y-2">
                <div class="bg-white rounded-lg p-3 border border-stroke">
                    <p class="text-sm font-medium text-black mb-1">
                        <i class="fas fa-info-circle text-primary mr-2"></i>Processing Status
                    </p>
                    <p id="processing-status" class="text-xs text-bodydark">📷 Photo captured successfully. Starting OCR scan...</p>
                </div>
                
                <button type="button" onclick="viewFullScreenImage()" 
                        class="w-full px-4 py-2 bg-gray text-black font-medium rounded-lg hover:bg-stroke transition-all duration-200 flex items-center justify-center space-x-2">
                    <i class="fas fa-expand text-sm"></i>
                    <span>View Full Screen</span>
                </button>
                
                <button type="button" onclick="debugImageState()" 
                        class="w-full px-2 py-1 bg-blue-500 text-white text-xs font-medium rounded hover:bg-blue-600 transition-all duration-200 flex items-center justify-center space-x-1">
                    <i class="fas fa-bug text-xs"></i>
                    <span>Debug Image</span>
                </button>
                
                <button type="button" onclick="processStudentIDOCR()" 
                        id="manual-ocr-btn"
                        class="w-full px-4 py-2 bg-primary text-white font-semibold rounded-lg hover:bg-primary/90 transition-all duration-200 flex items-center justify-center space-x-2">
                    <i class="fas fa-robot text-sm"></i>
                    <span>Scan Again</span>
                </button>
                
                <button type="button" onclick="clearImage()" 
                        class="w-full px-4 py-2 bg-gray-500 text-white font-medium rounded-lg hover:bg-gray-600 transition-all duration-200 flex items-center justify-center space-x-2">
                    <i class="fas fa-redo text-sm"></i>
                    <span>Upload Different Image</span>
                </button>
            </div>
        `;
        
        // Now show the preview container
        const previewContainer = document.getElementById('image-preview');
        previewContainer.classList.remove('hidden');
        
        console.log('✅ Camera preview built dynamically and displayed');
        console.log('Preview image src:', objectUrl.substring(0, 50) + '...');
        
        // Auto-start OCR processing after capture
        setTimeout(() => {
            processStudentIDOCR();
        }, 500);
    }, 'image/jpeg', 0.95);
}

function handleFileUpload(input) {
    const file = input.files[0];
    
    if (!file) return;
    
    // Validate file type
    if (!file.type.startsWith('image/')) {
        window.Utils?.showToast('Please select an image file.', 'error');
        return;
    }
    
    // Validate file size (max 5MB)
    if (file.size > 5 * 1024 * 1024) {
        window.Utils?.showToast('Image file must be less than 5MB.', 'error');
        return;
    }
    
    currentImageBlob = file;
    
    // Show preview using vehicle pass approach (innerHTML)
    const reader = new FileReader();
    reader.onload = function(e) {
        const imageDataUrl = e.target.result;
        
        // Build preview HTML dynamically (vehicle pass approach)
        const previewContent = document.getElementById('preview-content');
        previewContent.innerHTML = `
            <!-- Optimized Preview Thumbnail -->
            <div class="relative flex-shrink-0" style="width: 160px; height: 100px; min-width: 160px; min-height: 100px;">
                <img id="preview-image" src="${imageDataUrl}" alt="Student ID Preview" 
                     class="rounded-lg border-2 border-primary shadow-md"
                     style="width: 160px; height: 100px; display: block; object-fit: cover; background: white;">
                <button type="button" onclick="clearImage()" 
                        class="absolute -top-2 -right-2 w-6 h-6 bg-meta-1 text-white rounded-full hover:bg-meta-1/90 transition-colors flex items-center justify-center shadow-md z-10">
                    <i class="fas fa-times text-xs"></i>
                </button>
                <div class="absolute bottom-1 left-1 right-1 bg-black/50 text-white text-xs px-2 py-1 rounded text-center z-5">
                    CSPC Student ID
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="flex-1 space-y-2">
                <div class="bg-white rounded-lg p-3 border border-stroke">
                    <p class="text-sm font-medium text-black mb-1">
                        <i class="fas fa-info-circle text-primary mr-2"></i>Processing Status
                    </p>
                    <p id="processing-status" class="text-xs text-bodydark">💼 Image uploaded successfully. Starting OCR scan...</p>
                </div>
                
                <button type="button" onclick="viewFullScreenImage()" 
                        class="w-full px-4 py-2 bg-gray text-black font-medium rounded-lg hover:bg-stroke transition-all duration-200 flex items-center justify-center space-x-2">
                    <i class="fas fa-expand text-sm"></i>
                    <span>View Full Screen</span>
                </button>
                
                <button type="button" onclick="debugImageState()" 
                        class="w-full px-2 py-1 bg-blue-500 text-white text-xs font-medium rounded hover:bg-blue-600 transition-all duration-200 flex items-center justify-center space-x-1">
                    <i class="fas fa-bug text-xs"></i>
                    <span>Debug Image</span>
                </button>
                
                <button type="button" onclick="processStudentIDOCR()" 
                        id="manual-ocr-btn"
                        class="w-full px-4 py-2 bg-primary text-white font-semibold rounded-lg hover:bg-primary/90 transition-all duration-200 flex items-center justify-center space-x-2">
                    <i class="fas fa-robot text-sm"></i>
                    <span>Scan Again</span>
                </button>
                
                <button type="button" onclick="clearImage()" 
                        class="w-full px-4 py-2 bg-gray-500 text-white font-medium rounded-lg hover:bg-gray-600 transition-all duration-200 flex items-center justify-center space-x-2">
                    <i class="fas fa-redo text-sm"></i>
                    <span>Upload Different Image</span>
                </button>
            </div>
        `;
        
        // Now show the preview container
        const previewContainer = document.getElementById('image-preview');
        previewContainer.classList.remove('hidden');
        
        console.log('✅ Upload preview built dynamically and displayed');
        console.log('Preview image src length:', imageDataUrl.length);
        
        // Auto-start OCR processing after showing preview
        setTimeout(() => {
            processStudentIDOCR();
        }, 500);
    };
    reader.readAsDataURL(file);
    
    // Update verification method
    document.getElementById('verification-method').value = 'ocr_upload';
}

function clearImage() {
    currentImageBlob = null;
    
    const previewImage = document.getElementById('preview-image');
    // Clean up object URL to prevent memory leaks
    if (previewImage && previewImage.src && previewImage.src.startsWith('blob:')) {
        URL.revokeObjectURL(previewImage.src);
    }
    
    // Clear preview content
    const previewContent = document.getElementById('preview-content');
    if (previewContent) {
        previewContent.innerHTML = '<!-- Thumbnail will be inserted dynamically -->';
    }
    
    const imagePreview = document.getElementById('image-preview');
    imagePreview.classList.add('hidden');
    document.getElementById('student-id-upload').value = '';
    document.getElementById('verification-method').value = 'manual';
    
    // Reset OCR results
    document.getElementById('ocr-results-display').classList.add('hidden');
    document.getElementById('duplicate-student-alert').classList.add('hidden');
    
    // Reset extracted data
    extractedData = null;
    
    // Reset form button
    document.getElementById('student-id-setup-btn').disabled = true;
    
    console.log('✅ Image cleared, preview reset');
}

// OCR Processing
async function processStudentIDOCR() {
    if (!currentImageBlob) {
        window.Utils?.showToast('No image to process.', 'error');
        return;
    }
    
    // Update processing status
    updateProcessingStatus('🔍 Analyzing image with OCR engine...');
    
    // Show loading overlay
    showOCRLoadingOverlay();
    
    try {
        const formData = new FormData();
        formData.append('student_id_card', currentImageBlob, 'student_id_card.jpg');
        
        const response = await fetch(window.APP_CONFIG.baseUrl + '/api/profile/process-student-id-ocr', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': window.APP_CONFIG.csrfToken
            },
            body: formData
        });
        
        const result = await response.json();
        
        closeOCRLoadingOverlay();
        
        if (result.success && result.student_id_number) {
            // Store extracted data globally
            extractedData = result;
            
            // Update processing status
            updateProcessingStatus(
                `✅ OCR completed! Extracted ID: ${result.student_id_number} (${result.confidence}% confidence)`
            );
            
            // Update hidden fields
            document.getElementById('setup-student-id').value = result.student_id_number;
            
            // Display extracted information
            displayOCRResults(result);
            
            // Show success toast with extracted data
            window.Utils?.showToast(
                `✅ Student ID extracted: ${result.student_id_number} (${result.confidence}% confidence)`, 
                'success'
            );
            
            // Check for duplicate student ID
            await checkDuplicateStudentId(result.student_id_number);
            
            // Enable submit button if no duplicate
            const isDuplicate = !document.getElementById('duplicate-student-alert').classList.contains('hidden');
            document.getElementById('student-id-setup-btn').disabled = isDuplicate;
            
        } else {
            // Update processing status with error
            updateProcessingStatus('❌ OCR failed - Could not extract Student ID from image');
            
            // Log the result for debugging
            console.log('OCR Result:', result);
            
            // Check if it's a duplicate error with extracted ID
            if (result.is_duplicate && result.student_id_number) {
                console.log('Showing duplicate modal for ID:', result.student_id_number);
                // Show duplicate error modal with extracted ID and user info
                showDuplicateOCRModal(result.student_id_number, result.taken_by, result.error);
            } else {
                console.log('Showing general OCR error modal');
                // Show general OCR error modal
                showOCRResultModal(false, {
                    error: result.error || 'Could not extract Student ID from image. Please try again with a clearer photo.'
                });
            }
        }
        
    } catch (error) {
        console.error('OCR processing error:', error);
        closeOCRLoadingOverlay();
        updateProcessingStatus('❌ OCR processing failed - Network or server error');
        window.Utils?.showToast('OCR processing failed. Please try again.', 'error');
    }
}

// Display OCR results in the UI
function displayOCRResults(data) {
    const resultsDisplay = document.getElementById('ocr-results-display');
    const extractedIdElement = document.getElementById('extracted-student-id');
    const extractedNameElement = document.getElementById('extracted-student-name');
    const extractedNameContainer = document.getElementById('extracted-name-container');
    const confidenceBar = document.getElementById('confidence-bar');
    const confidenceText = document.getElementById('confidence-text');
    const rawOCRText = document.getElementById('raw-ocr-text');
    
    // Show results display
    resultsDisplay.classList.remove('hidden');
    
    // Display student ID
    extractedIdElement.textContent = data.student_id_number || 'Not detected';
    
    // Student name extraction removed - only extracting Student ID number
    
    // Display confidence score
    const confidence = data.confidence || 0;
    confidenceBar.style.width = confidence + '%';
    confidenceText.textContent = confidence + '%';
    
    // Change confidence bar color based on score
    if (confidence >= 80) {
        confidenceBar.className = 'bg-gradient-to-r from-green-500 to-green-600 h-full transition-all duration-500';
    } else if (confidence >= 60) {
        confidenceBar.className = 'bg-gradient-to-r from-yellow-500 to-yellow-600 h-full transition-all duration-500';
    } else {
        confidenceBar.className = 'bg-gradient-to-r from-red-500 to-red-600 h-full transition-all duration-500';
    }
    
    // Display raw OCR text
    if (data.raw_text) {
        rawOCRText.textContent = data.raw_text;
    } else {
        rawOCRText.textContent = 'No raw OCR text available';
    }
    
    // Scroll to results
    resultsDisplay.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

// Update processing status
function updateProcessingStatus(message) {
    const statusElement = document.getElementById('processing-status');
    if (statusElement) {
        statusElement.textContent = message;
    }
}
function toggleRawOCRText() {
    const content = document.getElementById('raw-ocr-content');
    const icon = document.getElementById('raw-ocr-toggle-icon');
    
    if (content.classList.contains('hidden')) {
        content.classList.remove('hidden');
        icon.classList.add('rotate-180');
    } else {
        content.classList.add('hidden');
        icon.classList.remove('rotate-180');
    }
}

// Check for duplicate Student ID
async function checkDuplicateStudentId(studentId) {
    const duplicateAlert = document.getElementById('duplicate-student-alert');
    const duplicatePhoto = document.getElementById('duplicate-student-photo');
    const duplicateName = document.getElementById('duplicate-student-name');
    const duplicateEmail = document.getElementById('duplicate-student-email');
    
    try {
        // Use student API endpoint instead of admin endpoint
        const response = await fetch(window.APP_CONFIG.baseUrl + '/api/profile/check-student-id', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': window.APP_CONFIG.csrfToken
            },
            body: JSON.stringify({
                student_id_number: studentId
            })
        });
        
        // Check if response is OK before parsing JSON
        if (!response.ok) {
            console.error('API Error:', response.status, response.statusText);
            duplicateAlert.classList.add('hidden');
            return true; // Allow submission on error
        }
        
        const result = await response.json();
        
        if (result.success && !result.available) {
            // Student ID is taken - show duplicate alert with user info
            duplicatePhoto.src = result.taken_by.photo || (window.APP_CONFIG.baseUrl + '/assets/images/default-avatar.png');
            duplicateName.textContent = result.taken_by.name || 'Unknown Student';
            duplicateEmail.textContent = result.taken_by.email || '';
            duplicateAlert.classList.remove('hidden');
            return false;
        } else {
            // Student ID is available
            duplicateAlert.classList.add('hidden');
            return true;
        }
    } catch (error) {
        console.error('Error checking duplicate:', error);
        duplicateAlert.classList.add('hidden');
        return true; // Allow submission on error
    }
}

// Full Screen Image Viewer
function viewFullScreenImage() {
    console.log('=== FULLSCREEN DEBUG ===');
    debugImageState();
    
    const preview = document.getElementById('preview-image');
    const fullScreen = document.getElementById('fullScreenImage');
    const modal = document.getElementById('fullScreenImageModal');
    
    console.log('Preview element:', preview);
    console.log('FullScreen element:', fullScreen);
    console.log('Modal element:', modal);
    console.log('Preview image src:', preview?.src);
    console.log('Preview src startsWith blob:', preview?.src?.startsWith('blob:'));
    console.log('Preview src startsWith data:', preview?.src?.startsWith('data:'));
    console.log('Current image blob exists:', !!currentImageBlob);
    
    if (preview && preview.src && preview.src !== window.location.href && preview.src !== '') {
        console.log('Using preview src for fullscreen');
        fullScreen.src = preview.src;
        
        // Add load event listener to verify the image loads
        fullScreen.onload = function() {
            console.log('✅ Full screen image loaded successfully');
        };
        fullScreen.onerror = function() {
            console.error('❌ Full screen image failed to load');
        };
        
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
        console.log('✅ Opened fullscreen with preview src');
    } else if (currentImageBlob) {
        console.log('Creating new object URL from blob');
        // If preview src is not set but we have the blob, create object URL
        const objectUrl = URL.createObjectURL(currentImageBlob);
        fullScreen.src = objectUrl;
        preview.src = objectUrl; // Also update preview
        
        // Add load event listener
        fullScreen.onload = function() {
            console.log('✅ Full screen image loaded from blob successfully');
        };
        fullScreen.onerror = function() {
            console.error('❌ Full screen image failed to load from blob');
        };
        
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
        console.log('✅ Opened fullscreen with blob URL:', objectUrl.substring(0, 50) + '...');
    } else {
        console.error('❌ No image available to view in full screen');
        console.error('Preview src:', preview?.src);
        console.error('Blob available:', !!currentImageBlob);
        window.Utils?.showToast('No image available to view', 'error');
    }
}

function closeFullScreenImage() {
    const modal = document.getElementById('fullScreenImageModal');
    const fullScreen = document.getElementById('fullScreenImage');
    
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.style.overflow = '';
    
    // Clean up object URLs to prevent memory leaks
    if (fullScreen.src && fullScreen.src.startsWith('blob:')) {
        URL.revokeObjectURL(fullScreen.src);
    }
}

// Show OCR loading overlay
function showOCRLoadingOverlay() {
    const overlay = document.createElement('div');
    overlay.id = 'ocrLoadingOverlay';
    overlay.className = 'fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-[1100]';
    overlay.innerHTML = `
        <div class="bg-white rounded-lg shadow-2xl p-8 max-w-md mx-4 text-center">
            <div class="mb-6">
                <div class="inline-block animate-spin rounded-full h-16 w-16 border-4 border-primary border-t-transparent"></div>
            </div>
            <h3 class="text-xl font-semibold text-gray-900 mb-2">Scanning Student ID Card</h3>
            <p class="text-gray-600 mb-4">Extracting information from your ID...</p>
            <div class="space-y-2 text-sm text-gray-500">
                <div class="flex items-center justify-center">
                    <i class="fas fa-upload text-primary mr-2"></i>
                    <span id="ocr-step-1" class="text-primary font-medium">✓ Image uploaded</span>
                </div>
                <div class="flex items-center justify-center">
                    <i class="fas fa-cloud text-gray-400 mr-2" id="ocr-step-2-icon"></i>
                    <span id="ocr-step-2" class="text-gray-400">Processing with OCR service...</span>
                </div>
                <div class="flex items-center justify-center">
                    <i class="fas fa-search text-gray-400 mr-2" id="ocr-step-3-icon"></i>
                    <span id="ocr-step-3" class="text-gray-400">Extracting Student ID number...</span>
                </div>
                <div class="flex items-center justify-center">
                    <i class="fas fa-check-circle text-gray-400 mr-2" id="ocr-step-4-icon"></i>
                    <span id="ocr-step-4" class="text-gray-400">Validating format...</span>
                </div>
            </div>
            <div class="mt-4 text-xs text-gray-400">
                <p>This may take 15-30 seconds. Please wait...</p>
            </div>
        </div>
    `;
    document.body.appendChild(overlay);
    
    // Simulate progress steps
    setTimeout(() => {
        const step2Icon = document.getElementById('ocr-step-2-icon');
        const step2Text = document.getElementById('ocr-step-2');
        if (step2Icon && step2Text) {
            step2Icon.className = 'fas fa-cloud text-primary mr-2';
            step2Text.className = 'text-primary font-medium';
            step2Text.textContent = '✓ Connected to OCR service';
        }
    }, 2000);
    
    setTimeout(() => {
        const step3Icon = document.getElementById('ocr-step-3-icon');
        const step3Text = document.getElementById('ocr-step-3');
        if (step3Icon && step3Text) {
            step3Icon.className = 'fas fa-search text-primary mr-2';
            step3Text.className = 'text-primary font-medium';
            step3Text.textContent = '✓ Analyzing image text...';
        }
    }, 5000);
    
    setTimeout(() => {
        const step4Icon = document.getElementById('ocr-step-4-icon');
        const step4Text = document.getElementById('ocr-step-4');
        if (step4Icon && step4Text) {
            step4Icon.className = 'fas fa-check-circle text-yellow-500 mr-2';
            step4Text.className = 'text-yellow-500 font-medium';
            step4Text.textContent = 'Finishing up...';
        }
    }, 12000);
}

function closeOCRLoadingOverlay() {
    const overlay = document.getElementById('ocrLoadingOverlay');
    if (overlay) {
        overlay.remove();
    }
}

// Show duplicate OCR error modal with user info
function showDuplicateOCRModal(extractedStudentId, takenByUser, errorMessage) {
    const modal = document.createElement('div');
    modal.id = 'duplicateOCRModal';
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[1100] p-4';
    
    modal.innerHTML = `
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
            <div class="p-6 border-b border-gray-200 bg-red-50">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-red-500 rounded-full flex items-center justify-center">
                        <i class="fas fa-exclamation-triangle text-white text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-xl font-bold text-gray-900">Student ID Already Registered</h3>
                        <p class="text-sm text-gray-600 mt-1">OCR extracted an ID that's already in use</p>
                    </div>
                </div>
            </div>
            
            <div class="p-6 space-y-4">
                <!-- Extracted Student ID Display -->
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <p class="text-sm font-medium text-blue-900 mb-2">
                        <i class="fas fa-id-card mr-2"></i>OCR Extracted Student ID:
                    </p>
                    <p class="text-2xl font-bold text-blue-800 font-mono text-center">${extractedStudentId}</p>
                </div>
                
                <!-- Duplicate User Info -->
                <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                    <p class="text-sm font-medium text-red-900 mb-3">
                        <i class="fas fa-user-times mr-2"></i>This Student ID is currently registered to:
                    </p>
                    <div class="flex items-center space-x-3">
                        <div class="w-12 h-12 rounded-full overflow-hidden border-2 border-red-300 flex-shrink-0">
                            <img src="${takenByUser?.photo || (window.APP_CONFIG.baseUrl + '/assets/images/default-avatar.png')}" 
                                 alt="Student Photo" class="w-full h-full object-cover">
                        </div>
                        <div class="flex-1">
                            <p class="font-semibold text-red-900">${takenByUser?.name || 'Unknown Student'}</p>
                            <p class="text-sm text-red-700">${takenByUser?.email || 'No email available'}</p>
                        </div>
                    </div>
                </div>
                
                <!-- Error Message -->
                <div class="bg-gray-50 border border-gray-200 rounded-lg p-4">
                    <p class="text-sm text-gray-800">${errorMessage}</p>
                </div>
                
                <!-- Action Instructions -->
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                    <p class="text-sm font-medium text-yellow-900 mb-2">
                        <i class="fas fa-info-circle mr-2"></i>What to do next:
                    </p>
                    <ul class="text-sm text-yellow-800 space-y-1 list-disc list-inside">
                        <li>If this is your ID, contact PAXS office to resolve the conflict</li>
                        <li>If this is not your ID, try scanning a different Student ID card</li>
                        <li>Make sure you're using your own CSPC Student ID</li>
                    </ul>
                </div>
            </div>
            
            <div class="p-6 border-t border-gray-200 flex gap-3">
                <button onclick="closeDuplicateOCRModal()" 
                        class="flex-1 px-6 py-3 bg-gray-500 text-white font-semibold rounded-lg hover:bg-gray-600 transition-colors">
                    <i class="fas fa-camera mr-2"></i>Try Different ID
                </button>
                <button onclick="closeDuplicateOCRModal()" 
                        class="flex-1 px-6 py-3 bg-primary text-white font-semibold rounded-lg hover:bg-primary/90 transition-colors">
                    <i class="fas fa-times mr-2"></i>Close
                </button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
}

function closeDuplicateOCRModal() {
    const modal = document.getElementById('duplicateOCRModal');
    if (modal) {
        modal.remove();
    }
    // Clear the image for retrying
    clearImage();
}

// Show OCR result modal
function showOCRResultModal(success, data) {
    const modal = document.createElement('div');
    modal.id = 'ocrResultModal';
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[1100] p-4';
    
    let modalContent = '';
    
    if (success) {
        modalContent = `
            <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
                <div class="p-6 border-b border-gray-200 bg-green-50">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-green-500 rounded-full flex items-center justify-center">
                            <i class="fas fa-check text-white text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-xl font-bold text-gray-900">Student ID Detected!</h3>
                            <p class="text-sm text-gray-600 mt-1">Successfully extracted information</p>
                        </div>
                    </div>
                </div>
                <div class="p-6 space-y-4">
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-sm font-medium text-gray-500 mb-1">Student ID Number</p>
                        <p class="text-2xl font-bold text-primary font-mono">${data.student_id_number}</p>
                    </div>
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <p class="text-sm text-blue-900">
                            <i class="fas fa-info-circle mr-2"></i>
                            Please verify the information before submitting.
                        </p>
                    </div>
                </div>
                <div class="p-6 border-t border-gray-200">
                    <button onclick="closeOCRResultModal()" class="w-full px-6 py-3 bg-primary text-white font-semibold rounded-lg hover:bg-primary/90 transition-colors">
                        Continue
                    </button>
                </div>
            </div>
        `;
    } else {
                        modalContent = `
            <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
                <div class="p-6 border-b border-gray-200 bg-red-50">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-red-500 rounded-full flex items-center justify-center">
                            <i class="fas fa-exclamation-triangle text-white text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-xl font-bold text-gray-900">OCR Scan Failed</h3>
                            <p class="text-sm text-gray-600 mt-1">Could not extract Student ID</p>
                        </div>
                    </div>
                </div>
                <div class="p-6 space-y-4">
                    <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                        <p class="text-sm text-red-900">${data.error}</p>
                    </div>
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                        <p class="text-sm font-medium text-yellow-900 mb-2">Tips for better scanning:</p>
                        <ul class="text-sm text-yellow-700 space-y-1 list-disc list-inside">
                            <li>Ensure good lighting</li>
                            <li>Keep the ID card flat and steady</li>
                            <li>Make sure all text is clearly visible</li>
                            <li>Try uploading a higher quality image</li>
                        </ul>
                    </div>
                </div>
                <div class="p-6 border-t border-gray-200 flex gap-3">
                    <button onclick="retryOCR()" class="flex-1 px-6 py-3 bg-gray-500 text-white font-semibold rounded-lg hover:bg-gray-600 transition-colors">
                        Try Again
                    </button>
                    <button onclick="closeOCRResultModal()" class="flex-1 px-6 py-3 bg-primary text-white font-semibold rounded-lg hover:bg-primary/90 transition-colors">
                        Close
                    </button>
                </div>
            </div>
        `;
    }
    
    modal.innerHTML = modalContent;
    document.body.appendChild(modal);
}

function closeOCRResultModal() {
    const modal = document.getElementById('ocrResultModal');
    if (modal) {
        modal.remove();
    }
}

function retryOCR() {
    closeOCRResultModal();
    clearImage();
}

// Modal control functions
function showStudentIdSetupModal() {
    console.log('🔧 [MODAL-DEBUG] === SHOWING STUDENT ID MODAL ===');
    console.log('🔧 [MODAL-DEBUG] Current URL:', window.location.href);
    console.log('🔧 [MODAL-DEBUG] APP_CONFIG:', window.APP_CONFIG);
    
    const modal = document.getElementById('student-id-setup-modal');
    console.log('🔧 [MODAL-DEBUG] Modal element found:', !!modal);
    
    if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
        
        const focusElement = document.getElementById('setup-student-id');
        console.log('🔧 [MODAL-DEBUG] Focus element found:', !!focusElement);
        if (focusElement) {
            focusElement.focus();
        }
        
        // Initialize modal
        initializeModal();
        console.log('🔧 [MODAL-DEBUG] Modal shown and initialized');
    } else {
        console.error('❌ [MODAL-DEBUG] Modal element not found!');
    }
}

function closeStudentIdSetupModal() {
    const modal = document.getElementById('student-id-setup-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.style.overflow = 'auto';
    
    // Reset form
    document.getElementById('student-id-setup-form').reset();
    document.getElementById('duplicate-student-alert').classList.add('hidden');
    document.getElementById('student-id-setup-btn').disabled = true;
    
    // Clear camera and image
    stopCamera();
    clearImage();
}

function showStudentIdHelp() {
    document.getElementById('student-id-help-modal').classList.remove('hidden');
}

function closeStudentIdHelp() {
    document.getElementById('student-id-help-modal').classList.add('hidden');
}

// Function to show duplicate student ID error modal
function showDuplicateStudentIdModal(message) {
    const duplicateModal = document.createElement('div');
    duplicateModal.id = 'duplicate-student-id-modal';
    duplicateModal.className = 'fixed inset-0 bg-black/50 backdrop-blur-sm z-[1001] flex items-center justify-center p-4';
    
    duplicateModal.innerHTML = `
        <div class="bg-white border border-stroke shadow-6 rounded-xl max-w-md w-full p-8">
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-meta-1/10 rounded-xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-meta-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"/>
                    </svg>
                </div>
                <h3 class="text-title-sm font-bold text-black mb-2">Duplicate Student ID</h3>
                <p class="text-bodydark text-sm mb-4">${message}</p>
            </div>
            
            <div class="bg-meta-1/10 border border-meta-1/20 rounded-xl p-4 mb-6">
                <div class="flex items-start space-x-3">
                    <div class="w-6 h-6 bg-meta-1 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                        <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="font-medium text-meta-1 text-sm mb-2">What to do next:</p>
                        <ul class="text-xs text-meta-1/80 space-y-1">
                            <li>• Visit the PAXS office during office hours</li>
                            <li>• Bring your official CSPC student documents</li>
                            <li>• Staff will verify and resolve the ID conflict</li>
                            <li>• You can continue using PRODAXSYS after resolution</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="flex justify-center">
                <button onclick="closeDuplicateModal()" 
                        class="px-8 py-3 bg-primary text-white font-semibold rounded-xl hover:bg-primary/90 transition-colors duration-200">
                    Try Different ID
                </button>
            </div>
        </div>
    `;
    
    document.body.appendChild(duplicateModal);
    
    // Close function
    window.closeDuplicateModal = function() {
        const modal = document.getElementById('duplicate-student-id-modal');
        if (modal) {
            modal.remove();
        }
        // Reset the student ID form
        document.getElementById('setup-student-id').value = '';
        document.getElementById('student-id-setup-btn').disabled = true;
    };
}

// Global functions
window.showStudentIdSetupModal = showStudentIdSetupModal;
window.closeStudentIdSetupModal = closeStudentIdSetupModal;
window.showStudentIdHelp = showStudentIdHelp;
window.closeStudentIdHelp = closeStudentIdHelp;
window.startCamera = startCamera;
window.stopCamera = stopCamera;
window.capturePhoto = capturePhoto;
window.handleFileUpload = handleFileUpload;
window.clearImage = clearImage;
window.processStudentIDOCR = processStudentIDOCR;
window.showOCRResultModal = showOCRResultModal;
window.closeOCRResultModal = closeOCRResultModal;
window.retryOCR = retryOCR;
window.debugImageState = debugImageState;
window.viewFullScreenImage = viewFullScreenImage;
window.closeFullScreenImage = closeFullScreenImage;
</script>
