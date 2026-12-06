// Camera CR Capture with Border Guide for Philippine Certificate of Registration
// CR documents typically have a portrait or landscape orientation (varies)
// Standard paper size ratio (similar to A4/Letter paper)

class CRCameraCapture {
    constructor(fileInputId, previewId) {
        this.fileInputId = fileInputId;
        this.previewId = previewId;
        this.stream = null;
        this.modalId = 'cr-camera-modal';
        this.orientation = 'landscape'; // Default orientation
    }

    async openCamera() {
        // Create modal with improved layout
        const modal = document.createElement('div');
        modal.id = this.modalId;
        modal.className = 'fixed inset-0 bg-black bg-opacity-90 flex items-center justify-center z-50 p-4';
        
        modal.innerHTML = `
            <div class="bg-white rounded-lg shadow-2xl max-w-4xl w-full mx-4 overflow-hidden">
                <!-- Header -->
                <div class="flex justify-between items-center p-4 bg-gradient-to-r from-green-600 to-green-700 text-white">
                    <div>
                        <h3 class="text-lg font-semibold flex items-center gap-2">
                            <i class="fas fa-file-alt"></i>
                            Scan Your Certificate of Registration (CR)
                        </h3>
                        <p class="text-green-100 text-xs mt-1">Align your CR document within the guide for best OCR results</p>
                    </div>
                    <button onclick="crCamera.closeCamera()" class="hover:bg-white hover:bg-opacity-20 rounded-full p-2 transition-colors">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>

                <!-- Camera View -->
                <div class="relative bg-black" style="height: 480px;">
                    <video id="cr-camera-video" autoplay playsinline class="w-full h-full object-cover"></video>
                    
                    <!-- CR Document Border Guide Overlay -->
                    <!-- CR is typically letter/A4 size paper, ratio approximately 1.414:1 (landscape) or 0.707:1 (portrait) -->
                    <div class="absolute inset-0 flex items-center justify-center pointer-events-none p-8">
                        <div id="cr-guide-frame" class="border-4 border-green-500 rounded-lg shadow-2xl transition-all duration-300" style="width: 85%; max-width: 550px; aspect-ratio: 1.414; background: rgba(255,255,255,0.05);">
                            <div class="absolute -top-8 left-1/2 transform -translate-x-1/2 bg-black bg-opacity-75 text-white px-4 py-1 rounded-full text-sm whitespace-nowrap">
                                <i class="fas fa-file-alt mr-2"></i>Fit your CR document inside the frame
                            </div>
                        </div>
                    </div>
                    
                    <!-- Corner Guides -->
                    <div class="absolute inset-0 flex items-center justify-center pointer-events-none p-8">
                        <div id="cr-corner-guides" style="width: 85%; max-width: 550px; aspect-ratio: 1.414; position: relative;" class="transition-all duration-300">
                            <!-- Top Left -->
                            <div class="absolute -top-1 -left-1 w-10 h-10 border-t-4 border-l-4 border-green-500 rounded-tl-lg"></div>
                            <!-- Top Right -->
                            <div class="absolute -top-1 -right-1 w-10 h-10 border-t-4 border-r-4 border-green-500 rounded-tr-lg"></div>
                            <!-- Bottom Left -->
                            <div class="absolute -bottom-1 -left-1 w-10 h-10 border-b-4 border-l-4 border-green-500 rounded-bl-lg"></div>
                            <!-- Bottom Right -->
                            <div class="absolute -bottom-1 -right-1 w-10 h-10 border-b-4 border-r-4 border-green-500 rounded-br-lg"></div>
                        </div>
                    </div>
                    
                    <!-- Scanning Animation Overlay -->
                    <div id="cr-scan-line" class="absolute left-0 right-0 h-1 bg-gradient-to-r from-transparent via-green-400 to-transparent opacity-0 transition-opacity pointer-events-none" style="top: 50%;"></div>
                    
                    <!-- Capture Flash -->
                    <div id="cr-capture-flash" class="absolute inset-0 bg-white opacity-0 pointer-events-none transition-opacity duration-150"></div>
                </div>

                <!-- Controls -->
                <div class="p-4 bg-gray-50 border-t border-gray-200">
                    <!-- Orientation Toggle -->
                    <div class="flex justify-center mb-4">
                        <div class="inline-flex rounded-lg border border-gray-300 bg-white p-1">
                            <button type="button" onclick="crCamera.setOrientation('landscape')" 
                                    id="cr-orientation-landscape"
                                    class="px-4 py-2 text-sm font-medium rounded-md transition-colors bg-green-500 text-white">
                                <i class="fas fa-crop-alt mr-1"></i> Landscape
                            </button>
                            <button type="button" onclick="crCamera.setOrientation('portrait')" 
                                    id="cr-orientation-portrait"
                                    class="px-4 py-2 text-sm font-medium rounded-md transition-colors text-gray-700 hover:bg-gray-100">
                                <i class="fas fa-mobile-alt mr-1"></i> Portrait
                            </button>
                        </div>
                    </div>

                    <!-- Tips -->
                    <div class="bg-green-50 border border-green-200 rounded-lg p-3 mb-4">
                        <div class="flex items-start">
                            <i class="fas fa-lightbulb text-green-600 mr-2 mt-1"></i>
                            <div class="text-xs text-green-900">
                                <p class="font-semibold mb-1">Tips for scanning your CR document:</p>
                                <ul class="space-y-0.5">
                                    <li>• Place your CR on a flat, dark surface for contrast</li>
                                    <li>• Ensure good lighting - avoid shadows and glare</li>
                                    <li>• Make sure the <strong>Plate Number</strong> and <strong>Vehicle Details</strong> are clearly visible</li>
                                    <li>• Keep the document flat to avoid warping</li>
                                    <li>• Toggle orientation if your CR is oriented differently</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex justify-between items-center gap-3">
                        <button type="button" onclick="crCamera.switchCamera()" 
                                class="flex flex-col items-center gap-1 px-4 py-2 text-gray-700 hover:bg-gray-200 rounded-lg transition-colors">
                            <i class="fas fa-sync-alt text-lg"></i>
                            <span class="text-xs font-medium">Switch Camera</span>
                        </button>
                        
                        <button type="button" onclick="crCamera.capturePhoto()" 
                                class="bg-green-600 hover:bg-green-700 text-white rounded-full px-8 py-4 shadow-lg transform hover:scale-105 transition-all flex items-center gap-2">
                            <i class="fas fa-camera text-xl"></i>
                            <span class="font-semibold text-lg">Capture CR</span>
                        </button>
                        
                        <button type="button" onclick="crCamera.closeCamera()" 
                                class="flex flex-col items-center gap-1 px-4 py-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors">
                            <i class="fas fa-times text-lg"></i>
                            <span class="text-xs font-medium">Cancel</span>
                        </button>
                    </div>
                </div>
            </div>
        `;

        document.body.appendChild(modal);
        this.setOrientation(this.orientation);

        // Initialize camera
        try {
            await this.startCamera();
            this.startScanAnimation();
        } catch (error) {
            console.error('CR Camera error:', error);
            this.showCameraError(error);
        }
    }

