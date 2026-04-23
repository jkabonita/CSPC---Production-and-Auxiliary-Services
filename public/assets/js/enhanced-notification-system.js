/**
 * Enhanced Notification System with Mark All as Read functionality
 * Fixes notification count and provides proper mark all as read behavior
 */

class EnhancedNotificationSystem {
    constructor(options = {}) {
        this.baseUrl = window.APP_CONFIG?.baseUrl || '';
        this.csrfToken = window.APP_CONFIG?.csrfToken || '';
        this.isProcessing = false;
        
        // Store options for use in polling configuration
        this.options = options;
        
        // Real-time polling configuration
        this.realTimeEnabled = options.realTime !== false; // Default: enabled
        this.pollingTimer = null;
        this.pollingFunction = null;
        this.pollingConfig = null;
        
        this.init();
    }
    
    init() {
        console.log('🔔 [NOTIFICATION-SYSTEM] Enhanced notification system initialized');
        
        // Listen for notification modal events
        this.setupEventListeners();
        
        // Auto-refresh notification count
        this.startAutoRefresh();
    }
    
    setupEventListeners() {
        // Listen for mark all as read clicks
        document.addEventListener('click', (e) => {
            if (e.target.closest('[data-action="mark-all-read"]')) {
                e.preventDefault();
                this.markAllAsRead();
            }
        });
        
        // Listen for notification modal events
        document.addEventListener('notificationModalOpened', () => {
            this.refreshNotifications();
        });
        
        // Listen for custom events from other systems
        document.addEventListener('cartUpdated', () => {
            // Refresh notifications when cart is updated
            setTimeout(() => this.refreshNotificationCount(), 1000);
        });
    }
    
    async markAllAsRead() {
        if (this.isProcessing) return;
        
        this.isProcessing = true;
        console.log('🔔 [NOTIFICATION-SYSTEM] Marking all notifications as read');
        
        try {
            // Update UI immediately (optimistic update)
            this.updateNotificationBadge(0);
            this.markNotificationsAsReadInModal();
            
            // Try universal notifications endpoint first
            let response = await fetch(`${this.baseUrl}/api/universal-notifications/mark-all-read`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': this.csrfToken
                }
            });
            
