<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Print Preview' ?> - PRODAXSYS</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <!-- Custom Print Preview Styles -->
    <style>
        /* Print Preview Specific Styles */
        .preview-container {
            min-height: 100vh;
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
        }
        
        .preview-toolbar {
            background: linear-gradient(135deg, #1f2937 0%, #374151 100%);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            border-bottom: 2px solid #4f46e5;
        }
        
        .preview-document {
            background: white;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            transform: scale(0.9);
            transition: transform 0.3s ease;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .preview-document.zoom-100 { transform: scale(1); }
        .preview-document.zoom-75 { transform: scale(0.75); }
        .preview-document.zoom-50 { transform: scale(0.5); }
        
        .action-btn {
            transition: all 0.3s ease;
            transform: translateY(0);
        }
        
        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }
        
        .preview-loading {
            backdrop-filter: blur(4px);
            background: rgba(255, 255, 255, 0.8);
        }
        
        /* Animation for smooth transitions */
        .fade-in {
            animation: fadeIn 0.5s ease-in-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Print-specific styles */
        @media print {
            .no-print { display: none !important; }
            .preview-document { 
                transform: none !important; 
                box-shadow: none !important;
                border-radius: 0 !important;
            }
            body { margin: 0; padding: 0; }
        }
    </style>
</head>
<body class="bg-gray-100">
    <div class="preview-container">
        <!-- Preview Toolbar -->
        <div class="preview-toolbar no-print sticky top-0 z-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between h-16">
                    <!-- Left: Title and Info -->
                    <div class="flex items-center space-x-4">
                        <div class="flex items-center space-x-2">
                            <i class="fas fa-eye text-blue-400 text-xl"></i>
                            <h1 class="text-xl font-bold text-white"><?= $title ?? 'Print Preview' ?></h1>
                        </div>
                        <div class="hidden md:block text-sm text-gray-300">
                            <i class="fas fa-info-circle mr-1"></i>
                            Preview your document before printing or downloading
                        </div>
                    </div>
                    
                    <!-- Right: Zoom and Actions -->
                    <div class="flex items-center space-x-4">
                        <!-- Zoom Controls -->
                        <div class="hidden sm:flex items-center space-x-2 bg-gray-700 rounded-lg px-3 py-2">
                            <label class="text-sm text-gray-300">Zoom:</label>
                            <select id="zoom-select" class="bg-gray-600 text-white text-sm rounded px-2 py-1 border-none focus:ring-2 focus:ring-blue-500">
                                <option value="50">50%</option>
                                <option value="75">75%</option>
                                <option value="90" selected>90%</option>
                                <option value="100">100%</option>
                            </select>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="flex items-center space-x-3">
                            <?php if ($options['showCancelButton'] ?? true): ?>
                            <button onclick="cancelPreview()" 
                                    class="action-btn bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg font-medium flex items-center space-x-2">
                                <i class="fas fa-times"></i>
                                <span class="hidden sm:inline">Cancel</span>
                            </button>
                            <?php endif; ?>
                            
                            <?php if ($options['showPDFButton'] ?? true): ?>
                            <button onclick="downloadPDF()" 
                                    class="action-btn bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg font-medium flex items-center space-x-2">
                                <i class="fas fa-file-pdf"></i>
                                <span class="hidden sm:inline">Download PDF</span>
                            </button>
                            <?php endif; ?>
                            
                            <?php if ($options['showPrintButton'] ?? true): ?>
                            <button onclick="printDocument()" 
                                    class="action-btn bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium flex items-center space-x-2">
                                <i class="fas fa-print"></i>
                                <span class="hidden sm:inline">Print</span>
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Preview Content -->
        <div class="py-8">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Document Preview -->
                <div id="preview-document" class="preview-document fade-in mx-auto" style="width: <?= $options['paperSize'] === 'A4' ? '210mm' : '8.5in' ?>;">
                    <?= $this->renderSection('preview_content') ?>
                </div>
                
                <!-- Preview Info -->
                <div class="no-print mt-8 text-center">
                    <div class="bg-white rounded-lg shadow-md p-6 max-w-2xl mx-auto">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">
                            <i class="fas fa-info-circle text-blue-500 mr-2"></i>
                            Preview Information
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                            <div class="bg-gray-50 rounded-lg p-3">
                                <div class="font-medium text-gray-600">Document Type</div>
                                <div class="text-gray-800"><?= ucwords(str_replace('_', ' ', $type ?? 'Document')) ?></div>
                            </div>
                            <div class="bg-gray-50 rounded-lg p-3">
                                <div class="font-medium text-gray-600">Paper Size</div>
                                <div class="text-gray-800"><?= $options['paperSize'] ?? 'A4' ?></div>
                            </div>
                            <div class="bg-gray-50 rounded-lg p-3">
                                <div class="font-medium text-gray-600">Orientation</div>
                                <div class="text-gray-800"><?= ucfirst($options['orientation'] ?? 'Portrait') ?></div>
                            </div>
                        </div>
                        <div class="mt-4 text-xs text-gray-500">
                            <i class="fas fa-clock mr-1"></i>
                            Preview generated on <?= date('F j, Y \a\t g:i A') ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Loading Overlay -->
    <div id="loading-overlay" class="hidden fixed inset-0 preview-loading z-50 flex items-center justify-center">
        <div class="bg-white rounded-lg shadow-2xl p-8 max-w-sm mx-4 text-center">
            <div class="animate-spin w-12 h-12 border-4 border-blue-500 border-t-transparent rounded-full mx-auto mb-4"></div>
            <h3 class="text-lg font-semibold text-gray-800 mb-2">Processing...</h3>
            <p class="text-gray-600" id="loading-message">Please wait while we process your request</p>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script>
        // Global variables
        const previewId = '<?= $preview_id ?? '' ?>';
        const baseUrl = '<?= base_url() ?>';
        
        // Initialize preview
        document.addEventListener('DOMContentLoaded', function() {
            console.log('🖨️ Print Preview initialized');
            setupZoomControls();
            setupKeyboardShortcuts();
        });
        
        // Zoom controls
        function setupZoomControls() {
            const zoomSelect = document.getElementById('zoom-select');
            const previewDoc = document.getElementById('preview-document');
            
            zoomSelect.addEventListener('change', function() {
                const zoomLevel = this.value;
                previewDoc.className = previewDoc.className.replace(/zoom-\d+/g, '');
                previewDoc.classList.add('zoom-' + zoomLevel);
            });
        }
        
        // Keyboard shortcuts
        function setupKeyboardShortcuts() {
            document.addEventListener('keydown', function(e) {
                if (e.ctrlKey && e.key === 'p') {
                    e.preventDefault();
                    printDocument();
                }
                if (e.key === 'Escape') {
                    cancelPreview();
                }
                if (e.ctrlKey && e.key === 's') {
                    e.preventDefault();
                    downloadPDF();
                }
            });
        }
        
        // Show loading overlay
        function showLoading(message = 'Processing...') {
            document.getElementById('loading-message').textContent = message;
            document.getElementById('loading-overlay').classList.remove('hidden');
        }
        
        // Hide loading overlay
        function hideLoading() {
            document.getElementById('loading-overlay').classList.add('hidden');
        }
        
        // Print document
        async function printDocument() {
            try {
                showLoading('Preparing document for printing...');
                
                const response = await fetch(`${baseUrl}/print/preview/action/print/${previewId}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Create a new window with the printable content
                    const printWindow = window.open('', '_blank');
                    printWindow.document.write(result.content);
                    printWindow.document.close();
                    
                    // Wait for content to load, then print
                    printWindow.onload = function() {
                        setTimeout(() => {
                            printWindow.print();
                            printWindow.close();
                        }, 500);
                    };
                    
                    hideLoading();
                    showMessage('Document sent to printer successfully!', 'success');
                } else {
                    throw new Error(result.message || 'Print preparation failed');
                }
            } catch (error) {
                hideLoading();
                showMessage('Print failed: ' + error.message, 'error');
                console.error('Print error:', error);
            }
        }
        
        // Download PDF
        async function downloadPDF() {
            try {
                showLoading('Generating PDF document...');
                
                // Create a temporary form to submit the PDF download request
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `${baseUrl}/print/preview/action/pdf/${previewId}`;
                form.style.display = 'none';
                
                // Add CSRF token if available
                const csrfToken = document.querySelector('meta[name="csrf-token"]');
                if (csrfToken) {
                    const csrfInput = document.createElement('input');
                    csrfInput.type = 'hidden';
                    csrfInput.name = 'csrf_token';
                    csrfInput.value = csrfToken.getAttribute('content');
                    form.appendChild(csrfInput);
                }
                
                document.body.appendChild(form);
                form.submit();
                document.body.removeChild(form);
                
                hideLoading();
                showMessage('PDF download started!', 'success');
            } catch (error) {
                hideLoading();
                showMessage('PDF generation failed: ' + error.message, 'error');
                console.error('PDF error:', error);
            }
        }
        
        // Cancel preview
        async function cancelPreview() {
            try {
                // Clean up preview data
                await fetch(`${baseUrl}/print/preview/action/cancel/${previewId}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                
                // Close window or go back
                if (window.opener) {
                    window.close();
                } else {
                    window.history.back();
                }
            } catch (error) {
                console.error('Cancel error:', error);
                // Still try to go back even if cleanup fails
                if (window.opener) {
                    window.close();
                } else {
                    window.history.back();
                }
            }
        }
        
        // Show message
        function showMessage(message, type = 'info') {
            const messageDiv = document.createElement('div');
            messageDiv.className = `fixed top-4 right-4 z-50 px-6 py-3 rounded-lg shadow-lg text-white font-medium ${
                type === 'success' ? 'bg-green-500' : 
                type === 'error' ? 'bg-red-500' : 
                'bg-blue-500'
            }`;
            messageDiv.textContent = message;
            
            document.body.appendChild(messageDiv);
            
            setTimeout(() => {
                messageDiv.remove();
            }, 5000);
        }
        
        // Prevent accidental page refresh
        window.addEventListener('beforeunload', function(e) {
            const message = 'Are you sure you want to leave? Your preview will be lost.';
            e.returnValue = message;
            return message;
        });
        
        console.log('📄 Print Preview System loaded successfully');
    </script>
</body>
</html>