    setOrientation(orientation) {
        this.orientation = orientation;
        const guideFrame = document.getElementById('cr-guide-frame');
        const cornerGuides = document.getElementById('cr-corner-guides');
        const landscapeBtn = document.getElementById('cr-orientation-landscape');
        const portraitBtn = document.getElementById('cr-orientation-portrait');
        const video = document.getElementById('cr-camera-video');
        const ratio = orientation === 'landscape' ? 1.414 : 0.707;
        const width = Math.min(550, video.clientWidth * 0.85, video.clientHeight * 0.82 * ratio);
        for (const guide of [guideFrame, cornerGuides]) {
            guide.style.width = width + 'px';
            guide.style.height = width / ratio + 'px';
        }

        if (orientation === 'landscape') {
            // Landscape: wider than tall (A4/Letter ratio)
            guideFrame.style.aspectRatio = '1.414';
            cornerGuides.style.aspectRatio = '1.414';
            
            landscapeBtn.classList.add('bg-green-500', 'text-white');
            landscapeBtn.classList.remove('text-gray-700', 'hover:bg-gray-100');
            portraitBtn.classList.remove('bg-green-500', 'text-white');
            portraitBtn.classList.add('text-gray-700', 'hover:bg-gray-100');
        } else {
            // Portrait: taller than wide
            guideFrame.style.aspectRatio = '0.707';
            cornerGuides.style.aspectRatio = '0.707';
            
            portraitBtn.classList.add('bg-green-500', 'text-white');
            portraitBtn.classList.remove('text-gray-700', 'hover:bg-gray-100');
            landscapeBtn.classList.remove('bg-green-500', 'text-white');
            landscapeBtn.classList.add('text-gray-700', 'hover:bg-gray-100');
        }
    }

