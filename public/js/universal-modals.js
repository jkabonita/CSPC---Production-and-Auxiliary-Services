/**
 * Universal Modal System for Pre-Orders and Notifications
 * Supports all user types: student, admin, cashier, gsu
 */

// Prevent script from running multiple times
if (!window.universalModalsLoaded) {
    window.universalModalsLoaded = true;

// Global modal variables
var notificationModal = null;
var preOrdersModal = null;
var currentUser = null;
var universalLastNotificationCheck = new Date().toISOString(); // Renamed to avoid conflicts
var notificationSoundEnabled = true;
var notificationSound = null;
var shownNotificationIds = new Set(); // Track shown notifications to prevent duplicates
var notificationPollInterval = 60000; // 60 seconds default (was 2 seconds - too aggressive for free hosting)
var notificationPollTimer = null;
var isRateLimited = false;
var rateLimitBackoff = 60000; // Start with 60 seconds backoff

// Initialize the modal system
document.addEventListener('DOMContentLoaded', function() {
    initializeModalSystem();
    loadUserInfo();
    
    // Only initialize notifications and polling if user is authenticated
    if (currentUser && currentUser.authenticated) {
        initializeNotificationSound();
        updateCounts();
        
        // Start notification polling with adaptive interval (60 seconds to avoid rate limiting)
        startNotificationPolling();
        console.log('[UNIVERSAL-MODALS] User authenticated, notifications enabled');
    } else {
        console.log('[UNIVERSAL-MODALS] User not authenticated, notifications disabled');
    }
});

/**
 * Start notification polling with adaptive interval
 */
function startNotificationPolling() {
    // Clear existing timer if any
    if (notificationPollTimer) {
        clearInterval(notificationPollTimer);
    }
    
    // Use adaptive polling - longer intervals on free hosting to avoid 429 errors
    notificationPollTimer = setInterval(checkForNewNotifications, notificationPollInterval);
    console.log('[UNIVERSAL-MODALS] Notification polling started with interval:', notificationPollInterval / 1000, 'seconds');
}

/**
 * Handle rate limiting with exponential backoff
 */
function handleRateLimit() {
    if (isRateLimited) return;
    
    isRateLimited = true;
    console.warn('[UNIVERSAL-MODALS] Rate limited (429). Backing off for', rateLimitBackoff / 1000, 'seconds');
    
    // Clear current timer
    if (notificationPollTimer) {
        clearInterval(notificationPollTimer);
    }
    
    // Wait for backoff period, then resume with longer interval
    setTimeout(() => {
        isRateLimited = false;
        // Increase polling interval to avoid future rate limits (max 5 minutes)
        notificationPollInterval = Math.min(notificationPollInterval * 1.5, 300000);
        rateLimitBackoff = Math.min(rateLimitBackoff * 2, 300000); // Double backoff, max 5 minutes
        startNotificationPolling();
        console.log('[UNIVERSAL-MODALS] Resuming polling with interval:', notificationPollInterval / 1000, 'seconds');
    }, rateLimitBackoff);
}

/**
 * Initialize modal system
 */
function initializeModalSystem() {
    // Create modal containers
    createModalContainers();
    
    // Add modal button event listeners
    setupModalButtons();
    
    // Close modals when clicking outside
    document.addEventListener('click', function(event) {
        if (event.target.classList.contains('modal-backdrop')) {
            closeAllModals();
        }
    });
    
    // Close modals with Escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeAllModals();
        }
    });
}

/**
 * Create modal containers in DOM
 */
function createModalContainers() {
    // Create notification modal container
    if (!document.getElementById('notificationModal')) {
        const notificationModalHTML = `
            <div id="notificationModal" class="modal-backdrop fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
                <div class="flex items-center justify-center min-h-screen p-4">
                    <div id="notificationModalContent" class="modal-content">
                        <!-- Content will be loaded here -->
                    </div>
                </div>
            </div>
        `;
        document.body.insertAdjacentHTML('beforeend', notificationModalHTML);
    }
    
    // Create pre-orders modal container
    if (!document.getElementById('preOrdersModal')) {
        const preOrdersModalHTML = `
            <div id="preOrdersModal" class="modal-backdrop fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
                <div class="flex items-center justify-center min-h-screen p-4">
                    <div id="preOrdersModalContent" class="modal-content">
                        <!-- Content will be loaded here -->
                    </div>
                </div>
            </div>
        `;
        document.body.insertAdjacentHTML('beforeend', preOrdersModalHTML);
    }
}

/**
 * Setup modal button event listeners
 */
