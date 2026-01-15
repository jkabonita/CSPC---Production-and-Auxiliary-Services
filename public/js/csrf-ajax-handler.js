/**
 * CSRF-compatible AJAX Handler for CodeIgniter 4
 * Handles automatic CSRF token refresh and secure AJAX requests
 */
class CSRFAjaxHandler {
    constructor() {
        this.csrfTokenName = null;
        this.csrfTokenHash = null;
        // Use dynamic base URL instead of hardcoded origin
        this.baseUrl = window.ADMIN_CONFIG ? window.ADMIN_CONFIG.baseUrl.replace(/\/$/, '') : window.location.origin;
        this.debug = true;
        
        // Initialize CSRF tokens
        this.initializeCSRF();
    }

    /**
     * Initialize CSRF tokens from meta tags or cookies
     */
    async initializeCSRF() {
        // Try to get from meta tags first
        const metaToken = document.querySelector('meta[name="csrf-token"]');
        const metaName = document.querySelector('meta[name="csrf-name"]');
        
        if (metaToken && metaName) {
            this.csrfTokenHash = metaToken.getAttribute('content');
            this.csrfTokenName = metaName.getAttribute('content');
            this.log('CSRF tokens loaded from meta tags', {
                name: this.csrfTokenName,
                hash: this.csrfTokenHash?.substring(0, 10) + '...'
            });
            return true;
        }
        
        // Fallback: Try to get from cookies
        this.log('Meta tags not found, trying cookies');
        const cookies = document.cookie.split(';');
        for (let cookie of cookies) {
            const [name, value] = cookie.trim().split('=');
            if (name === 'csrf_cookie_name' && value) {
                this.csrfTokenHash = decodeURIComponent(value);
                this.csrfTokenName = 'csrf_test_name'; // Default CI4 CSRF token name
                this.log('CSRF tokens loaded from cookies', {
                    name: this.csrfTokenName,
                    hash: this.csrfTokenHash?.substring(0, 10) + '...'
                });
                return true;
            }
        }
        
        // If nothing works, try to get fresh tokens from a page request
        this.log('No CSRF tokens found, will request fresh ones');
        this.csrfTokenName = 'csrf_test_name';
        this.csrfTokenHash = null;
        return false;
    }

    /**
     * Get fresh CSRF tokens by making a GET request to any CI4 page
     */
    async refreshCSRFTokens() {
        try {
            this.log('Refreshing CSRF tokens...');
            
            // Make a simple GET request to any page to get fresh tokens
            const dashboardUrl = `${this.baseUrl}/student/dashboard`;
            const response = await fetch(dashboardUrl, {
                method: 'GET',
                credentials: 'same-origin'
            });
            
            if (response.ok) {
                // Look for CSRF token in response headers
                const newTokenName = response.headers.get('X-CSRF-TOKEN-NAME');
                const newTokenHash = response.headers.get('X-CSRF-TOKEN-HASH');
                
                if (newTokenName && newTokenHash) {
                    this.csrfTokenName = newTokenName;
                    this.csrfTokenHash = newTokenHash;
                    this.log('CSRF tokens refreshed from response headers');
                    return true;
                }
                
                // Try to parse meta tags from response text
                const html = await response.text();
                const tokenMatch = html.match(/<meta name="csrf-token" content="([^"]+)">/);
                const nameMatch = html.match(/<meta name="csrf-name" content="([^"]+)">/);
                
                if (tokenMatch && nameMatch) {
                    this.csrfTokenHash = tokenMatch[1];
                    this.csrfTokenName = nameMatch[1];
                    this.log('CSRF tokens refreshed from response HTML');
                    return true;
                }
                
                // Look for tokens in cookies after the request
                const cookies = document.cookie.split(';');
                for (let cookie of cookies) {
                    const [name, value] = cookie.trim().split('=');
                    if (name === 'csrf_cookie_name' && value) {
                        this.csrfTokenHash = decodeURIComponent(value);
                        this.csrfTokenName = 'csrf_test_name';
                        this.log('CSRF tokens refreshed from cookies after request');
                        return true;
                    }
                }
            }
            