    startScanAnimation() {
        const scanLine = document.getElementById('cr-scan-line');
        if (!scanLine) return;

        // Add scanning animation styles
        const style = document.createElement('style');
        style.id = 'cr-scan-animation-style';
        style.textContent = `
            @keyframes crScanMove {
                0% { top: 15%; opacity: 0; }
                10% { opacity: 0.7; }
                90% { opacity: 0.7; }
                100% { top: 85%; opacity: 0; }
            }
            .cr-scanning {
                animation: crScanMove 2s ease-in-out infinite;
            }
        `;
        document.head.appendChild(style);

        scanLine.classList.add('cr-scanning');
        scanLine.style.opacity = '1';
    }

    async startCamera(facingMode = 'environment') {
        try {
            // Check if getUserMedia is supported
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                throw new Error('Camera API is not supported. This feature requires HTTPS or localhost connection.');
            }

            const constraints = {
                video: {
                    facingMode: facingMode,
                    width: { ideal: 1920 },
                    height: { ideal: 1080 }
                }
            };

            this.stream = await navigator.mediaDevices.getUserMedia(constraints);
            const video = document.getElementById('cr-camera-video');
            if (video) {
                video.srcObject = this.stream;
            }
        } catch (error) {
            // Provide more specific error messages
            if (error.name === 'NotAllowedError') {
                throw new Error('Camera access denied. Please allow camera permission in your browser settings.');
            } else if (error.name === 'NotFoundError') {
                throw new Error('No camera found on your device.');
            } else if (error.name === 'NotReadableError') {
                throw new Error('Camera is already in use by another application.');
            } else if (error.name === 'SecurityError') {
                throw new Error('Camera access blocked. This feature requires HTTPS connection on mobile devices.');
            } else {
                throw new Error('Cannot access camera: ' + error.message);
            }
        }
    }

    async switchCamera() {
        if (this.stream) {
            this.stream.getTracks().forEach(track => track.stop());
        }

        const video = document.getElementById('cr-camera-video');
        const currentFacingMode = this.stream?.getVideoTracks()[0]?.getSettings().facingMode || 'environment';
        const newFacingMode = currentFacingMode === 'environment' ? 'user' : 'environment';

        try {
            await this.startCamera(newFacingMode);
        } catch (error) {
            console.error('Switch camera error:', error);
            // Fallback to original if switch fails
            await this.startCamera(currentFacingMode);
        }
    }

    capturePhoto() {
        const video = document.getElementById('cr-camera-video');
        const canvas = DocumentCameraCrop.capture(video, document.getElementById('cr-guide-frame'));
        if (!canvas) return;

        // Show flash effect
        const flash = document.getElementById('cr-capture-flash');
        if (flash) {
            flash.style.opacity = '1';
            setTimeout(() => {
                flash.style.opacity = '0';
            }, 200);
        }

        // Convert to blob
        canvas.toBlob(blob => {
            if (blob) {
                // Create file from blob with timestamp
                const timestamp = new Date().toISOString().replace(/[:.]/g, '-');
                const file = new File([blob], `captured_cr_${timestamp}.jpg`, { type: 'image/jpeg' });
                
                // Set to file input
                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(file);
                const fileInput = document.getElementById(this.fileInputId);
                fileInput.files = dataTransfer.files;

                // Trigger change event to show preview and process OCR
                fileInput.dispatchEvent(new Event('change', { bubbles: true }));

                // Close camera
                this.closeCamera();

                // Show success toast
                this.showCaptureSuccess();
            }
        }, 'image/jpeg', 0.95);
    }

    showCaptureSuccess() {
        const toast = document.createElement('div');
        toast.className = 'fixed top-4 right-4 bg-green-500 text-white px-6 py-4 rounded-lg shadow-xl z-50 flex items-center gap-3 animate-fade-in';
        toast.innerHTML = `
            <i class="fas fa-check-circle text-xl"></i>
            <div>
                <p class="font-semibold">CR Document Captured!</p>
                <p class="text-sm text-green-100">Processing OCR to extract vehicle info...</p>
            </div>
        `;
        document.body.appendChild(toast);

        // Auto-remove after 3 seconds
        setTimeout(() => {
            toast.classList.add('opacity-0', 'transition-opacity', 'duration-300');
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    closeCamera() {
        if (this.stream) {
            this.stream.getTracks().forEach(track => track.stop());
            this.stream = null;
        }

        const modal = document.getElementById(this.modalId);
        if (modal) {
            modal.remove();
        }

        // Remove animation style
        const style = document.getElementById('cr-scan-animation-style');
        if (style) {
            style.remove();
        }
    }

    showCameraError(error) {
        const modal = document.getElementById(this.modalId);
        if (modal) {
            // Check if it's an HTTPS/secure context issue
            const isSecureContextIssue = error.message.includes('HTTPS') || error.message.includes('not supported');
            
            modal.innerHTML = `
                <div class="bg-white rounded-lg shadow-xl max-w-md mx-auto p-6">
                    <div class="flex items-center mb-4">
                        <i class="fas fa-exclamation-triangle text-red-500 text-2xl mr-3"></i>
                        <h3 class="text-lg font-semibold text-gray-900">Camera Access Error</h3>
                    </div>
                    <p class="text-gray-700 mb-4">${error.message}</p>
                    
                    ${isSecureContextIssue ? `
                        <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-4">
                            <p class="text-sm text-red-900 font-medium mb-2">🔒 HTTPS Required</p>
                            <p class="text-sm text-red-800 mb-2">Camera access requires a secure connection (HTTPS) on mobile devices and non-localhost domains.</p>
                            <p class="text-sm text-red-800 font-semibold">Please use the file upload option instead.</p>
                        </div>
                    ` : `
                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-4">
                            <p class="text-sm text-yellow-900 font-medium mb-2">Possible solutions:</p>
                            <ul class="text-sm text-yellow-800 list-disc list-inside space-y-1">
                                <li>Allow camera permission in your browser</li>
                                <li>Check if another app is using the camera</li>
                                <li>Try uploading a photo file instead</li>
                                <li>Restart your browser if the issue persists</li>
                            </ul>
                        </div>
                    `}
                    
                    <button onclick="crCamera.closeCamera()" 
                            class="w-full px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                        Close
                    </button>
                </div>
            `;
        }
    }
}

// Global instance
let crCamera = null;

// Initialize camera button functionality
function initCRCameraButton() {
    // Find the CR document upload section
    const crDocSection = document.querySelector('[for="cr_document"]')?.closest('div');
    if (crDocSection) {
        const uploadWrapper = crDocSection.querySelector('.file-upload-wrapper');
        if (uploadWrapper) {
            // Check if button already exists
            if (uploadWrapper.querySelector('.cr-camera-btn')) return;

            // Add camera button
            const cameraBtn = document.createElement('button');
            cameraBtn.type = 'button';
            cameraBtn.className = 'cr-camera-btn mt-2 w-full px-4 py-2 bg-green-500 text-white font-medium rounded-lg hover:bg-green-600 transition-colors flex items-center justify-center';
            cameraBtn.innerHTML = '<i class="fas fa-camera mr-2"></i>Scan CR with Camera';
            cameraBtn.onclick = () => {
                crCamera = new CRCameraCapture('cr_document', 'cr_document_preview');
                crCamera.openCamera();
            };
            
            uploadWrapper.appendChild(cameraBtn);
        }
    }
}

// Initialize on page load
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCRCameraButton);
} else {
    initCRCameraButton();
}