function setupModalButtons() {
    // Notification button
    const notificationBtn = document.getElementById('notificationBtn');
    if (notificationBtn) {
        notificationBtn.addEventListener('click', function(e) {
            e.preventDefault();
            openNotificationModal();
        });
    }
    
    // Pre-orders button
    const preOrdersBtn = document.getElementById('preorderBtn');
    if (preOrdersBtn) {
        preOrdersBtn.addEventListener('click', function(e) {
            e.preventDefault();
            openPreOrdersModal();
        });
    }
}

/**
 * Load current user information
 */
function loadUserInfo() {
    // Detect user type from global configuration
    const userTypeElement = document.body.dataset.userType || document.querySelector('[data-user-type]')?.dataset.userType;
    
    if (userTypeElement) {
        currentUser = {
            type: userTypeElement,
            authenticated: true
        };
        console.log('🔄 [UNIVERSAL-MODALS] Initializing for user type:', currentUser.type);
    } else if (typeof window.APP_CONFIG !== 'undefined' && window.APP_CONFIG.userType) {
        // Check if user is actually authenticated (has valid student/admin/cashier ID)
        const isAuthenticated = window.APP_CONFIG.isAuthenticated || 
                                window.APP_CONFIG.isStudent || 
                                window.APP_CONFIG.isAdmin || 
                                window.APP_CONFIG.isCashier ||
                                (window.APP_CONFIG.studentId && window.APP_CONFIG.studentId > 0) ||
                                (window.APP_CONFIG.userId && window.APP_CONFIG.userId > 0);
        
        currentUser = {
            type: window.APP_CONFIG.userType,
            id: window.APP_CONFIG.userId || window.APP_CONFIG.studentId,
            authenticated: !!isAuthenticated
        };
        console.log('🔄 [UNIVERSAL-MODALS] Initializing for user type:', currentUser.type, 'authenticated:', currentUser.authenticated);
    } else {
        console.log('🔄 [UNIVERSAL-MODALS] Initializing for guest user (not authenticated)');
        currentUser = {
            type: 'guest',
            authenticated: false
        };
    }
}

/**
 * Initialize notification sound
 */
function initializeNotificationSound() {
    try {
        // Create audio element for notification sound
        notificationSound = new Audio();
        
        // Try to load a notification sound (you can replace this with your preferred sound)
        // Using a data URL for a simple beep sound
        const audioContext = new (window.AudioContext || window.webkitAudioContext)();
        const oscillator = audioContext.createOscillator();
        const gainNode = audioContext.createGain();
        
        // Create a simple notification beep
        const createNotificationBeep = () => {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            oscillator.frequency.setValueAtTime(800, audioContext.currentTime); // 800 Hz
            oscillator.frequency.setValueAtTime(600, audioContext.currentTime + 0.1); // 600 Hz after 0.1s
            
            gainNode.gain.setValueAtTime(0, audioContext.currentTime);
            gainNode.gain.linearRampToValueAtTime(0.3, audioContext.currentTime + 0.01);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.3);
        };
        
        // Store the beep function for later use
        window.playNotificationSound = createNotificationBeep;
        
        console.log('[UNIVERSAL-MODALS] Notification sound initialized');
    } catch (error) {
        console.warn('[UNIVERSAL-MODALS] Failed to initialize notification sound:', error);
        // Fallback: disable sound notifications
        notificationSoundEnabled = false;
    }
}

/**
 * Play notification sound
 */
function playNotificationSound() {
    if (!notificationSoundEnabled) return;
    
    try {
        if (window.playNotificationSound) {
            window.playNotificationSound();
        }
    } catch (error) {
        console.warn('[UNIVERSAL-MODALS] Failed to play notification sound:', error);
    }
}

/**
 * Toggle notification sound on/off
 */
function toggleNotificationSound() {
    notificationSoundEnabled = !notificationSoundEnabled;
    localStorage.setItem('notificationSoundEnabled', notificationSoundEnabled.toString());
    
    if (window.Utils?.showToast) {
        const message = notificationSoundEnabled ? 'Notification sounds enabled' : 'Notification sounds disabled';
        window.Utils.showToast(message, 'info');
    }
    
    // Test sound if enabling
    if (notificationSoundEnabled) {
        setTimeout(() => playNotificationSound(), 100);
    }
}

/**
 * Escape HTML to prevent XSS
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

/**
 * Check for new notifications and play sound if found
 */
