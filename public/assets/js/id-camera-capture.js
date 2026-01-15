// Camera ID Capture with Border Guide for Philippine Driver's License
// Standard ID dimensions: 85.6mm × 53.98mm (3.375" × 2.125")

class IDCameraCapture {
    constructor(fileInputId, previewId) {
        this.fileInputId = fileInputId;
        this.previewId = previewId;
        this.stream = null;
        this.modalId = 'id-camera-modal';
    }

    async openCamera() {
        // Create modal with improved layout
        const modal = document.createElement('div');
        modal.id = this.modalId;
        modal.className = 'fixed inset-0 bg-black bg-opacity-90 flex items-center justify-center z-50 p-4';
        
        modal.innerHTML = `
            <div class="bg-white rounded-lg shadow-2xl max-w-4xl w-full mx-4 overflow-hidden">
                <!-- Header -->
                <div class="flex justify-between items-center p-4 bg-gradient-to-r from-blue-600 to-blue-700 text-white">
                    <div>
                        <h3 class="text-lg font-semibold flex items-center gap-2">
                            <i class="fas fa-id-card"></i>
                            Scan Your Driver's License
                        </h3>
                        <p class="text-blue-100 text-xs mt-1">Align your ID within the guide for best results</p>
                    </div>
                    <button onclick="idCamera.closeCamera()" class="hover:bg-white hover:bg-opacity-20 rounded-full p-2 transition-colors">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>

                <!-- Camera View -->
                <div class="relative bg-black" style="height: 480px;">
                    <video id="camera-video" autoplay playsinline class="w-full h-full object-cover"></video>
                    
                    <!-- ID Border Guide Overlay (85.6mm × 53.98mm ratio = 1.586:1) -->
                    <div class="absolute inset-0 flex items-center justify-center pointer-events-none p-8">
                        <div class="border-4 border-green-500 rounded-lg shadow-2xl" style="width: 90%; max-width: 500px; aspect-ratio: 1.586; background: rgba(255,255,255,0.05);">
                            <div class="absolute -top-8 left-1/2 transform -translate-x-1/2 bg-black bg-opacity-75 text-white px-4 py-1 rounded-full text-sm whitespace-nowrap">
                                <i class="fas fa-id-card mr-2"></i>Fit your Driver's License inside the frame
                            </div>
                        </div>
                    </div>
                    
                    <!-- Corner Guides -->
                    <div class="absolute inset-0 flex items-center justify-center pointer-events-none p-8">
                        <div style="width: 90%; max-width: 500px; aspect-ratio: 1.586; position: relative;">
                            <!-- Top Left -->
                            <div class="absolute -top-1 -left-1 w-8 h-8 border-t-4 border-l-4 border-green-500 rounded-tl-lg"></div>
                            <!-- Top Right -->
                            <div class="absolute -top-1 -right-1 w-8 h-8 border-t-4 border-r-4 border-green-500 rounded-tr-lg"></div>
                            <!-- Bottom Left -->
                            <div class="absolute -bottom-1 -left-1 w-8 h-8 border-b-4 border-l-4 border-green-500 rounded-bl-lg"></div>
                            <!-- Bottom Right -->
                            <div class="absolute -bottom-1 -right-1 w-8 h-8 border-b-4 border-r-4 border-green-500 rounded-br-lg"></div>
                        </div>
                    </div>
                    
                    <!-- Capture Flash -->
                    <div id="capture-flash" class="absolute inset-0 bg-white opacity-0 pointer-events-none transition-opacity duration-150"></div>
                </div>

                <!-- Controls -->
                <div class="p-4 bg-gray-50 border-t border-gray-200">
                    <!-- Tips -->
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-3 mb-4">
                        <div class="flex items-start">
                            <i class="fas fa-lightbulb text-blue-600 mr-2 mt-1"></i>
                            <div class="text-xs text-blue-900">
                                <p class="font-semibold mb-1">Tips for best results:</p>
                                <ul class="space-y-0.5">
                                    <li>• Ensure good lighting - avoid shadows and glare</li>
                                    <li>• Hold your ID flat and parallel to the camera</li>
                                    <li>• Make sure all text is clearly visible</li>
                                    <li>• Center your ID within the green frame</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex justify-between items-center gap-3">
                        <button type="button" onclick="idCamera.switchCamera()" 
                                class="flex flex-col items-center gap-1 px-4 py-2 text-gray-700 hover:bg-gray-200 rounded-lg transition-colors">
                            <i class="fas fa-sync-alt text-lg"></i>
                            <span class="text-xs font-medium">Switch Camera</span>
                        </button>
                        
                        <button type="button" onclick="idCamera.capturePhoto()" 
                                class="bg-blue-600 hover:bg-blue-700 text-white rounded-full px-8 py-4 shadow-lg transform hover:scale-105 transition-all flex items-center gap-2">
                            <i class="fas fa-camera text-xl"></i>
                            <span class="font-semibold text-lg">Capture</span>
                        </button>
                        
                        <button type="button" onclick="idCamera.closeCamera()" 
                                class="flex flex-col items-center gap-1 px-4 py-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors">
                            <i class="fas fa-times text-lg"></i>
                            <span class="text-xs font-medium">Cancel</span>
                        </button>
                    </div>
                </div>
            </div>
        `;

        document.body.appendChild(modal);

        // Initialize camera
        try {
            await this.startCamera();
        } catch (error) {
            console.error('Camera error:', error);
            this.showCameraError(error);
        }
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
            const video = document.getElementById('camera-video');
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

        const video = document.getElementById('camera-video');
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
        const video = document.getElementById('camera-video');
        const canvas = document.createElement('canvas');
        
        // Set canvas size to match video
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        
        const context = canvas.getContext('2d');
        context.drawImage(video, 0, 0);

        // Show flash effect
        const flash = document.getElementById('capture-flash');
        if (flash) {
            flash.style.opacity = '1';
            setTimeout(() => {
                flash.style.opacity = '0';
            }, 200);
        }

        // Convert to blob
        canvas.toBlob(blob => {
            if (blob) {
                // Create file from blob
                const file = new File([blob], 'captured_id.jpg', { type: 'image/jpeg' });
                
                // Set to file input
                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(file);
                const fileInput = document.getElementById(this.fileInputId);
                fileInput.files = dataTransfer.files;

                // Trigger change event to show preview and process OCR
                fileInput.dispatchEvent(new Event('change', { bubbles: true }));

                // Close camera
                this.closeCamera();
            }
        }, 'image/jpeg', 0.95);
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
                    
                    <button onclick="idCamera.closeCamera()" 
                            class="w-full px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors">
                        Close
                    </button>
                </div>
            `;
        }
    }
}

// Global instance
let idCamera = null;

// Initialize camera button functionality
function initIDCameraButton() {
    // Find the ID document upload section
    const idDocSection = document.querySelector('[for="id_document"]')?.closest('div');
    if (idDocSection) {
        const uploadWrapper = idDocSection.querySelector('.file-upload-wrapper');
        if (uploadWrapper) {
            // Add camera button
            const cameraBtn = document.createElement('button');
            cameraBtn.type = 'button';
            cameraBtn.className = 'mt-2 w-full px-4 py-2 bg-blue-500 text-white font-medium rounded-lg hover:bg-blue-600 transition-colors flex items-center justify-center';
            cameraBtn.innerHTML = '<i class="fas fa-camera mr-2"></i>Scan with Camera';
            cameraBtn.onclick = () => {
                idCamera = new IDCameraCapture('id_document', 'id_document_preview');
                idCamera.openCamera();
            };
            
            uploadWrapper.appendChild(cameraBtn);
        }
    }
}

// Initialize on page load
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initIDCameraButton);
} else {
    initIDCameraButton();
}