            // If universal endpoint fails, try the legacy endpoint
            if (!response.ok) {
                console.log('🔔 [NOTIFICATION-SYSTEM] Universal endpoint failed, trying legacy endpoint');
                response = await fetch(`${this.baseUrl}/api/notifications/mark-all-read`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': this.csrfToken
                    }
                });
            }
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            const data = await response.json();
            
            if (data.success) {
                console.log('✅ [NOTIFICATION-SYSTEM] All notifications marked as read');
                
                // Show success message
                if (window.Utils?.showToast) {
                    window.Utils.showToast('All notifications marked as read', 'success');
                }
                
                // Force refresh after a short delay to ensure server state is updated
                setTimeout(() => {
                    this.refreshNotificationCount();
                }, 500);
                
            } else {
                throw new Error(data.message || 'Failed to mark notifications as read');
            }
            
        } catch (error) {
            console.error('🚨 [NOTIFICATION-SYSTEM] Mark all as read error:', error);
            
            // Revert optimistic update on error
            setTimeout(() => {
                this.refreshNotificationCount();
            }, 100);
            
            if (window.Utils?.showToast) {
                window.Utils.showToast('Failed to mark notifications as read: ' + error.message, 'error');
            }
        } finally {
            this.isProcessing = false;
        }
    }
    
    updateNotificationBadge(count) {
        // Update all notification badges with comprehensive selectors
        const badges = document.querySelectorAll(
            '.notification-badge, .notification-count, [data-notification-count], ' +
            '.badge-notification, .notification-counter, .notif-count, ' +
            '#notification-count, #notificationCount, .nav-notification-badge'
        );
        
        console.log(`🔔 [NOTIFICATION-SYSTEM] Found ${badges.length} badge elements to update`);
        
        badges.forEach((badge, index) => {
            console.log(`🔔 [NOTIFICATION-SYSTEM] Updating badge ${index + 1}: ${badge.className}`);
            
            if (count > 0) {
                const displayCount = count > 99 ? '99+' : count.toString();
                badge.textContent = displayCount;
                badge.innerHTML = displayCount; // Some badges might use innerHTML
                
                // Show the badge
                badge.style.display = 'inline-flex';
                badge.style.visibility = 'visible';
                badge.classList.remove('hidden', 'd-none');
                badge.classList.add('visible');
                
                // Add notification styling
                if (!badge.classList.contains('bg-red-500')) {
                    badge.classList.add('bg-red-500', 'text-white');
                }
            } else {
                badge.textContent = '';
                badge.innerHTML = '';
                
                // Hide the badge
                badge.style.display = 'none';
                badge.style.visibility = 'hidden';
                badge.classList.add('hidden', 'd-none');
                badge.classList.remove('visible');
            }
        });
        
        // Also update data attributes that might be used by other scripts
        document.querySelectorAll('[data-notification-count]').forEach(element => {
            element.setAttribute('data-notification-count', count.toString());
        });
        
        // Update title/tooltip if notifications exist
        const notificationElements = document.querySelectorAll('[title*="notification"], [data-tooltip*="notification"]');
        notificationElements.forEach(element => {
            if (count > 0) {
                element.title = `${count} unread notification${count > 1 ? 's' : ''}`;
            } else {
                element.title = 'No unread notifications';
            }
        });
        
        console.log(`🔔 [NOTIFICATION-SYSTEM] Badge updated to: ${count} (${badges.length} elements updated)`);
    }
    
    markNotificationsAsReadInModal() {
        // Find all notification items in modal and mark them as read
        const notificationItems = document.querySelectorAll('.notification-item, [data-notification-item]');
        
        notificationItems.forEach(item => {
            // Remove unread styling
            item.classList.remove('bg-blue-50', 'border-blue-200');
            item.classList.add('bg-gray-50', 'opacity-70');
            
            // Update unread indicators
            const unreadDots = item.querySelectorAll('.unread-dot, .notification-unread-indicator');
            unreadDots.forEach(dot => {
                dot.classList.add('hidden');
            });
            
            // Update background colors
            const readIndicators = item.querySelectorAll('.notification-icon, .notification-avatar');
            readIndicators.forEach(indicator => {
                indicator.classList.remove('text-blue-500');
                indicator.classList.add('text-gray-400');
            });
        });
        
        // Update mark all as read button
        const markAllButtons = document.querySelectorAll('[data-action=\"mark-all-read\"]');
        markAllButtons.forEach(button => {
            button.disabled = true;
            button.classList.add('opacity-50', 'cursor-not-allowed');
            const text = button.querySelector('.button-text, span');
            if (text) {
                text.textContent = 'All notifications read';
            }
        });
        
        console.log('🔔 [NOTIFICATION-SYSTEM] Modal notifications marked as read');
    }
    
    async refreshNotifications() {
        try {
            console.log('🔔 [NOTIFICATION-SYSTEM] Refreshing notifications');
            
            // Refresh notification modal if it's open
            const notificationModal = document.querySelector('#notificationModal, .notification-modal, [data-modal=\"notifications\"]');
            if (notificationModal && !notificationModal.classList.contains('hidden')) {
                // Trigger refresh of notification modal content
                if (window.openNotificationModal) {
                    window.openNotificationModal();
                }
            }
            
            // Refresh notification count
            await this.refreshNotificationCount();
            
        } catch (error) {
            console.error('🚨 [NOTIFICATION-SYSTEM] Refresh notifications error:', error);
        }
    }
    
    async refreshNotificationCount() {
        try {
            // Try universal notifications endpoint first
            let response = await fetch(`${this.baseUrl}/api/universal-notifications/unread-count`, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json'
                }
            });
            
            // If universal endpoint fails, try the legacy endpoint
            if (!response.ok) {
                response = await fetch(`${this.baseUrl}/api/notifications/unread-count`, {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Content-Type': 'application/json'
                    }
                });
            }
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            
            const data = await response.json();
            
            if (data.success && typeof data.unread_count === 'number') {
                this.updateNotificationBadge(data.unread_count);
                console.log(`🔔 [NOTIFICATION-SYSTEM] Count refreshed: ${data.unread_count}`);
            } else {
                console.warn('🔔 [NOTIFICATION-SYSTEM] Invalid response format:', data);
            }
            
        } catch (error) {
            console.error('🚨 [NOTIFICATION-SYSTEM] Refresh count error:', error);
        }
    }
    
    startAutoRefresh() {
        // Start immediate real-time polling based on user configuration
        this.setupRealTimePolling();
        
        console.log('🔔 [NOTIFICATION-SYSTEM] Real-time notification polling started');
    }
    
    setupRealTimePolling() {
        // Configuration for different polling intervals based on user activity
        // Increased intervals to reduce CPU usage
        const config = {
            activeInterval: 60000,    // 60 seconds when tab is active (reduced CPU usage)
            inactiveInterval: 120000, // 120 seconds (2 min) when tab is inactive
            maxRetries: 3,           // Maximum retry attempts
            retryDelay: 5000         // Delay between retries
        };
        
        let currentInterval = config.activeInterval;
        let retryCount = 0;
        let pollingTimer = null;
        let isTabActive = true;
        
        // Track tab visibility for optimized polling
        document.addEventListener('visibilitychange', () => {
            isTabActive = !document.hidden;
            const newInterval = isTabActive ? config.activeInterval : config.inactiveInterval;
            
            if (newInterval !== currentInterval) {
                currentInterval = newInterval;
                this.restartPolling();
                console.log(`🔔 [NOTIFICATION-SYSTEM] Polling interval changed to ${currentInterval/1000}s (tab ${isTabActive ? 'active' : 'inactive'})`);
            }
        });
        
        // Real-time polling function
        const poll = async () => {
            try {
                await this.refreshNotificationCount();
                retryCount = 0; // Reset retry count on success
                
                // Schedule next poll
                pollingTimer = setTimeout(poll, currentInterval);
                
            } catch (error) {
                console.error('🚨 [NOTIFICATION-SYSTEM] Polling error:', error);
                retryCount++;
                
                if (retryCount <= config.maxRetries) {
                    console.log(`🔔 [NOTIFICATION-SYSTEM] Retrying in ${config.retryDelay/1000}s (attempt ${retryCount}/${config.maxRetries})`);
                    pollingTimer = setTimeout(poll, config.retryDelay);
                } else {
                    console.error('🚨 [NOTIFICATION-SYSTEM] Max retries exceeded, stopping polling');
                    // Reset retry count and try again after longer delay
                    retryCount = 0;
                    pollingTimer = setTimeout(poll, config.inactiveInterval);
                }
            }
        };
        
        // Store polling function and timer for restart capability
        this.pollingFunction = poll;
        this.pollingTimer = pollingTimer;
        this.pollingConfig = config;
        
        // Start polling immediately
        poll();
        
        // Stop polling when page is about to unload
        window.addEventListener('beforeunload', () => {
            if (this.pollingTimer) {
                clearTimeout(this.pollingTimer);
            }
        });
    }
    
    restartPolling() {
        // Clear existing timer
        if (this.pollingTimer) {
            clearTimeout(this.pollingTimer);
        }
        
        // Restart with current configuration
        if (this.pollingFunction) {
            this.pollingFunction();
        }
    }
    
    stopPolling() {
        if (this.pollingTimer) {
            clearTimeout(this.pollingTimer);
            this.pollingTimer = null;
            console.log('🔔 [NOTIFICATION-SYSTEM] Polling stopped');
        }
    }
    
    // Expose methods for external use
    async markAllRead() {
        return this.markAllAsRead();
    }
    
    async refreshCount() {
        return this.refreshNotificationCount();
    }
    
    updateBadge(count) {
        this.updateNotificationBadge(count);
    }
    
    // Real-time polling controls
    enableRealTimePolling() {
        if (!this.pollingTimer) {
            this.setupRealTimePolling();
            console.log('🔔 [NOTIFICATION-SYSTEM] Real-time polling enabled');
        }
    }
    
    disableRealTimePolling() {
        this.stopPolling();
        console.log('🔔 [NOTIFICATION-SYSTEM] Real-time polling disabled');
    }
    
    setPollingInterval(activeMs, inactiveMs) {
        if (this.pollingConfig) {
            this.pollingConfig.activeInterval = activeMs;
            this.pollingConfig.inactiveInterval = inactiveMs;
            this.restartPolling();
            console.log(`🔔 [NOTIFICATION-SYSTEM] Polling intervals updated: ${activeMs/1000}s active, ${inactiveMs/1000}s inactive`);
        }
    }
}