async function checkForNewNotifications() {
    // Skip if user not authenticated
    if (!currentUser || !currentUser.authenticated) {
        console.log('[UNIVERSAL-MODALS] Skipping notification check - user not authenticated');
        return;
    }
    
    // Skip if rate limited
    if (isRateLimited) {
        console.log('[UNIVERSAL-MODALS] Skipping notification check - rate limited');
        return;
    }
    
    try {
        const currentHost = window.location.protocol + '//' + window.location.host;
        const response = await fetch(currentHost + '/api/universal-notifications/check-recent?since=' + encodeURIComponent(universalLastNotificationCheck), {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        });
        
        // Handle rate limiting
        if (response.status === 429) {
            handleRateLimit();
            return;
        }
        
        if (response.ok) {
            const responseText = await response.text();
            try {
                const data = JSON.parse(responseText);
                if (data.success) {
                    const hasNewNotifications = data.has_new && data.notifications.length > 0;
                    
                    // Update counts
                    if (data.unread_count !== undefined) {
                        updateNotificationBadge(data.unread_count);
                    }
                    
                    // Show GSU-style toast notifications for new notifications (prevent duplicates)
                    if (hasNewNotifications) {
                        let newNotificationsCount = 0;
                        
                        data.notifications.forEach(notification => {
                            // Only show if we haven't shown this notification yet
                            const notifKey = `${notification.id}_${notification.created_at}`;
                            if (!shownNotificationIds.has(notifKey)) {
                                showUniversalToast(notification);
                                shownNotificationIds.add(notifKey);
                                newNotificationsCount++;
                            }
                        });
                        
                        // Play notification sound only if there were actually new notifications shown
                        if (newNotificationsCount > 0 && notificationSoundEnabled) {
                            playNotificationSound();
                            
                            // Show desktop notification if permissions granted
                            if (Notification.permission === 'granted') {
                                const latestNotification = data.notifications[0];
                                new Notification(latestNotification.title || 'New Notification', {
                                    body: latestNotification.message || 'You have a new notification',
                                    icon: '/favicon.ico',
                                    tag: 'prodaxsys-notification'
                                });
                            }
                            
                            console.log('[UNIVERSAL-MODALS] New notifications detected:', newNotificationsCount);
                        }
                    }
                    
                    // Update last check time
                    universalLastNotificationCheck = data.timestamp;
                }
            } catch (parseError) {
                console.warn('[UNIVERSAL-MODALS] Failed to parse notification check response:', parseError);
            }
        }
    } catch (error) {
        console.warn('[UNIVERSAL-MODALS] Error checking for new notifications:', error);
    }
    
    // Also update pre-orders count
    await updatePreOrdersCount();
}

/**
 * Show GSU Admin-style toast notification
 */
function showUniversalToast(notification) {
    // Create toast container if it doesn't exist
    let toastContainer = document.getElementById('universal-toast-container');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.id = 'universal-toast-container';
        toastContainer.className = 'fixed top-4 right-4 z-50 space-y-2';
        document.body.appendChild(toastContainer);
    }
    
    // Determine notification type and styling
    let bgColor = 'bg-blue-600';
    let icon = '🔔'; // Default bell icon
    
    if (notification.type) {
        if (notification.type.includes('success') || notification.type.includes('approved')) {
            bgColor = 'bg-green-600';
            icon = '✅'; // Check mark
        } else if (notification.type.includes('warning') || notification.type.includes('pending')) {
            bgColor = 'bg-amber-500';
            icon = '⚠️'; // Warning
        } else if (notification.type.includes('error') || notification.type.includes('rejected')) {
            bgColor = 'bg-red-600';
            icon = '❌'; // X mark
        } else if (notification.type.includes('vehicle_pass')) {
            bgColor = 'bg-purple-600';
            icon = '🚗'; // Car
        }
    }
    
    // Create toast element (GSU Admin style)
    const toast = document.createElement('div');
    toast.className = `${bgColor} text-white px-6 py-4 rounded-xl shadow-lg transform translate-x-full transition-all duration-300 max-w-96 backdrop-blur-sm`;
    
    toast.innerHTML = `
        <div class="flex items-center space-x-3">
            <span class="text-lg">${icon}</span>
            <div class="flex-1">
                <p class="font-medium text-sm">${escapeHtml(notification.title || 'New Notification')}</p>
                ${notification.message ? `<p class="text-xs opacity-90 mt-1">${escapeHtml(notification.message)}</p>` : ''}
            </div>
            <button onclick="this.parentElement.parentElement.remove()" class="text-white/75 hover:text-white transition-colors">
                <span class="text-sm">✕</span>
            </button>
        </div>
    `;
    
    toastContainer.appendChild(toast);
    
    // Animate in (slide from right)
    setTimeout(() => toast.classList.remove('translate-x-full'), 100);
    
    // Auto-close after 8 seconds
    setTimeout(() => {
        toast.classList.add('translate-x-full');
        setTimeout(() => toast.remove(), 300);
    }, 8000);
}