            this.log('Failed to refresh CSRF tokens');
            return false;
        } catch (error) {
            this.log('Error refreshing CSRF tokens', error);
            return false;
        }
    }

    /**
     * Make a secure AJAX request with CSRF protection
     */
    async makeSecureRequest(url, options = {}) {
        // Ensure we have valid tokens
        if (!this.csrfTokenHash || !this.csrfTokenName) {
            this.log('No CSRF tokens available, attempting to refresh...');
            await this.refreshCSRFTokens();
        }

        // Prepare request data
        const method = options.method || 'POST';
        const headers = {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
            ...options.headers
        };

        let body = null;
        
        if (method !== 'GET') {
            // Add CSRF tokens to request
            if (options.data instanceof FormData) {
                // FormData - append CSRF fields
                if (this.csrfTokenName && this.csrfTokenHash) {
                    options.data.append(this.csrfTokenName, this.csrfTokenHash);
                }
                body = options.data;
            } else if (typeof options.data === 'object') {
                // JSON data - add CSRF to object
                const requestData = {
                    ...options.data
                };
                if (this.csrfTokenName && this.csrfTokenHash) {
                    requestData[this.csrfTokenName] = this.csrfTokenHash;
                }
                headers['Content-Type'] = 'application/json';
                body = JSON.stringify(requestData);
            } else {
                // String data - create FormData
                const formData = new FormData();
                if (this.csrfTokenName && this.csrfTokenHash) {
                    formData.append(this.csrfTokenName, this.csrfTokenHash);
                }
                if (options.data) {
                    formData.append('data', options.data);
                }
                body = formData;
            }
        }

        this.log(`Making secure ${method} request to ${url}`, {
            csrfTokenName: this.csrfTokenName,
            csrfTokenHash: this.csrfTokenHash?.substring(0, 10) + '...',
            headers,
            body: body instanceof FormData ? 'FormData' : body
        });

        try {
            const response = await fetch(url, {
                method,
                headers,
                body,
                credentials: 'same-origin'
            });

            // Handle CSRF token refresh in response
            if (response.headers.get('X-CSRF-TOKEN-NAME') && response.headers.get('X-CSRF-TOKEN-HASH')) {
                this.csrfTokenName = response.headers.get('X-CSRF-TOKEN-NAME');
                this.csrfTokenHash = response.headers.get('X-CSRF-TOKEN-HASH');
                this.log('CSRF tokens updated from response headers');
            }
            
            // If we get a 403 and it's our first try, attempt to refresh tokens and retry
            if (response.status === 403 && !options._retryAttempt) {
                this.log('Got 403, attempting to refresh CSRF tokens and retry');
                
                const refreshed = await this.refreshCSRFTokens();
                if (refreshed) {
                    // Mark this as a retry attempt to prevent infinite loops
                    const retryOptions = { ...options, _retryAttempt: true };
                    return this.makeSecureRequest(url, retryOptions);
                }
            }

            return response;
        } catch (error) {
            this.log('Request failed', error);
            throw error;
        }
    }

    /**
     * Cancel order with proper CSRF handling
     */
    async cancelOrder(orderId, reason = '') {
        const url = `${this.baseUrl}/student/orders/cancel/${orderId}`;
        
        // Prepare data with reason
        const data = {
            reason: reason,
            orderId: orderId,
            timestamp: Date.now()
        };

        this.log(`Attempting to cancel order ${orderId}`, data);

        try {
            const response = await this.makeSecureRequest(url, {
                method: 'POST',
                data: data
            });

            const responseText = await response.text();
            let result;
            
            try {
                result = JSON.parse(responseText);
            } catch (parseError) {
                result = {
                    success: false,
                    message: 'Invalid response format',
                    raw: responseText
                };
            }
            
            if (response.ok && result.success) {
                this.log('Order cancelled successfully', result);
                return { success: true, data: result };
            } else {
                this.log('Order cancellation failed', result);
                return { success: false, error: result.message || 'Cancellation failed' };
            }
        } catch (error) {
            this.log('Order cancellation error', error);
            return { success: false, error: error.message };
        }
    }

    /**
     * Get fresh CSRF tokens for forms
     */
    async getCSRFTokens() {
        if (!this.csrfTokenName || !this.csrfTokenHash) {
            await this.initializeCSRF();
        }
        return {
            name: this.csrfTokenName,
            hash: this.csrfTokenHash
        };
    }

    /**
     * Debug logging
     */
    log(message, data = null) {
        if (this.debug) {
            console.log(`[CSRFAjaxHandler] ${message}`, data || '');
        }
    }
}

// Global instance
window.csrfHandler = new CSRFAjaxHandler();

// jQuery compatibility wrapper
if (typeof $ !== 'undefined') {
    $.ajaxSetup({
        beforeSend: async function(xhr, settings) {
            if (settings.type !== 'GET' && !settings.skipCSRF) {
                const tokens = await window.csrfHandler.getCSRFTokens();
                if (settings.data instanceof FormData) {
                    settings.data.append(tokens.name, tokens.hash);
                } else {
                    const separator = settings.data ? '&' : '';
                    settings.data += separator + tokens.name + '=' + encodeURIComponent(tokens.hash);
                }
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            }
        }
    });
}