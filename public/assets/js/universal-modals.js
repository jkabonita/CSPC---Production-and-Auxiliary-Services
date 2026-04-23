/**
 * Universal Modals and Toast System
 * GSU-style notifications that work across all user types: Student, Admin, GSU Admin, Cashier
 */

/**
 * Show Universal Toast Notification (GSU Admin Style)
 * @param {Object} notification - Notification object with title, message, type, etc.
 * @param {Object} options - Additional options for display
 */
function showUniversalToast(notification, options = {}) {
    // Default options
    const defaults = {
        duration: 5000,
        position: 'top-right',
        closable: true,
        clickAction: true,
        sound: false,
        animate: true
    };
    
    const config = { ...defaults, ...options };
    
    // Create unique toast ID
    const toastId = 'toast-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9);
    
    // Determine icon based on notification type or use default
    let icon = '📝'; // Default notification icon
    
    if (notification.type) {
        const typeIcons = {
            'vehicle_pass_update': '🚗',
            'vehicle_pass_approved': '🎉',
            'vehicle_pass_rejected': '⚠️',
            'vehicle_pass_under_review': '👀',
            'order_update': '🛒',
            'order_confirmed': '✅',
            'order_ready': '🎉',
            'order_completed': '🏆',
            'order_cancelled': '❌',
            'sticker_assignment': '🏷️',
            'payment_reminder': '💳',
            'system': '📢',
            'promotion': '🎯',
            'success': '✅',
            'error': '❌',
            'warning': '⚠️',
            'info': 'ℹ️'
        };
        
        icon = typeIcons[notification.type] || notification.icon || icon;
    }
    
    // Extract icon from message if it starts with an emoji
    const messageMatch = notification.message?.match(/^([\u{1F600}-\u{1F64F}]|[\u{1F300}-\u{1F5FF}]|[\u{1F680}-\u{1F6FF}]|[\u{1F1E0}-\u{1F1FF}]|[\u{2600}-\u{26FF}]|[\u{2700}-\u{27BF}])/u);
    if (messageMatch) {
        icon = messageMatch[1];
    }
    
    // Determine color scheme based on priority or type
    let colorClass = 'bg-blue-500'; // Default blue
    
    if (notification.priority === 'high' || ['vehicle_pass_approved', 'order_ready', 'success'].includes(notification.type)) {
        colorClass = 'bg-green-500';
    } else if (notification.priority === 'urgent' || ['vehicle_pass_rejected', 'order_cancelled', 'error'].includes(notification.type)) {
        colorClass = 'bg-red-500';
    } else if (['warning', 'vehicle_pass_under_review'].includes(notification.type)) {
        colorClass = 'bg-yellow-500';
    }
    
    // Build action button if action URL exists
    let actionButton = '';
    if (notification.action_url && notification.action_text) {
        const baseUrl = window.APP_CONFIG?.baseUrl || window.location.origin;
        let actionUrl = notification.action_url;
        
        // Handle full URLs (legacy notifications with localhost)
        if (actionUrl.startsWith('http://') || actionUrl.startsWith('https://')) {
            // Extract path from full URL and convert to route
            const urlObj = new URL(actionUrl);
            actionUrl = urlObj.pathname;
        }
        
        // Remove leading slash for route conversion
        const route = universalRouter ? 
            universalRouter.convertLegacyUrl(actionUrl) : 
            actionUrl.replace(/^\//, '');
        
        actionButton = `
            <button 
                class="ml-3 px-3 py-1 text-xs bg-white bg-opacity-20 hover:bg-opacity-30 rounded-lg transition-all duration-200 font-medium"
                data-universal-route="${route}"
                data-notification-id="${notification.id || ''}"
                onclick="handleToastAction(this, '${toastId}')"
            >
                ${notification.action_text}
            </button>
        `;
    }
    
    // Create toast HTML with GSU Admin styling
    const toastHTML = `
        <div 
            id="${toastId}" 
            class="fixed z-50 ${config.position.includes('right') ? 'right-4' : 'left-4'} ${config.position.includes('top') ? 'top-4' : 'bottom-4'} 
                   max-w-sm w-full ${colorClass} text-white rounded-lg shadow-lg transform transition-all duration-300 ease-in-out
                   ${config.animate ? 'translate-x-full opacity-0' : ''}"
            style="min-height: 80px;"
        >
            <div class="p-4 flex items-start space-x-3">
                <!-- Icon -->
                <div class="flex-shrink-0">
                    <span class="text-2xl" role="img" aria-label="notification-icon">${icon}</span>
                </div>
                
                <!-- Content -->
                <div class="flex-1 min-w-0">
                    <!-- Title -->
                    ${notification.title ? `<h4 class="font-semibold text-sm mb-1 truncate">${notification.title}</h4>` : ''}
                    
                    <!-- Message -->
                    <p class="text-sm opacity-90 leading-relaxed">${notification.message || 'New notification'}</p>
                    
                    <!-- Time -->
                    <p class="text-xs opacity-75 mt-1">${notification.time_ago || 'Just now'}</p>
                </div>
                
                <!-- Actions -->
                <div class="flex-shrink-0 flex items-center space-x-1">
                    ${actionButton}
                    
                    ${config.closable ? `
                        <button 
                            class="ml-2 text-white hover:text-gray-200 transition-colors duration-200"
                            onclick="closeToast('${toastId}')"
                            aria-label="Close notification"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    ` : ''}
                </div>
            </div>
            
            <!-- Progress bar (optional) -->
            ${config.duration > 0 ? `
                <div class="h-1 bg-white bg-opacity-20 overflow-hidden">
                    <div class="h-full bg-white bg-opacity-40 toast-progress" style="width: 100%; transition: width ${config.duration}ms linear;"></div>
                </div>
            ` : ''}
        </div>
    `;
    
    // Add toast to DOM
    document.body.insertAdjacentHTML('beforeend', toastHTML);
    const toastElement = document.getElementById(toastId);
    
    // Animate in
    if (config.animate) {
        setTimeout(() => {
            toastElement.classList.remove('translate-x-full', 'opacity-0');
        }, 50);
    }
    
    // Start progress bar animation
    if (config.duration > 0) {
        const progressBar = toastElement.querySelector('.toast-progress');
        if (progressBar) {
            setTimeout(() => {
                progressBar.style.width = '0%';
            }, 100);
        }
    }
    
    // Auto-close after duration
    if (config.duration > 0) {
        setTimeout(() => {
            closeToast(toastId);
        }, config.duration);
    }
    
    // Play sound if enabled
    if (config.sound) {
        playNotificationSound();
    }
    
    // Mark notification as read if ID provided
    if (notification.id) {
        markNotificationAsRead(notification.id);
    }
    
    console.log('[UNIVERSAL-TOAST] Displayed notification:', notification.title || notification.message);
    
    return toastId;
}

/**
 * Close toast notification
 */
function closeToast(toastId) {
    const toast = document.getElementById(toastId);
    if (toast) {
        toast.classList.add('translate-x-full', 'opacity-0');
        setTimeout(() => {
            toast.remove();
        }, 300);
    }
}

/**
 * Handle toast action button clicks
 */
function handleToastAction(button, toastId) {
    const route = button.getAttribute('data-universal-route');
    const notificationId = button.getAttribute('data-notification-id');
    
    if (route && universalRouter) {
        // Close toast
        closeToast(toastId);
        
        // Navigate using universal router
        universalRouter.navigateToRoute(route, notificationId);
    }
}

/**
 * Play notification sound
 */
function playNotificationSound() {
    try {
        // Create audio context for notification sound
        const audioContext = new (window.AudioContext || window.webkitAudioContext)();
        const oscillator = audioContext.createOscillator();
        const gainNode = audioContext.createGain();
        
        oscillator.connect(gainNode);
        gainNode.connect(audioContext.destination);
        
        oscillator.frequency.setValueAtTime(800, audioContext.currentTime);
        oscillator.frequency.setValueAtTime(600, audioContext.currentTime + 0.1);
        
        gainNode.gain.setValueAtTime(0.1, audioContext.currentTime);
        gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.2);
        
        oscillator.start(audioContext.currentTime);
        oscillator.stop(audioContext.currentTime + 0.2);
    } catch (error) {
        console.warn('[UNIVERSAL-TOAST] Could not play notification sound:', error);
    }
}