/**
 * Request notification permission
 */
function requestNotificationPermission() {
    if ('Notification' in window && Notification.permission === 'default') {
        Notification.requestPermission().then(permission => {
            console.log('[UNIVERSAL-MODALS] Notification permission:', permission);
            if (permission === 'granted' && window.Utils?.showToast) {
                window.Utils.showToast('Desktop notifications enabled', 'success');
            }
        });
    }
}

/**
* Open notification modal
*/
async function openNotificationModal() {
// Check if user is authenticated
if (!currentUser || !currentUser.authenticated) {
    console.log('[UNIVERSAL-MODALS] Cannot open notifications - user not authenticated');
    // Optionally redirect to login or show message
    if (window.Utils?.showToast) {
        window.Utils.showToast('Please sign in to view notifications', 'info');
    }
    return;
}

let modal = document.getElementById('notificationModal');

// Create modal if it doesn't exist
if (!modal) {
createModalContainers();
modal = document.getElementById('notificationModal');
}

const content = document.getElementById('notificationModalContent');
if (!content) {
console.error('[UNIVERSAL-MODALS] Notification modal content not found');
return;
}

// Show loading state
content.innerHTML = `
<div class="bg-white rounded-lg shadow-lg max-w-md w-full max-h-96">
<div class="p-6 border-b border-gray-200">
<div class="flex items-center justify-between">
<h3 class="text-lg font-semibold text-gray-900">Notifications</h3>
<button onclick="closeNotificationModal()" class="text-gray-400 hover:text-gray-600">
<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
<path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
</svg>
</button>
</div>
</div>
<div class="p-8 text-center">
<div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500 mx-auto"></div>
<p class="mt-4 text-gray-600">Loading notifications...</p>
</div>
</div>
`;

modal.classList.remove('hidden');

try {
// Use new unified API endpoint for notifications
const currentHost = window.location.protocol + '//' + window.location.host;
const apiUrl = currentHost + '/api/universal-notifications/?limit=20';
console.log('[UNIVERSAL-MODALS] Fetching notifications from:', apiUrl);

const response = await fetch(apiUrl, {
method: 'GET',
headers: {
'X-Requested-With': 'XMLHttpRequest',
'Accept': 'application/json'
}
});

console.log('[UNIVERSAL-MODALS] Notifications response status:', response.status);
console.log('[UNIVERSAL-MODALS] Notifications response headers:', Object.fromEntries(response.headers.entries()));

// Get response text first to debug
const responseText = await response.text();
console.log('[UNIVERSAL-MODALS] Raw notifications response:', responseText.substring(0, 500));
        console.log('[UNIVERSAL-MODALS] Full API response length:', responseText.length);

let data;
try {
data = JSON.parse(responseText);
} catch (parseError) {
console.error('[UNIVERSAL-MODALS] JSON parse error:', parseError);
console.error('[UNIVERSAL-MODALS] Full response text:', responseText);
throw new Error('Server returned invalid JSON response');
}

console.log('[UNIVERSAL-MODALS] Parsed notifications data:', {
            success: data.success,
            notificationCount: data.notifications ? data.notifications.length : 0,
            totalUnread: data.total_unread,
            userType: data.user_type,
            timestamp: data.timestamp
        });
        
        if (data.success && data.notifications) {
// Build notification modal HTML
    let notificationHTML = '';

console.log('[UNIVERSAL-MODALS] Processing', data.notifications.length, 'notifications');
            
            if (data.notifications.length === 0) {
notificationHTML = `
            <div class="p-8 text-center">
        <div class="text-gray-500 mb-4">
        <svg class="w-12 h-12 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
</svg>
</div>
        <p class="text-gray-700 mb-4">No notifications</p>
                <button onclick="closeNotificationModal()" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600">
                            Close
                        </button>
                    </div>
                `;
            } else {
            // Create notification items
            data.notifications.forEach(notification => {
            const timeAgo = formatTimeAgo(notification.created_at);
        const isUnread = !notification.is_read;
    
            let actionButton = '';
                    if (notification.action_url && notification.action_text) {
                        actionButton = `
                            <a href="${notification.action_url}" class="inline-flex items-center px-3 py-1 text-sm bg-blue-500 text-white rounded hover:bg-blue-600 transition-colors">
                        ${notification.action_text}
                                <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                        `;
                    }
                    
                    notificationHTML += `
                        <div class="notification-item border-b border-gray-100 p-4 hover:bg-gray-50 ${isUnread ? 'bg-blue-50' : ''}" data-notification-id="${notification.id}">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <div class="flex items-center space-x-2 mb-1">
                                        <h4 class="font-medium text-gray-900 ${isUnread ? 'font-semibold' : ''}">${notification.title}</h4>
                                        ${isUnread ? '<span class="w-2 h-2 bg-blue-500 rounded-full"></span>' : ''}
                                    </div>
                                    <p class="text-gray-600 text-sm mb-2">${notification.message}</p>
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs text-gray-400">${timeAgo}</span>
                                        ${actionButton}
                                    </div>
                                </div>
                                ${isUnread ? `<button onclick="markNotificationAsRead(${notification.id})" class="ml-2 text-gray-400 hover:text-gray-600" title="Mark as read">✓</button>` : ''}
                            </div>
                        </div>
                    `;
                });
                
                // Add "Mark all as read" button if there are unread notifications
                if (data.total_unread > 0) {
                    notificationHTML += `
                        <div class="p-4 border-t border-gray-200 bg-gray-50">
                            <button onclick="markAllAsRead()" class="w-full px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors">
                                Mark All as Read (${data.total_unread})
                            </button>
                        </div>
                    `;
                }
            }
            
            content.innerHTML = `
                <div class="bg-white rounded-lg shadow-lg max-w-md w-full max-h-96">
                    <div class="p-6 border-b border-gray-200">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-semibold text-gray-900">Notifications ${data.total_unread > 0 ? `(${data.total_unread} unread)` : ''}</h3>
                            <div class="flex items-center space-x-2">
                                <button onclick="toggleNotificationSound()" class="text-gray-400 hover:text-gray-600" title="Toggle sound">
                                    <svg class="w-5 h-5" fill="${notificationSoundEnabled ? 'currentColor' : 'none'}" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072M18.364 5.636a9 9 0 010 12.728M12 6L8 10H6a2 2 0 00-2 2v0a2 2 0 002 2h2l4 4V6z"/>
                                    </svg>
                                </button>
                                <button onclick="closeNotificationModal()" class="text-gray-400 hover:text-gray-600">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="overflow-y-auto max-h-80">
                        ${notificationHTML}
                    </div>
                </div>
            `;
        } else {
            content.innerHTML = `
                <div class="bg-white rounded-lg shadow-lg max-w-md w-full max-h-96">
                    <div class="p-6 border-b border-gray-200">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-semibold text-gray-900">Notifications</h3>
                            <button onclick="closeNotificationModal()" class="text-gray-400 hover:text-gray-600">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="p-8 text-center">
                        <div class="text-gray-500 mb-4">
                            <svg class="w-12 h-12 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                        </div>
                        <p class="text-gray-700 mb-4">${data.message || 'No new notifications'}</p>
                        <button onclick="closeNotificationModal()" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600">
                            Close
                        </button>
                    </div>
                </div>
            `;
        }
} catch (error) {
console.error('[UNIVERSAL-MODALS] Error loading notification modal:', error);
content.innerHTML = `
<div class="bg-white rounded-lg shadow-lg max-w-md w-full max-h-96">
    <div class="p-6 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-semibold text-gray-900">Notifications</h3>
                    <button onclick="closeNotificationModal()" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                            </svg>
                        </button>
                    </div>
                </div>
                <div class="p-8 text-center">
                    <div class="text-red-500 mb-4">
                        <svg class="w-12 h-12 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <p class="text-gray-700 mb-4">Error loading notifications: ${error.message}</p>
                    <button onclick="closeNotificationModal()" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600">
                        Close
                    </button>
                </div>
            </div>
        `;
    }
}

