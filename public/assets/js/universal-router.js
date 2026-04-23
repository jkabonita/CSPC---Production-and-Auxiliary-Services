/**
 * Universal Router System
 * Client-side companion for UniversalRouterController
 * Handles smart navigation and routing between different user dashboards
 */

class UniversalRouter {
    constructor() {
        // DO NOT store baseUrl - always get it dynamically from APP_CONFIG
        // This ensures it works when hosting on different IPs/domains
        this.currentUser = null;
        this.routeCache = new Map();
        this.init();
    }

    /**
     * Get current base URL dynamically
     * Always reads from APP_CONFIG to support IP address hosting
     */
    getBaseUrl() {
        const baseUrl = window.APP_CONFIG?.baseUrl || window.location.origin;
        // Remove trailing slash if present for consistent URL building
        return baseUrl.replace(/\/$/, '');
    }

    /**
     * Initialize the router
     */
    async init() {
        try {
            // Get current user and routing info from server
            const response = await fetch(`${this.getBaseUrl()}/api/router/info`);
            if (response.ok) {
                const data = await response.json();
                this.currentUser = data.user;
                console.log('[UNIVERSAL-ROUTER] Initialized for user type:', this.currentUser?.type || 'guest');
            }
        } catch (error) {
            console.warn('[UNIVERSAL-ROUTER] Could not initialize:', error);
        }

        // Set up click handlers for universal route links
        this.setupRouteHandlers();
    }

    /**
     * Set up click handlers for universal routing
     */
    setupRouteHandlers() {
        document.addEventListener('click', (event) => {
            const target = event.target.closest('[data-universal-route]');
            if (target) {
                event.preventDefault();
                const route = target.getAttribute('data-universal-route');
                const notificationId = target.getAttribute('data-notification-id');
                this.navigateToRoute(route, notificationId);
            }
        });

        // Also handle form submissions with universal routing
        document.addEventListener('submit', (event) => {
            const form = event.target;
            const route = form.getAttribute('data-universal-route');
            if (route) {
                event.preventDefault();
                this.submitForm(form, route);
            }
        });
    }

