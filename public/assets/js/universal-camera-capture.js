/**
 * Universal Camera Capture Component
 * Reusable camera capture for multiple document types
 * 
 * Supports: OR, CR, Valid ID, Student ID, Plate Photo
 */
class UniversalCameraCapture {
    constructor() {
        this.stream = null;
        this.facingMode = 'environment'; // Back camera default
        this.currentDocumentType = null;
        this.onCaptureCallback = null;
        
        // Document-specific configurations
        this.documentConfigs = {
            'or': {
                name: 'Official Receipt (OR)',
                aspectRatio: 1.414, // A4-like document
                borderColor: 'border-blue-500',
                tips: 'Ensure entire OR is visible and text is clear'
            },
            'cr': {
                name: 'Certificate of Registration (CR)',
                aspectRatio: 1.414, // A4-like document
                borderColor: 'border-green-500',
                tips: 'Ensure entire CR is visible and plate number is readable'
            },
            'id': {
                name: 'Valid ID (Driver\'s License)',
                aspectRatio: 1.586, // ID card ratio (85.6mm × 53.98mm)
                borderColor: 'border-yellow-500',
                tips: 'Align ID within the border and ensure all text is clear'
            },
            'student_id': {
                name: 'Student ID',
                aspectRatio: 1.586, // ID card ratio
                borderColor: 'border-purple-500',
                tips: 'Ensure your name and photo are clearly visible'
            },
            'plate': {
                name: 'Plate Number',
                aspectRatio: 2.5, // License plate ratio (roughly)
                borderColor: 'border-red-500',
                tips: 'Get close enough to read all characters clearly'
            }
        };
    }