/**
 * Open pre-orders modal (students only)
 */
async function openPreOrdersModal() {
    let modal = document.getElementById('preOrdersModal');
    
    // Create modal if it doesn't exist
    if (!modal) {
        createModalContainers();
        modal = document.getElementById('preOrdersModal');
    }
    
    const content = document.getElementById('preOrdersModalContent');
    if (!content) {
        console.error('[UNIVERSAL-MODALS] Pre-orders modal content not found');
        return;
    }
    
    // Show loading state
    content.innerHTML = `
        <div class="bg-white rounded-lg shadow-lg max-w-md w-full max-h-96">
            <div class="p-6 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-900">My Pre-Orders</h3>
                    <button onclick="closePreOrdersModal()" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                        </svg>
                    </button>
                </div>
            </div>
            <div class="p-8 text-center">
                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-orange-500 mx-auto"></div>
                <p class="mt-4 text-gray-600">Loading pre-orders...</p>
            </div>
        </div>
    `;
    
    modal.classList.remove('hidden');
    
    try {
        const currentHost = window.location.protocol + '//' + window.location.host;
        const response = await fetch(currentHost + '/api/pre-orders/modal', {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        });
        
        const responseText = await response.text();
        let data;
        try {
            data = JSON.parse(responseText);
        } catch (parseError) {
            console.error('[UNIVERSAL-MODALS] JSON parse error:', parseError);
            throw new Error('Server returned invalid JSON response');
        }
        
        if (data.success) {
            content.innerHTML = data.html;
        } else {
            content.innerHTML = `
                <div class="bg-white rounded-lg shadow-lg max-w-md w-full max-h-96">
                    <div class="p-6 border-b border-gray-200">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-semibold text-gray-900">My Pre-Orders</h3>
                            <button onclick="closePreOrdersModal()" class="text-gray-400 hover:text-gray-600">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="p-8 text-center">
                        <div class="text-orange-500 mb-4">
                            <svg class="w-12 h-12 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5-5-5h5v-13z"/>
                            </svg>
                        </div>
                        <p class="text-gray-700 mb-4">${data.message || 'No pre-orders found'}</p>
                        <button onclick="closePreOrdersModal()" class="px-4 py-2 bg-orange-500 text-white rounded-lg hover:bg-orange-600">
                            Close
                        </button>
                    </div>
                </div>
            `;
        }
    } catch (error) {
        console.error('[UNIVERSAL-MODALS] Error loading pre-orders modal:', error);
        content.innerHTML = `
            <div class="bg-white rounded-lg shadow-lg max-w-md w-full max-h-96">
                <div class="p-6 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-900">My Pre-Orders</h3>
                        <button onclick="closePreOrdersModal()" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                            </svg>
                        </button>
                    </div>
                </div>
                <div class="p-8 text-center">
                    <div class="text-red-500 mb-4">
                        <svg class="w-12 h-12 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <p class="text-gray-700 mb-4">Error loading pre-orders: ${error.message}</p>
                    <button onclick="closePreOrdersModal()" class="px-4 py-2 bg-orange-500 text-white rounded-lg hover:bg-orange-600">
                        Close
                    </button>
                </div>
            </div>
        `;
    }
}