// Initialize enhanced notification system
let enhancedNotificationSystem;

document.addEventListener('DOMContentLoaded', function() {
    // Initialize with configuration based on current page/user type
    const config = {
        realTime: true // Enable real-time polling by default
    };
    
    // Detect user type from body classes or URL for optimized polling
    const bodyClasses = document.body.className;
    const currentPath = window.location.pathname;
    
    if (bodyClasses.includes('admin-') || currentPath.includes('/admin/')) {
        console.log('🔔 [NOTIFICATION-SYSTEM] Admin user detected - enabling intensive polling');
        config.intensivePolling = true;
    } else if (bodyClasses.includes('gsu-') || currentPath.includes('/gsu/')) {
        console.log('🔔 [NOTIFICATION-SYSTEM] GSU user detected - enabling standard polling');
    } else if (bodyClasses.includes('student-') || currentPath.includes('/student/')) {
        console.log('🔔 [NOTIFICATION-SYSTEM] Student user detected - enabling standard polling');
    }
    
    enhancedNotificationSystem = new EnhancedNotificationSystem(config);
    
    // Expose globally for use by other scripts
    window.enhancedNotificationSystem = enhancedNotificationSystem;
    
    console.log('✅ [NOTIFICATION-SYSTEM] Enhanced notification system ready with real-time polling');
});

// Backwards compatibility functions
window.markAllNotificationsAsRead = () => {
    if (enhancedNotificationSystem) {
        return enhancedNotificationSystem.markAllAsRead();
    }
};

window.refreshNotificationCount = () => {
    if (enhancedNotificationSystem) {
        return enhancedNotificationSystem.refreshCount();
    }
};

window.updateNotificationBadge = (count) => {
    if (enhancedNotificationSystem) {
        enhancedNotificationSystem.updateBadge(count);
    }
};

console.log('🔔 [NOTIFICATION-SYSTEM] Enhanced notification system script loaded');