    /**
     * Open camera modal for specific document type
     * @param {string} documentType - 'or', 'cr', 'id', 'student_id', 'plate'
     * @param {function} onCapture - Callback function(blob, documentType)
     */
    openCamera(documentType, onCapture) {
        this.currentDocumentType = documentType;
        this.onCaptureCallback = onCapture;
        
        const config = this.documentConfigs[documentType];
        if (!config) {
            console.error('[CAMERA] Invalid document type:', documentType);
            return;
        }

        // Create modal HTML with better layout
        const modalHTML = `
            <div id="universalCameraModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-90">
                <div class="bg-white rounded-lg shadow-2xl max-w-4xl w-full mx-4 overflow-hidden">
                    <!-- Header -->
                    <div class="flex justify-between items-center p-4 bg-gradient-to-r from-blue-600 to-blue-700 text-white">
                        <div>
                            <h3 class="text-lg font-semibold flex items-center gap-2">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                          d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                                </svg>
                                Scan ${config.name}
                            </h3>
                            <p class="text-blue-100 text-xs mt-1">${config.tips}</p>
                        </div>
                        <button id="closeCameraBtn" class="hover:bg-white hover:bg-opacity-20 rounded-full p-2 transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- Camera Container with Better Aspect Ratio -->
                    <div class="relative bg-black" style="height: 480px;">
                        <video id="universalCameraVideo" autoplay playsinline class="w-full h-full object-cover"></video>
                        
                        <!-- Border Guide Overlay with Better Sizing -->
                        <div class="absolute inset-0 flex items-center justify-center pointer-events-none p-8">
                            <div id="documentBorder" class="border-4 ${config.borderColor} rounded-lg shadow-2xl" 
                                 style="width: 90%; max-width: 500px; aspect-ratio: ${config.aspectRatio}; background: rgba(255,255,255,0.05);">
                                <div class="absolute -top-8 left-1/2 transform -translate-x-1/2 bg-black bg-opacity-75 text-white px-4 py-1 rounded-full text-sm whitespace-nowrap">
                                    Fit document within frame
                                </div>
                            </div>
                        </div>

                        <!-- Corner Guides -->
                        <div class="absolute inset-0 flex items-center justify-center pointer-events-none p-8">
                            <div style="width: 90%; max-width: 500px; aspect-ratio: ${config.aspectRatio}; position: relative;">
                                <!-- Top Left -->
                                <div class="absolute -top-1 -left-1 w-8 h-8 border-t-4 border-l-4 ${config.borderColor} rounded-tl-lg"></div>
                                <!-- Top Right -->
                                <div class="absolute -top-1 -right-1 w-8 h-8 border-t-4 border-r-4 ${config.borderColor} rounded-tr-lg"></div>
                                <!-- Bottom Left -->
                                <div class="absolute -bottom-1 -left-1 w-8 h-8 border-b-4 border-l-4 ${config.borderColor} rounded-bl-lg"></div>
                                <!-- Bottom Right -->
                                <div class="absolute -bottom-1 -right-1 w-8 h-8 border-b-4 border-r-4 ${config.borderColor} rounded-br-lg"></div>
                            </div>
                        </div>

                        <!-- Flash Effect -->
                        <div id="flashEffect" class="absolute inset-0 bg-white opacity-0 pointer-events-none transition-opacity duration-150"></div>
                    </div>

                    <!-- Controls with Better Spacing -->
                    <div class="flex justify-between items-center p-4 bg-gray-50 border-t border-gray-200">
                        <button id="switchCameraBtn" class="flex flex-col items-center gap-1 px-4 py-2 text-gray-700 hover:bg-gray-200 rounded-lg transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                      d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                            </svg>
                            <span class="text-xs font-medium">Switch Camera</span>
                        </button>
                        
                        <button id="capturePhotoBtn" 
                                class="bg-blue-600 hover:bg-blue-700 text-white rounded-full p-5 shadow-lg transform hover:scale-105 transition-all flex items-center gap-2">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                      d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                      d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            <span class="font-semibold">Capture</span>
                        </button>
                        
                        <button id="closeCameraBtnBottom" class="flex flex-col items-center gap-1 px-4 py-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                            <span class="text-xs font-medium">Cancel</span>
                        </button>
                    </div>
                </div>
            </div>
        `;

        // Append modal to body
        document.body.insertAdjacentHTML('beforeend', modalHTML);

        // Attach event listeners
        document.getElementById('closeCameraBtn').addEventListener('click', () => this.closeCamera());
        document.getElementById('closeCameraBtnBottom').addEventListener('click', () => this.closeCamera());
        document.getElementById('switchCameraBtn').addEventListener('click', () => this.switchCamera());
        document.getElementById('capturePhotoBtn').addEventListener('click', () => this.capturePhoto());

        // Start camera
        this.startCamera(this.facingMode);
    }

    /**
     * Start camera stream
     */
    async startCamera(facingMode) {
        try {
            const constraints = {
                video: {
                    facingMode: facingMode,
                    width: { ideal: 1920 },
                    height: { ideal: 1080 }
                },
                audio: false
            };

            this.stream = await navigator.mediaDevices.getUserMedia(constraints);
            const video = document.getElementById('universalCameraVideo');
            if (video) {
                video.srcObject = this.stream;
            }

            console.log('[CAMERA] Stream started for', this.currentDocumentType);
        } catch (error) {
            console.error('[CAMERA] Error accessing camera:', error);
            this.showCameraError('Unable to access camera. Please check permissions.');
            this.closeCamera();
        }
    }

    /**
     * Show camera error modal
     */
    showCameraError(message) {
        const errorModal = document.createElement('div');
        errorModal.id = 'cameraErrorModal';
        errorModal.className = 'fixed inset-0 z-[60] flex items-center justify-center bg-black bg-opacity-50';
        errorModal.innerHTML = `
            <div class="bg-white rounded-lg shadow-xl max-w-sm w-full mx-4 p-6 transform transition-all">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center">
                        <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900">Camera Error</h3>
                </div>
                <p class="text-gray-600 mb-6">${message}</p>
                <button onclick="document.getElementById('cameraErrorModal').remove()" 
                        class="w-full px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors font-medium">
                    OK
                </button>
            </div>
        `;
        document.body.appendChild(errorModal);
    }