/**
 * Close notification modal
 */
function closeNotificationModal() {
    const modal = document.getElementById('notificationModal');
    modal.classList.add('hidden');
}

/**
 * Close pre-orders modal
 */
function closePreOrdersModal() {
    const modal = document.getElementById('preOrdersModal');
    modal.classList.add('hidden');
}

/**
 * Close all modals
 */
function closeAllModals() {
    closeNotificationModal();
    closePreOrdersModal();
}

/**
 * Update notification and wishlist counts
 */
async function updateCounts() {
    // Skip if user not authenticated
    if (!currentUser || !currentUser.authenticated) {
        console.log('[UNIVERSAL-MODALS] Skipping count update - user not authenticated');
        return;
    }
    
    // Update notification count
    try {
        const currentHost = window.location.protocol + '//' + window.location.host;
        const notificationResponse = await fetch(currentHost + '/api/universal-notifications/unread-count', {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        });
        
        if (notificationResponse.ok) {
            const responseText = await notificationResponse.text();
            try {
                const notificationData = JSON.parse(responseText);
                if (notificationData.success) {
                    updateNotificationBadge(notificationData.count);
                }
            } catch (parseError) {
                console.warn('[UNIVERSAL-MODALS] Failed to parse notification count response:', parseError);
            }
        }
    } catch (error) {
        console.warn('[UNIVERSAL-MODALS] Error updating notification count:', error);
    }
    
    // Update pre-orders count
    await updatePreOrdersCount();
}

/**
 * Update pre-orders count separately
 */