    /**
     * Navigate to a universal route
     * @param {string} route - The route path (e.g., 'vehicle-pass/view/123')
     * @param {string|null} notificationId - Optional notification ID to mark as read
     */
    async navigateToRoute(route, notificationId = null) {
        try {
            // Build the universal route URL
            let url = `${this.getBaseUrl()}/route/` + route.replace(/^\//, '');
            
            // Add notification ID if provided
            if (notificationId) {
                url = `${this.getBaseUrl()}/route/notification/${notificationId}/` + route.replace(/^\//, '');
            }

            console.log('[UNIVERSAL-ROUTER] Navigating to:', url);
            
            // Navigate to the universal route
            window.location.href = url;
            
        } catch (error) {
            console.error('[UNIVERSAL-ROUTER] Navigation error:', error);
            // Fallback to direct navigation
            window.location.href = `${this.getBaseUrl()}/` + route.replace(/^\//, '');
        }
    }

    /**
     * Submit form with universal routing
     * @param {HTMLFormElement} form - The form element
     * @param {string} route - The route to navigate to after submission
     */
    async submitForm(form, route) {
        try {
            const formData = new FormData(form);
            const response = await fetch(form.action, {
                method: form.method || 'POST',
                body: formData
            });

            if (response.ok) {
                // Navigate to the specified route after successful submission
                this.navigateToRoute(route);
            } else {
                console.error('[UNIVERSAL-ROUTER] Form submission failed:', response.statusText);
            }
        } catch (error) {
            console.error('[UNIVERSAL-ROUTER] Form submission error:', error);
        }
    }

    /**
     * Convert legacy URLs to universal routes
     * @param {string} url - Legacy URL to convert
     * @returns {string} Universal route
     */
    convertLegacyUrl(url) {
        // Remove base URL and leading slash
        const baseUrl = this.getBaseUrl();
        let route = url.replace(baseUrl, '').replace(/^\//, '');
        
        // Define legacy URL mappings
        const mappings = [
            // Student routes
            { pattern: /^student\/vehicle-pass\/view\/(\d+)/, replacement: 'vehicle-pass/view/$1' },
            { pattern: /^student\/vehicle_pass\/view\/(\d+)/, replacement: 'vehicle-pass/view/$1' },
            { pattern: /^student\/orders\/view\/(\d+)/, replacement: 'orders/view/$1' },
            { pattern: /^student\/profile/, replacement: 'profile' },
            { pattern: /^student\/dashboard/, replacement: 'dashboard' },
            
            // Admin routes  
            { pattern: /^admin\/vehicle-pass\/view\/(\d+)/, replacement: 'vehicle-pass/view/$1' },
            { pattern: /^admin\/vehicle_pass\/view\/(\d+)/, replacement: 'vehicle-pass/view/$1' },
            { pattern: /^admin\/orders\/view\/(\d+)/, replacement: 'orders/view/$1' },
            { pattern: /^admin\/dashboard/, replacement: 'dashboard' },
            
            // GSU Admin routes
            { pattern: /^gsu[-_]admin\/vehicle-pass\/view\/(\d+)/, replacement: 'vehicle-pass/view/$1' },
            { pattern: /^gsu[-_]admin\/vehicle_pass\/view\/(\d+)/, replacement: 'vehicle-pass/view/$1' },
            { pattern: /^gsu\/vehicle-pass\/view\/(\d+)/, replacement: 'vehicle-pass/view/$1' },
            { pattern: /^gsu\/dashboard/, replacement: 'dashboard' },
            
            // Cashier routes
            { pattern: /^cashier\/dashboard/, replacement: 'dashboard' },
            { pattern: /^cashier\/orders\/view\/(\d+)/, replacement: 'orders/view/$1' },
        ];

        // Apply mappings
        for (const mapping of mappings) {
            if (mapping.pattern.test(route)) {
                route = route.replace(mapping.pattern, mapping.replacement);
                break;
            }
        }

        return route;
    }

    /**
     * Get appropriate dashboard URL for current user
     * @returns {string} Dashboard URL
     */
    getDashboardUrl() {
        if (!this.currentUser?.authenticated) {
            return `${this.getBaseUrl()}/login`;
        }

        const baseUrl = this.getBaseUrl();
        const dashboardUrls = {
            'student': `${baseUrl}/student/dashboard`,
            'admin': `${baseUrl}/admin/dashboard`,
            'cashier': `${baseUrl}/cashier/dashboard`,
            'gsu_admin': `${baseUrl}/gsu/dashboard`
        };

        return dashboardUrls[this.currentUser.type] || `${baseUrl}/student/dashboard`;
    }

    /**
     * Navigate to appropriate dashboard
     */
    goToDashboard() {
        window.location.href = this.getDashboardUrl();
    }

    /**
     * Show dashboard switcher (for users with multiple roles)
     */
    async showDashboardSwitcher() {
        try {
            window.location.href = `${this.getBaseUrl()}/universal/dashboard-switch`;
        } catch (error) {
            console.error('[UNIVERSAL-ROUTER] Dashboard switcher error:', error);
            this.goToDashboard();
        }
    }

    /**
     * Navigate to universal notifications page
     */
    goToNotifications() {
        window.location.href = `${this.getBaseUrl()}/universal/notifications`;
    }

    /**
     * Handle notification click (mark as read and navigate)
     * @param {number} notificationId - Notification ID
     * @param {string} actionUrl - URL to navigate to
     */
    handleNotificationClick(notificationId, actionUrl) {
        const route = this.convertLegacyUrl(actionUrl);
        this.navigateToRoute(route, notificationId);
    }

    /**
     * Get route for specific resource
     * @param {string} resource - Resource type (e.g., 'vehicle-pass', 'orders')
     * @param {string} action - Action (e.g., 'view', 'edit')
     * @param {string|number} id - Resource ID
     * @returns {string} Universal route
     */
    getResourceRoute(resource, action = 'view', id = null) {
        let route = resource;
        
        if (action !== 'index') {
            route += '/' + action;
        }
        
        if (id) {
            route += '/' + id;
        }
        
        return route;
    }

    /**
     * Check if user has access to a resource
     * @param {string} resource - Resource type
     * @param {string} action - Action type
     * @returns {boolean} Has access
     */
    hasAccessTo(resource, action = 'view') {
        if (!this.currentUser?.authenticated) {
            return false;
        }

        // Define permissions for each user type
        const permissions = {
            'student': ['vehicle-pass', 'orders', 'notifications', 'dashboard', 'profile', 'pre-orders'],
            'admin': ['vehicle-pass', 'orders', 'notifications', 'dashboard', 'profile', 'students', 'reports'],
            'cashier': ['orders', 'notifications', 'dashboard', 'profile', 'payments'],
            'gsu_admin': ['vehicle-pass', 'notifications', 'dashboard', 'profile', 'reports', 'stickers']
        };

        const userPermissions = permissions[this.currentUser.type] || [];
        return userPermissions.includes(resource);
    }
}

// Global universal router instance
let universalRouter = null;

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    universalRouter = new UniversalRouter();
    
    // Make it globally available
    window.universalRouter = universalRouter;
    
    console.log('[UNIVERSAL-ROUTER] Client-side router initialized');
});

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
    module.exports = UniversalRouter;
}
