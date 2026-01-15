/**
 * Address Verification Utility
 * Uses OpenAI API to verify and correct address typos before form submission
 */

class AddressVerification {
    constructor(options = {}) {
        this.baseUrl = window.APP_CONFIG?.baseUrl || window.location.origin;
        this.apiEndpoint = `${this.baseUrl}/api/address/verify`;
        this.statusEndpoint = `${this.baseUrl}/api/address/status`;
        this.enabled = options.enabled !== false;
        this.context = options.context || 'Philippines';
        this.showConfirmation = options.showConfirmation !== false;
        this.autoCorrect = options.autoCorrect || false;
        
        console.log('[ADDRESS-VERIFICATION] Initialized with endpoint:', this.apiEndpoint);
    }

    /**
     * Check if address verification service is available
     * @returns {Promise<boolean>}
     */
    async isAvailable() {
        try {
            const response = await fetch(this.statusEndpoint);
            if (!response.ok) return false;
            
            const data = await response.json();
            return data.success && data.data.enabled;
        } catch (error) {
            console.warn('[ADDRESS-VERIFICATION] Service check failed:', error);
            return false;
        }
    }

    /**
     * Verify address and optionally show confirmation modal
     * @param {string} address - Address to verify
     * @param {object} options - Verification options
     * @returns {Promise<object>} Verification result
     */
    async verify(address, options = {}) {
        if (!this.enabled) {
            console.log('[ADDRESS-VERIFICATION] Service disabled');
            return {
                success: true,
                corrected: address,
                has_changes: false,
                skipped: true
            };
        }

        if (!address || address.trim().length === 0) {
            return {
                success: false,
                error: 'Address is required',
                corrected: address
            };
        }

        try {
            console.log('[ADDRESS-VERIFICATION] Verifying address:', address);
            
            const response = await fetch(this.apiEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    address: address,
                    context: options.context || this.context
                })
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const result = await response.json();
            
            console.log('[ADDRESS-VERIFICATION] API Response:', result);

            if (!result.success) {
                console.warn('[ADDRESS-VERIFICATION] Verification failed:', result.message);
                return {
                    success: false,
                    error: result.message,
                    corrected: address
                };
            }

            const data = result.data;

            // If no changes, return original
            if (!data.has_changes) {
                console.log('[ADDRESS-VERIFICATION] No changes needed');
                return {
                    success: true,
                    corrected: address,
                    has_changes: false,
                    confidence: data.confidence
                };
            }

            // If changes found, show confirmation modal or auto-correct
            if (this.showConfirmation && !this.autoCorrect) {
                const confirmed = await this.showConfirmationModal(data);
                
                return {
                    success: true,
                    corrected: confirmed ? data.corrected : address,
                    has_changes: data.has_changes,
                    confidence: data.confidence,
                    user_accepted: confirmed
                };
            } else if (this.autoCorrect) {
                console.log('[ADDRESS-VERIFICATION] Auto-correcting address');
                return {
                    success: true,
                    corrected: data.corrected,
                    has_changes: data.has_changes,
                    confidence: data.confidence,
                    auto_corrected: true
                };
            }

            return {
                success: true,
                corrected: data.corrected,
                has_changes: data.has_changes,
                confidence: data.confidence
            };

        } catch (error) {
            console.error('[ADDRESS-VERIFICATION] Error:', error);
            return {
                success: false,
                error: error.message,
                corrected: address
            };
        }
    }

    /**
     * Show confirmation modal for address correction
     * @param {object} data - Verification data
     * @returns {Promise<boolean>} User confirmation
     */
    async showConfirmationModal(data) {
        return new Promise((resolve) => {
            // Create modal HTML
            const modalHTML = `
                <div id="addressVerificationModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
                    <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
                        <!-- Header -->
                        <div class="p-6 border-b border-gray-200">
                            <div class="flex items-center space-x-3">
                                <div class="flex-shrink-0">
                                    <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-900">Address Verification</h3>
                                    <p class="text-sm text-gray-500">We found potential improvements to your address</p>
                                </div>
                            </div>
                        </div>

                        <!-- Content -->
                        <div class="p-6 space-y-4">
                            <!-- Original Address -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Original Address:</label>
                                <div class="p-3 bg-red-50 border border-red-200 rounded-lg">
                                    <p class="text-sm text-gray-900 font-mono">${this.escapeHtml(data.original)}</p>
                                </div>
                            </div>

                            <!-- Suggested Address -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Suggested Correction:</label>
                                <div class="p-3 bg-green-50 border border-green-200 rounded-lg">
                                    <p class="text-sm text-gray-900 font-mono font-semibold">${this.escapeHtml(data.corrected)}</p>
                                </div>
                            </div>

                            <!-- Confidence Badge -->
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                <span class="text-sm text-gray-600">Confidence Level:</span>
                                <span class="px-3 py-1 text-xs font-semibold rounded-full ${this.getConfidenceClass(data.confidence)}">
                                    ${this.capitalizeFirst(data.confidence)}
                                </span>
                            </div>

                            ${data.message ? `
                            <div class="p-3 bg-blue-50 border border-blue-200 rounded-lg">
                                <p class="text-xs text-gray-600"><strong>Note:</strong> ${this.escapeHtml(data.message)}</p>
                            </div>
                            ` : ''}
                        </div>

                        <!-- Actions -->
                        <div class="p-6 border-t border-gray-200 flex gap-3">
                            <button 
                                type="button"
                                id="rejectCorrection"
                                class="flex-1 px-4 py-2 border border-gray-300 text-gray-700 font-medium rounded-lg hover:bg-gray-50 transition-colors"
                            >
                                Keep Original
                            </button>
                            <button 
                                type="button"
                                id="acceptCorrection"
                                class="flex-1 px-4 py-2 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 transition-colors"
                            >
                                Use Suggestion
                            </button>
                        </div>
                    </div>
                </div>
            `;

            // Add modal to DOM
            document.body.insertAdjacentHTML('beforeend', modalHTML);

            // Get modal and buttons
            const modal = document.getElementById('addressVerificationModal');
            const acceptBtn = document.getElementById('acceptCorrection');
            const rejectBtn = document.getElementById('rejectCorrection');

            // Handle accept
            acceptBtn.addEventListener('click', () => {
                modal.remove();
                resolve(true);
            });

            // Handle reject
            rejectBtn.addEventListener('click', () => {
                modal.remove();
                resolve(false);
            });

            // Handle click outside (keep original)
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.remove();
                    resolve(false);
                }
            });

            // Handle Escape key
            const escapeHandler = (e) => {
                if (e.key === 'Escape') {
                    modal.remove();
                    document.removeEventListener('keydown', escapeHandler);
                    resolve(false);
                }
            };
            document.addEventListener('keydown', escapeHandler);
        });
    }

    /**
     * Get confidence badge class
     * @param {string} confidence 
     * @returns {string}
     */
    getConfidenceClass(confidence) {
        const classes = {
            'high': 'bg-green-100 text-green-800',
            'medium': 'bg-yellow-100 text-yellow-800',
            'low': 'bg-orange-100 text-orange-800',
            'error': 'bg-red-100 text-red-800'
        };
        return classes[confidence?.toLowerCase()] || 'bg-gray-100 text-gray-800';
    }

    /**
     * Capitalize first letter
     * @param {string} str 
     * @returns {string}
     */
    capitalizeFirst(str) {
        if (!str) return '';
        return str.charAt(0).toUpperCase() + str.slice(1).toLowerCase();
    }

    /**
     * Escape HTML to prevent XSS
     * @param {string} text 
     * @returns {string}
     */
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Attach to form input field
     * @param {string|HTMLElement} inputSelector - Input element or selector
     * @param {object} options - Options
     */
    attachToInput(inputSelector, options = {}) {
        const input = typeof inputSelector === 'string' 
            ? document.querySelector(inputSelector)
            : inputSelector;

        if (!input) {
            console.error('[ADDRESS-VERIFICATION] Input element not found:', inputSelector);
            return;
        }

        // Store original form submit handler
        const form = input.closest('form');
        if (form) {
            form.addEventListener('submit', async (e) => {
                if (options.verifyOnSubmit !== false) {
                    e.preventDefault();
                    
                    const address = input.value;
                    const result = await this.verify(address, options);

                    if (result.success && result.corrected) {
                        input.value = result.corrected;
                    }

                    // Submit form after verification
                    if (options.submitAfterVerify !== false) {
                        form.submit();
                    }
                }
            });
        }

        console.log('[ADDRESS-VERIFICATION] Attached to input:', input);
    }
}

// Make globally available
window.AddressVerification = AddressVerification;

// Example usage (can be removed):
/*
document.addEventListener('DOMContentLoaded', () => {
    const addressVerifier = new AddressVerification({
        enabled: true,
        showConfirmation: true,
        autoCorrect: false
    });

    // Attach to an address input field
    addressVerifier.attachToInput('#addressInput', {
        verifyOnSubmit: true
    });

    // Or manually verify
    async function verifyAddress() {
        const result = await addressVerifier.verify('123 Main Stret, Naga Cty');
        console.log('Verification result:', result);
    }
});
*/