    /**
     * Switch between front and back camera
     */
    switchCamera() {
        this.facingMode = this.facingMode === 'environment' ? 'user' : 'environment';
        
        // Stop current stream
        if (this.stream) {
            this.stream.getTracks().forEach(track => track.stop());
        }

        // Start new stream with different camera
        this.startCamera(this.facingMode);
    }

    /**
     * Capture photo from video stream
     */
    capturePhoto() {
        const video = document.getElementById('universalCameraVideo');
        if (!video) return;

        // Create canvas
        const canvas = document.createElement('canvas');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        
        const context = canvas.getContext('2d');
        context.drawImage(video, 0, 0, canvas.width, canvas.height);

        // Flash effect
        const flash = document.getElementById('flashEffect');
        if (flash) {
            flash.style.opacity = '1';
            setTimeout(() => {
                flash.style.opacity = '0';
            }, 200);
        }

        // Convert to blob
        canvas.toBlob((blob) => {
            if (blob && this.onCaptureCallback) {
                console.log('[CAMERA] Photo captured for', this.currentDocumentType);
                this.onCaptureCallback(blob, this.currentDocumentType);
            }
            this.closeCamera();
        }, 'image/jpeg', 0.95);
    }

    /**
     * Close camera and cleanup
     */
    closeCamera() {
        // Stop stream
        if (this.stream) {
            this.stream.getTracks().forEach(track => track.stop());
            this.stream = null;
        }

        // Remove modal
        const modal = document.getElementById('universalCameraModal');
        if (modal) {
            modal.remove();
        }

        console.log('[CAMERA] Closed');
    }
}

// Global instance
window.universalCamera = new UniversalCameraCapture();

/**
 * Helper function to attach camera button to any file input
 * @param {string} inputId - ID of file input element
 * @param {string} documentType - Document type ('or', 'cr', 'id', 'student_id', 'plate')
 * @param {function} onCaptureCallback - Optional callback after capture
 */
function attachCameraButton(inputId, documentType, onCaptureCallback = null) {
    const input = document.getElementById(inputId);
    if (!input) {
        console.error('[CAMERA-ATTACH] Input not found:', inputId);
        return;
    }

    // Find the input's parent container
    const inputContainer = input.closest('.mb-4, .mb-6, .space-y-4, div');
    
    // Create wrapper for input and button if not exists
    let buttonWrapper = input.nextElementSibling;
    if (!buttonWrapper || !buttonWrapper.classList.contains('inline-flex')) {
        buttonWrapper = document.createElement('div');
        buttonWrapper.className = 'inline-flex items-center gap-2 mt-2';
        input.parentNode.insertBefore(buttonWrapper, input.nextSibling);
    }

    // Create camera button with icon and text
    const cameraBtn = document.createElement('button');
    cameraBtn.type = 'button';
    cameraBtn.className = 'px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-all inline-flex items-center gap-2 shadow-sm hover:shadow-md transform hover:scale-105';
    cameraBtn.innerHTML = `
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                  d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                  d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
        </svg>
        <span class="font-medium">Scan with Camera</span>
    `;

    // Add button to wrapper
    buttonWrapper.appendChild(cameraBtn);

    // Attach click handler
    cameraBtn.addEventListener('click', () => {
        window.universalCamera.openCamera(documentType, (blob, docType) => {
            // Create File object from blob
            const file = new File([blob], `${docType}_${Date.now()}.jpg`, { type: 'image/jpeg' });
            
            // Create DataTransfer to set file on input
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(file);
            input.files = dataTransfer.files;

            // Trigger change event
            input.dispatchEvent(new Event('change', { bubbles: true }));

            // Call custom callback if provided
            if (onCaptureCallback) {
                onCaptureCallback(file, docType);
            }

            console.log('[CAMERA-ATTACH] File set to input:', inputId);
        });
    });

    console.log('[CAMERA-ATTACH] Camera button attached to', inputId);
}
