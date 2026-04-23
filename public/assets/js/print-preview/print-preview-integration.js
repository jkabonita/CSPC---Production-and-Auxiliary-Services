/**
 * Print Preview Integration System
 * Universal JavaScript utility for integrating print preview functionality
 * across the PRODAXSYS application
 */

class PrintPreviewIntegration {
    constructor() {
        this.baseUrl = this.getBaseUrl();
        this.initializeEventListeners();
        console.log('🖨️ Print Preview Integration initialized');
    }
    
    /**
     * Get the base URL of the application
     */
    getBaseUrl() {
        const metaBaseUrl = document.querySelector('meta[name="base-url"]');
        if (metaBaseUrl) {
            return metaBaseUrl.getAttribute('content');
        }
        
        // Fallback: construct from current location
        const protocol = window.location.protocol;
        const host = window.location.host;
        const pathParts = window.location.pathname.split('/');
        
        // Remove the last part if it looks like a file
        if (pathParts[pathParts.length - 1].includes('.') || pathParts[pathParts.length - 1] === '') {
            pathParts.pop();
        }
        
        return `${protocol}//${host}${pathParts.join('/')}/`;
    }
    
    /**
     * Initialize event listeners for print preview
     */
    initializeEventListeners() {
        // Listen for print preview button clicks
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-print-preview]') || e.target.closest('[data-print-preview]')) {
                e.preventDefault();
                const button = e.target.matches('[data-print-preview]') ? e.target : e.target.closest('[data-print-preview]');
                this.handlePrintPreviewClick(button);
            }
        });
        
        // Replace existing print buttons with preview functionality
        this.replaceExistingPrintButtons();
    }
    
    /**
     * Handle print preview button clicks
     */
    async handlePrintPreviewClick(button) {
        try {
            const type = button.getAttribute('data-print-preview');
            const dataSource = button.getAttribute('data-source') || 'form';
            const target = button.getAttribute('data-target') || '_blank';
            
            let data = {};
            let options = {};
            
            // Extract data based on source type
            switch (dataSource) {
                case 'form':
                    data = this.extractFormData(button);
                    break;
                case 'attributes':
                    data = this.extractAttributeData(button);
                    break;
                case 'function':
                    const functionName = button.getAttribute('data-function');
                    if (window[functionName] && typeof window[functionName] === 'function') {
                        data = await window[functionName]();
                    }
                    break;
                default:
                    data = this.extractAttributeData(button);
            }
            
            // Extract options
            options = this.extractOptions(button);
            
            // Show preview
            await this.showPreview(type, data, options, target);
            
        } catch (error) {
            console.error('Print preview error:', error);
            this.showError('Failed to generate print preview: ' + error.message);
        }
    }
    
    /**
     * Extract data from form
     */
    extractFormData(button) {
        const form = button.closest('form') || button.form;
        if (!form) {
            throw new Error('No form found for data extraction');
        }
        
        const formData = new FormData(form);
        const data = {};
        
        for (let [key, value] of formData.entries()) {
            data[key] = value;
        }
        
        return data;
    }
    
    /**
     * Extract data from button attributes
     */
    extractAttributeData(button) {
        const data = {};
        
        // Get all data attributes
        for (let attr of button.attributes) {
            if (attr.name.startsWith('data-') && attr.name !== 'data-print-preview') {
                const key = attr.name.replace('data-', '').replace(/-/g, '_');
                try {
                    // Try to parse as JSON first
                    data[key] = JSON.parse(attr.value);
                } catch {
                    // Fall back to string value
                    data[key] = attr.value;
                }
            }
        }
        
        return data;
    }
    
    /**
     * Extract options from button attributes
     */
    extractOptions(button) {
        const options = {
            title: button.getAttribute('data-title') || 'Print Preview',
            orientation: button.getAttribute('data-orientation') || 'portrait',
            paperSize: button.getAttribute('data-paper-size') || 'A4',
            showPrintButton: button.getAttribute('data-show-print') !== 'false',
            showPDFButton: button.getAttribute('data-show-pdf') !== 'false',
            showCancelButton: button.getAttribute('data-show-cancel') !== 'false'
        };
        
        return options;
    }
    
    /**
     * Show print preview
     */
    async showPreview(type, data, options, target = '_blank') {
        try {
            this.showLoading('Generating preview...');
            
            const response = await fetch(`${this.baseUrl}print/preview`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    type: type,
                    data: data,
                    options: options
                })
            });
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            const previewHtml = await response.text();
            this.hideLoading();
            
            // Open preview in new window/tab
            if (target === '_blank') {
                const previewWindow = window.open('', '_blank', 'width=1200,height=800,scrollbars=yes,resizable=yes');
                previewWindow.document.write(previewHtml);
                previewWindow.document.close();
            } else {
                // Replace current page content
                document.documentElement.innerHTML = previewHtml;
            }
            
        } catch (error) {
            this.hideLoading();
            throw error;
        }
    }
    
    /**
     * Quick receipt preview
     */
    async showReceiptPreview(orderId, target = '_blank') {
        try {
            this.showLoading('Loading receipt...');
            
            const response = await fetch(`${this.baseUrl}print/preview/receipt?order_id=${orderId}`, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            const previewHtml = await response.text();
            this.hideLoading();
            
            if (target === '_blank') {
                const previewWindow = window.open('', '_blank', 'width=1200,height=800,scrollbars=yes,resizable=yes');
                previewWindow.document.write(previewHtml);
                previewWindow.document.close();
            } else {
                document.documentElement.innerHTML = previewHtml;
            }
            
        } catch (error) {
            this.hideLoading();
            this.showError('Failed to load receipt preview: ' + error.message);
        }
    }
    
    /**
     * Quick report preview
     */
    async showReportPreview(reportType, reportData = {}, target = '_blank') {
        try {
            this.showLoading('Generating report preview...');
            
            const response = await fetch(`${this.baseUrl}print/preview/report`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    report_type: reportType,
                    report_data: reportData
                })
            });
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            const previewHtml = await response.text();
            this.hideLoading();
            
            if (target === '_blank') {
                const previewWindow = window.open('', '_blank', 'width=1200,height=800,scrollbars=yes,resizable=yes');
                previewWindow.document.write(previewHtml);
                previewWindow.document.close();
            } else {
                document.documentElement.innerHTML = previewHtml;
            }
            
        } catch (error) {
            this.hideLoading();
            this.showError('Failed to load report preview: ' + error.message);
        }
    }
    
    /**
     * Replace existing print buttons with preview functionality
     */
    replaceExistingPrintButtons() {
        // Find buttons that trigger direct printing and replace with preview
        const printButtons = document.querySelectorAll('button[onclick*="window.print"], button[onclick*="print()"], .print-btn, [data-action="print"]');
        
        printButtons.forEach(button => {
            if (!button.hasAttribute('data-print-preview')) {
                // Try to determine the print type from context
                const printType = this.determinePrintType(button);
                if (printType) {
                    button.setAttribute('data-print-preview', printType);
                    
                    // Remove old onclick handlers
                    button.removeAttribute('onclick');
                    
                    // Update button text/content if needed
                    if (button.textContent.includes('Print')) {
                        button.innerHTML = button.innerHTML.replace(/Print/gi, 'Preview & Print');
                    }
                    
                    console.log(`🔄 Converted print button to preview: ${printType}`);
                }
            }
        });
    }
    
    /**
     * Determine print type from button context
     */
    determinePrintType(button) {
        const buttonText = button.textContent.toLowerCase();
        const buttonClass = button.className.toLowerCase();
        const parentContent = button.closest('.receipt, .report, .document, .invoice')?.className || '';
        
        // Receipt detection
        if (buttonText.includes('receipt') || buttonClass.includes('receipt') || parentContent.includes('receipt')) {
            return 'receipt';
        }
        
        // Report detection
        if (buttonText.includes('report') || buttonClass.includes('report') || parentContent.includes('report')) {
            if (buttonText.includes('sales') || buttonClass.includes('sales')) return 'sales_report';
            if (buttonText.includes('financial') || buttonClass.includes('financial')) return 'financial_report';
            if (buttonText.includes('product') || buttonClass.includes('product')) return 'product_report';
            if (buttonText.includes('customer') || buttonClass.includes('customer')) return 'customer_report';
            if (buttonText.includes('vehicle') || buttonClass.includes('vehicle')) return 'vehicle_pass_report';
            return 'custom'; // Generic report
        }
        
        // Default to custom if we can't determine
        return 'custom';
    }
    
    /**
     * Show loading overlay
     */
    showLoading(message = 'Processing...') {
        // Remove existing loading overlay
        this.hideLoading();
        
        const loadingOverlay = document.createElement('div');
        loadingOverlay.id = 'print-preview-loading';
        loadingOverlay.className = 'fixed inset-0 bg-black bg-opacity-50 backdrop-blur-sm z-50 flex items-center justify-center';
        loadingOverlay.innerHTML = `
            <div class="bg-white rounded-lg shadow-2xl p-8 max-w-sm mx-4 text-center">
                <div class="animate-spin w-12 h-12 border-4 border-blue-500 border-t-transparent rounded-full mx-auto mb-4"></div>
                <h3 class="text-lg font-semibold text-gray-800 mb-2">Print Preview</h3>
                <p class="text-gray-600">${message}</p>
            </div>
        `;
        
        document.body.appendChild(loadingOverlay);
    }
    
    /**
     * Hide loading overlay
     */
    hideLoading() {
        const loadingOverlay = document.getElementById('print-preview-loading');
        if (loadingOverlay) {
            loadingOverlay.remove();
        }
    }
    
    /**
     * Show error message
     */
    showError(message) {
        const errorDiv = document.createElement('div');
        errorDiv.className = 'fixed top-4 right-4 z-50 bg-red-500 text-white px-6 py-4 rounded-lg shadow-lg max-w-md';
        errorDiv.innerHTML = `
            <div class="flex items-center">
                <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <div>
                    <h4 class="font-bold">Print Preview Error</h4>
                    <p class="text-sm">${message}</p>
                </div>
            </div>
        `;
        
        document.body.appendChild(errorDiv);
        
        setTimeout(() => {
            errorDiv.remove();
        }, 10000);
    }
    
    /**
     * Show success message
     */
    showSuccess(message) {
        const successDiv = document.createElement('div');
        successDiv.className = 'fixed top-4 right-4 z-50 bg-green-500 text-white px-6 py-4 rounded-lg shadow-lg max-w-md';
        successDiv.innerHTML = `
            <div class="flex items-center">
                <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                <div>
                    <h4 class="font-bold">Success</h4>
                    <p class="text-sm">${message}</p>
                </div>
            </div>
        `;
        
        document.body.appendChild(successDiv);
        
        setTimeout(() => {
            successDiv.remove();
        }, 5000);
    }
}

// Global utility functions for easy integration
window.PrintPreview = {
    // Quick access functions
    receipt: (orderId) => window.printPreviewInstance.showReceiptPreview(orderId),
    report: (type, data) => window.printPreviewInstance.showReportPreview(type, data),
    
    // Utility functions
    showLoading: (message) => window.printPreviewInstance.showLoading(message),
    hideLoading: () => window.printPreviewInstance.hideLoading(),
    showError: (message) => window.printPreviewInstance.showError(message),
    showSuccess: (message) => window.printPreviewInstance.showSuccess(message)
};

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    window.printPreviewInstance = new PrintPreviewIntegration();
    console.log('🎉 Print Preview System ready for use!');
});

// Also initialize if DOM is already loaded
if (document.readyState === 'loading') {
    // DOM is still loading
} else {
    // DOM is already loaded
    window.printPreviewInstance = new PrintPreviewIntegration();
    console.log('🎉 Print Preview System ready for use!');
}