<?php
/**
 * Universal Header Component with Notification, Messages, and Pre-Order Buttons
 * This component should be included in all user layouts
 */

// Get current user info
$currentUser = null;
$userType = null;
$isAuthenticated = false;

// Check session for different user types
if (session()->has('student_id')) {
    $currentUser = session()->get('student_id');
    $userType = 'student';
    $isAuthenticated = true;
} elseif (session()->has('admin_id')) {
    $currentUser = session()->get('admin_id');
    $userType = 'admin';
    $isAuthenticated = true;
} elseif (session()->has('cashier_id')) {
    $currentUser = session()->get('cashier_id');
    $userType = 'cashier';
    $isAuthenticated = true;
} elseif (session()->has('gsu_id')) {
    $currentUser = session()->get('gsu_id');
    $userType = 'gsu';
    $isAuthenticated = true;
}

// Get unread messages count for students
$unreadMessagesCount = 0;
if ($userType === 'student' && $currentUser) {
    try {
        $db = \Config\Database::connect();
        $result = $db->query("
            SELECT COUNT(*) as count 
            FROM student_messages 
            WHERE student_id = ? 
            AND sender_type = 'admin' 
            AND is_read = 0
        ", [$currentUser])->getRow();
        $unreadMessagesCount = $result ? (int)$result->count : 0;
    } catch (\Exception $e) {
        $unreadMessagesCount = 0;
    }
}

// Show buttons only for authenticated users
if ($isAuthenticated): ?>

<!-- Universal Modal Buttons CSS -->
<style>
.modal-button {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    background: white;
    border: 2px solid #e5e7eb;
    border-radius: 50%;
    transition: all 0.3s ease;
    cursor: pointer;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.modal-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    border-color: #3b82f6;
}

.modal-button.notification-btn:hover {
    border-color: #3b82f6;
}

.modal-button.preorder-btn:hover {
    border-color: #f97316;
}

.modal-button.messages-btn:hover {
    border-color: #10b981;
}

.modal-badge {
    position: absolute;
    top: -4px;
    right: -4px;
    min-width: 18px;
    height: 18px;
    background: #ef4444;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 10px;
    font-weight: 600;
    z-index: 1;
}

.modal-buttons-container {
    display: flex;
    gap: 8px;
    align-items: center;
    margin-left: 12px;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .modal-button {
        width: 36px;
        height: 36px;
    }
    
    .modal-badge {
        min-width: 16px;
        height: 16px;
        font-size: 9px;
    }
}
</style>

<!-- Universal Modal Buttons Container -->
<div class="modal-buttons-container">
    <!-- Notification Button (for all authenticated users) -->
    <button 
        id="notificationBtn" 
        class="modal-button notification-btn" 
        title="Notifications"
        onclick="openNotificationModal()"
    >
        <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                  d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
        <span class="notification-count-badge modal-badge hidden" data-notification-count>0</span>
    </button>

    <?php if ($userType === 'student'): ?>
    <!-- Messages Button (students only) -->
    <a 
        href="<?= base_url('/student/messages') ?>" 
        class="modal-button messages-btn" 
        title="Messages"
    >
        <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                  d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
        </svg>
        <span class="messages-count-badge modal-badge <?= $unreadMessagesCount > 0 ? '' : 'hidden' ?>" data-messages-count><?= $unreadMessagesCount ?></span>
    </a>
    
    <!-- Pre-Orders Button (students only) -->
    <button 
        id="preorderBtn" 
        class="modal-button preorder-btn" 
        title="Pre-Orders"
        onclick="openPreOrdersModal()"
    >
        <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                  d="M15 17h5l-5 5-5-5h5v-13z"/>
        </svg>
        <span class="preorder-count-badge modal-badge hidden">0</span>
    </button>
    <?php endif; ?>
</div>

<!-- Initialize JavaScript Configuration -->
<script>
// Global configuration for the modal system
window.APP_CONFIG = {
    baseUrl: '<?= base_url() ?>',
    userType: '<?= $userType ?>',
    userId: <?= $currentUser ? $currentUser : 'null' ?>,
    isAuthenticated: <?= $isAuthenticated ? 'true' : 'false' ?>,
    isStudent: <?= $userType === 'student' ? 'true' : 'false' ?>,
    isAdmin: <?= $userType === 'admin' ? 'true' : 'false' ?>,
    isCashier: <?= $userType === 'cashier' ? 'true' : 'false' ?>,
    isGSU: <?= $userType === 'gsu' ? 'true' : 'false' ?>
};

// Initialize modals when page loads
document.addEventListener('DOMContentLoaded', function() {
    console.log('🔄 [UNIVERSAL-MODALS] Initializing for user type:', window.APP_CONFIG.userType);
    
    // Load modal scripts if not already loaded
    if (typeof window.openNotificationModal === 'undefined' && !window.modalScriptsLoading) {
        window.modalScriptsLoading = true;
        const script = document.createElement('script');
        script.src = '<?= base_url('js/universal-modals.js') ?>' + '?v=' + Date.now(); // Cache busting
        script.onload = function() {
            console.log('✅ [UNIVERSAL-MODALS] Scripts loaded successfully');
            window.modalScriptsLoading = false;
        };
        script.onerror = function() {
            console.error('❌ [UNIVERSAL-MODALS] Failed to load modal scripts');
            window.modalScriptsLoading = false;
        };
        document.head.appendChild(script);
    }
    
    // Start polling for messages count (students only)
    <?php if ($userType === 'student'): ?>
    updateMessagesCount();
    setInterval(updateMessagesCount, 60000); // Check every 60 seconds to avoid rate limiting
    <?php endif; ?>
});

// Update messages count badge with rate limiting protection
// Prevent duplicate declarations when modal_buttons.php is included multiple times
if (typeof window.messagesRateLimited === 'undefined') {
    window.messagesRateLimited = false;
    window.messagesBackoff = 60000;
}

function updateMessagesCount() {
    if (!window.APP_CONFIG?.isStudent) return;
    if (window.messagesRateLimited) {
        console.log('[MESSAGES] Skipping update - rate limited');
        return;
    }
    
    fetch(window.APP_CONFIG.baseUrl + '/api/messages/unread-count', {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => {
        if (response.status === 429) {
            // Rate limited - back off
            window.messagesRateLimited = true;
            console.warn('[MESSAGES] Rate limited (429). Backing off for', window.messagesBackoff/1000, 'seconds');
            setTimeout(() => {
                window.messagesRateLimited = false;
                window.messagesBackoff = Math.min(window.messagesBackoff * 1.5, 300000); // Max 5 minutes
            }, window.messagesBackoff);
            return null;
        }
        return response.json();
    })
    .then(data => {
        if (data && data.success) {
            const badges = document.querySelectorAll('[data-messages-count]');
            badges.forEach(badge => {
                const count = data.count || 0;
                badge.textContent = count;
                if (count > 0) {
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }
            });
        }
    })
    .catch(error => {
        console.warn('[MESSAGES] Error fetching unread count:', error);
    });
}

// Expose function globally
window.updateMessagesCount = updateMessagesCount;
</script>

<?php endif; ?>