/**
 * Mark notification as read via API
 */
async function markNotificationAsRead(notificationId) {
    try {
        const baseUrl = window.APP_CONFIG?.baseUrl || '';
        await fetch(`${baseUrl}/api/universal-notifications/mark-read/${notificationId}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            }
        });
    } catch (error) {
        console.warn('[UNIVERSAL-TOAST] Could not mark notification as read:', error);
    }
}

/**
 * Universal Notification Polling System
 * Checks for new notifications periodically
 */
class UniversalNotificationPoller {
    constructor(options = {}) {
        const baseUrl = window.APP_CONFIG?.baseUrl || '';
        this.options = {
            interval: 30000, // 30 seconds
            endpoint: `${baseUrl}/api/universal-notifications/check-recent`,
            autoStart: true,
            showToasts: true,
            updateBadges: true,
            ...options
        };
        
        this.isPolling = false;
        this.lastCheck = null;
        this.pollTimer = null;
        
        if (this.options.autoStart) {
            this.start();
        }
    }
    
    /**
     * Start polling for notifications
     */
    start() {
        if (this.isPolling) return;
        
        this.isPolling = true;
        this.lastCheck = new Date().toISOString();
        
        console.log('[NOTIFICATION-POLLER] Started polling');
        
        // Initial check
        this.checkForNotifications();
        
        // Set up interval
        this.pollTimer = setInterval(() => {
            this.checkForNotifications();
        }, this.options.interval);
    }
    
    /**
     * Stop polling
     */
    stop() {
        if (!this.isPolling) return;
        
        this.isPolling = false;
        
        if (this.pollTimer) {
            clearInterval(this.pollTimer);
            this.pollTimer = null;
        }
        
        console.log('[NOTIFICATION-POLLER] Stopped polling');
    }
    
    /**
     * Check for new notifications
     */
    async checkForNotifications() {
        try {
            const url = this.options.endpoint;
            const urlWithParams = new URL(url, window.location.origin);
            
            if (this.lastCheck) {
                urlWithParams.searchParams.set('since', this.lastCheck);
            }
            
            const response = await fetch(urlWithParams);
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            
            const data = await response.json();
            
            if (data.success) {
                // Update last check time
                this.lastCheck = data.timestamp;
                
                // Show new notifications as toasts
                if (this.options.showToasts && data.has_new && data.notifications) {
                    data.notifications.forEach(notification => {
                        showUniversalToast(notification);
                    });
                }
                
                // Update notification badges
                if (this.options.updateBadges && typeof data.unread_count !== 'undefined') {
                    this.updateNotificationBadges(data.unread_count);
                }
                
                // Trigger custom event for other components
                window.dispatchEvent(new CustomEvent('universalNotificationsUpdate', {
                    detail: data
                }));
            }
            
        } catch (error) {
            console.warn('[NOTIFICATION-POLLER] Check failed:', error);
        }
    }
    
    /**
     * Update notification badges in the UI
     */
    updateNotificationBadges(count) {
        const badges = document.querySelectorAll('[data-notification-badge]');
        
        badges.forEach(badge => {
            if (count > 0) {
                badge.textContent = count > 99 ? '99+' : count.toString();
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }
        });
    }
    
    /**
     * Force check now
     */
    async checkNow() {
        await this.checkForNotifications();
    }
}

// Global notification poller instance
let notificationPoller = null;

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    // Start notification polling if user is authenticated
    const isAuthenticated = document.body.dataset.userAuthenticated === 'true' || 
                           sessionStorage.getItem('user_logged_in') === 'true' ||
                           document.querySelector('[data-user-logged-in="true"]');
    
    if (isAuthenticated) {
        notificationPoller = new UniversalNotificationPoller();
        console.log('[UNIVERSAL-MODALS] Notification polling started');
    }
});

// Global utilities
window.showUniversalToast = showUniversalToast;
window.closeToast = closeToast;
window.UniversalNotificationPoller = UniversalNotificationPoller;

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        showUniversalToast,
        closeToast,
        UniversalNotificationPoller
    };
}