async function updatePreOrdersCount() {
    // Skip if rate limited
    if (isRateLimited) return;
    
    // Update pre-orders count (for students only)
    if (currentUser?.type === 'student') {
        try {
            const currentHost = window.location.protocol + '//' + window.location.host;
            const preOrdersResponse = await fetch(currentHost + '/api/pre-orders/count', {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            
            // Handle rate limiting
            if (preOrdersResponse.status === 429) {
                handleRateLimit();
                return;
            }
            
            if (preOrdersResponse.ok) {
                const responseText = await preOrdersResponse.text();
                try {
                    const preOrdersData = JSON.parse(responseText);
                    if (preOrdersData.success) {
                        // Fix the property name from 'preorders_count' to 'pre_orders_count'
                        updatePreOrdersBadge(preOrdersData.pre_orders_count || 0);
                    }
                } catch (parseError) {
                    console.warn('[UNIVERSAL-MODALS] Failed to parse pre-orders count response:', parseError);
                }
            }
        } catch (error) {
            console.warn('[UNIVERSAL-MODALS] Error updating pre-orders count:', error);
        }
    }
}

/**
 * Format time ago helper function
 */
function formatTimeAgo(dateString) {
    const now = new Date();
    const date = new Date(dateString);
    const diffInSeconds = Math.floor((now - date) / 1000);
    
    if (diffInSeconds < 60) return 'Just now';
    if (diffInSeconds < 3600) return `${Math.floor(diffInSeconds / 60)}m ago`;
    if (diffInSeconds < 86400) return `${Math.floor(diffInSeconds / 3600)}h ago`;
    if (diffInSeconds < 2592000) return `${Math.floor(diffInSeconds / 86400)}d ago`;
    
    return date.toLocaleDateString();
}

/**
 * Mark single notification as read
 */
async function markNotificationAsRead(notificationId) {
    try {
        const currentHost = window.location.protocol + '//' + window.location.host;
        const response = await fetch(currentHost + `/api/universal-notifications/mark-read/${notificationId}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const responseText = await response.text();
        let data;
        try {
            data = JSON.parse(responseText);
        } catch (parseError) {
            console.error('[UNIVERSAL-MODALS] JSON parse error:', parseError);
            throw new Error('Server returned invalid JSON response');
        }
        
        if (data.success) {
            // Update the notification item in the modal
            const notificationItem = document.querySelector(`[data-notification-id="${notificationId}"]`);
            if (notificationItem) {
                notificationItem.classList.remove('bg-blue-50');
                const title = notificationItem.querySelector('h4');
                if (title) title.classList.remove('font-semibold');
                const unreadDot = notificationItem.querySelector('.bg-blue-500');
                if (unreadDot) unreadDot.remove();
                const markReadBtn = notificationItem.querySelector('button[title="Mark as read"]');
                if (markReadBtn) markReadBtn.remove();
            }
            
            // Update notification count
            if (data.unread_count !== undefined) {
                updateNotificationBadge(data.unread_count);
            }
            
            console.log('[UNIVERSAL-MODALS] Notification marked as read successfully');
        } else {
            throw new Error(data.message || 'Failed to mark notification as read');
        }
    } catch (error) {
        console.error('[UNIVERSAL-MODALS] Error marking notification as read:', error);
        
        if (window.Utils?.showToast) {
            window.Utils.showToast('Failed to mark notification as read: ' + error.message, 'error');
        }
    }
}

/**
 * Update notification badge
 */
function updateNotificationBadge(count) {
    const badges = document.querySelectorAll('.notification-count-badge');
    badges.forEach(badge => {
        if (count > 0) {
            badge.textContent = count > 99 ? '99+' : count;
            badge.classList.remove('hidden');
        } else {
            badge.classList.add('hidden');
        }
    });
}

/**
 * Update pre-orders badge
 */
function updatePreOrdersBadge(count) {
    const badges = document.querySelectorAll('.preorder-count-badge');
    badges.forEach(badge => {
        if (count > 0) {
            badge.textContent = count > 99 ? '99+' : count;
            badge.classList.remove('hidden');
        } else {
            badge.classList.add('hidden');
        }
    });
}

/**
 * Reload notification modal
 */
function loadNotificationModal() {
    if (document.getElementById('notificationModal').classList.contains('hidden')) {
        return;
    }
    openNotificationModal();
}

/**
 * Reload pre-orders modal
 */
function loadPreOrdersModal() {
    if (document.getElementById('preOrdersModal').classList.contains('hidden')) {
        return;
    }
    openPreOrdersModal();
}

/**
 * Toggle pre-order notification for a specific product
 */
function togglePreOrderNotification(productId) {
    if (!productId) return;
    
    console.log('[UNIVERSAL-MODALS] Toggling pre-order notification for product:', productId);
    
    const currentHost = window.location.protocol + '//' + window.location.host;
    
    fetch(currentHost + '/student/pre-orders/toggle-notification', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ product_id: productId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update notification icon
            const notificationBtn = document.querySelector(`[data-product-id="${productId}"] button[onclick*="togglePreOrderNotification"]`);
            if (notificationBtn) {
                const svg = notificationBtn.querySelector('svg');
                if (data.notify_when_available) {
                    svg.setAttribute('fill', 'currentColor');
                    notificationBtn.className = notificationBtn.className.replace('text-gray-400', 'text-blue-600');
                    notificationBtn.title = 'Disable notifications';
                } else {
                    svg.setAttribute('fill', 'none');
                    notificationBtn.className = notificationBtn.className.replace('text-blue-600', 'text-gray-400');
                    notificationBtn.title = 'Enable notifications';
                }
            }
            
            if (window.Utils?.showToast) {
                window.Utils.showToast(data.message, 'success');
            }
        } else {
            if (window.Utils?.showToast) {
                window.Utils.showToast(data.message || 'Failed to update notification preference', 'error');
            }
        }
    })
    .catch(error => {
        console.error('[UNIVERSAL-MODALS] Error toggling notification:', error);
        if (window.Utils?.showToast) {
            window.Utils.showToast('Failed to update notification preference', 'error');
        }
    });
}

/**
 * Add product to pre-orders
 */
function addToPreOrders(productId) {
    if (!productId) return;
    
    console.log('[UNIVERSAL-MODALS] Adding product to pre-orders:', productId);
    
    const currentHost = window.location.protocol + '//' + window.location.host;
    
    fetch(currentHost + '/student/pre-orders/add', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ product_id: productId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateCounts(); // Update badge count
            if (window.Utils?.showToast) {
                window.Utils.showToast(data.message, 'success');
            }
        } else {
            if (window.Utils?.showToast) {
                window.Utils.showToast(data.message || 'Failed to add to pre-orders', 'error');
            }
        }
    })
    .catch(error => {
        console.error('[UNIVERSAL-MODALS] Error adding to pre-orders:', error);
        if (window.Utils?.showToast) {
            window.Utils.showToast('Failed to add to pre-orders', 'error');
        }
    });
}

/**
 * Remove product from pre-orders
 */
function removeFromPreOrders(productId) {
    if (!productId) return;
    
    console.log('[UNIVERSAL-MODALS] Removing product from pre-orders:', productId);
    
    const currentHost = window.location.protocol + '//' + window.location.host;
    
    fetch(currentHost + '/student/pre-orders/remove', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ product_id: productId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateCounts(); // Update badge count
            if (window.Utils?.showToast) {
                window.Utils.showToast(data.message, 'success');
            }
        } else {
            if (window.Utils?.showToast) {
                window.Utils.showToast(data.message || 'Failed to remove from pre-orders', 'error');
            }
        }
    })
    .catch(error => {
        console.error('[UNIVERSAL-MODALS] Error removing from pre-orders:', error);
        if (window.Utils?.showToast) {
            window.Utils.showToast('Failed to remove from pre-orders', 'error');
        }
    });
}

/**
 * Mark all notifications as read
 */
async function markAllAsRead() {
    try {
        const currentHost = window.location.protocol + '//' + window.location.host;
        const response = await fetch(currentHost + '/api/universal-notifications/mark-all-read', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const responseText = await response.text();
        let data;
        try {
            data = JSON.parse(responseText);
        } catch (parseError) {
            console.error('[UNIVERSAL-MODALS] JSON parse error:', parseError);
            throw new Error('Server returned invalid JSON response');
        }
        
        if (data.success) {
            // Close notification modal
            closeNotificationModal();
            
            // Update notification count to 0
            updateNotificationBadge(0);
            
            // Show success message if toast utility is available
            if (window.Utils?.showToast) {
                window.Utils.showToast('All notifications marked as read', 'success');
            }
            
            console.log('[UNIVERSAL-MODALS] All notifications marked as read successfully');
        } else {
            throw new Error(data.message || 'Failed to mark notifications as read');
        }
    } catch (error) {
        console.error('[UNIVERSAL-MODALS] Error marking all notifications as read:', error);
        
        // Show error message if toast utility is available
        if (window.Utils?.showToast) {
            window.Utils.showToast('Failed to mark notifications as read: ' + error.message, 'error');
        } else {
            alert('Failed to mark notifications as read: ' + error.message);
        }
    }
}

// Make functions globally available
window.openNotificationModal = openNotificationModal;
window.closeNotificationModal = closeNotificationModal;
window.openPreOrdersModal = openPreOrdersModal;
window.closePreOrdersModal = closePreOrdersModal;
window.updateCounts = updateCounts;
window.loadNotificationModal = loadNotificationModal;
window.loadPreOrdersModal = loadPreOrdersModal;
window.togglePreOrderNotification = togglePreOrderNotification;
window.addToPreOrders = addToPreOrders;
window.removeFromPreOrders = removeFromPreOrders;
window.markAllAsRead = markAllAsRead;
window.markNotificationAsRead = markNotificationAsRead;
window.toggleNotificationSound = toggleNotificationSound;
window.playNotificationSound = playNotificationSound;
window.requestNotificationPermission = requestNotificationPermission;
window.checkForNewNotifications = checkForNewNotifications;
window.showUniversalToast = showUniversalToast;
window.escapeHtml = escapeHtml;

} // End of universalModalsLoaded check