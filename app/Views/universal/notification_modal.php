<!-- Simple Notification Modal with Scrollable Content -->
<div class="bg-white rounded-lg shadow-lg max-w-sm w-full max-h-96 overflow-hidden">
    <!-- Header -->
    <div class="p-4 border-b border-gray-200">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-900">Notifications</h3>
            <div class="flex items-center space-x-2">
                <span class="text-sm text-gray-500"><?= date('M Y') ?></span>
                <button onclick="closeNotificationModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                    </svg>
                </button>
            </div>
        </div>
    </div>
    
    <!-- Scrollable Content -->
    <div class="overflow-y-auto max-h-80">
        <?php if (!empty($notifications)): ?>
            <?php foreach ($notifications as $notification): ?>
                <div class="p-4 border-b border-gray-100 hover:bg-gray-50 transition-colors duration-200 <?= $notification['is_read'] ? 'opacity-60' : '' ?>">
                    <div class="flex items-start space-x-3">
                        <!-- Notification Icon based on type -->
                        <div class="flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center
                            <?php 
                            switch($notification['type']) {
                                case 'order_update':
                                case 'new_order':
                                    echo 'bg-blue-100 text-blue-600';
                                    break;
                                case 'stock_alert':
                                case 'low_stock':
                                case 'inventory_alert':
                                    echo 'bg-orange-100 text-orange-600';
                                    break;
                                case 'vehicle_pass':
                                    echo 'bg-indigo-100 text-indigo-600';
                                    break;
                                case 'payment_received':
                                    echo 'bg-green-100 text-green-600';
                                    break;
                                case 'approval_required':
                                    echo 'bg-yellow-100 text-yellow-600';
                                    break;
                                case 'promotional':
                                    echo 'bg-purple-100 text-purple-600';
                                    break;
                                case 'user_activity':
                                    echo 'bg-cyan-100 text-cyan-600';
                                    break;
                                default:
                                    echo 'bg-gray-100 text-gray-600';
                            }
                            ?>">
                            <?php 
                            switch($notification['type']) {
                                case 'order_update':
                                case 'new_order':
                                    echo '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l-1 12H6L5 9z"></path></svg>';
                                    break;
                                case 'stock_alert':
                                case 'low_stock':
                                case 'inventory_alert':
                                    echo '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>';
                                    break;
                                case 'vehicle_pass':
                                    echo '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"></path></svg>';
                                    break;
                                case 'payment_received':
                                    echo '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path></svg>';
                                    break;
                                case 'approval_required':
                                    echo '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"></path></svg>';
                                    break;
                                case 'promotional':
                                    echo '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 4V2a1 1 0 011-1h8a1 1 0 011 1v2m-8 4v12a1 1 0 001 1h6a1 1 0 001-1V8"></path></svg>';
                                    break;
                                case 'user_activity':
                                    echo '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>';
                                    break;
                                default:
                                    echo '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>';
                            }
                            ?>
                        </div>
                        
                        <!-- Notification Content -->
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-900"><?= esc($notification['title']) ?></p>
                            <p class="text-xs text-gray-600 mt-1"><?= esc($notification['message']) ?></p>
                            <p class="text-xs text-gray-400 mt-1"><?= isset($notification['time_ago']) ? $notification['time_ago'] : timeAgo($notification['created_at']) ?></p>
                            
                            <!-- Action Button (if action_url exists) -->
                            <?php if (!empty($notification['action_url']) && !empty($notification['action_text'])): ?>
                                <?php 
                                // Remove leading slash for route
                                $actionUrl = ltrim($notification['action_url'], '/');
                                ?>
                                <button 
                                    type="button"
                                    class="mt-2 inline-flex items-center px-3 py-1 text-xs font-medium text-blue-600 hover:text-blue-800 hover:bg-blue-50 rounded-md transition-colors duration-200"
                                    data-universal-route="<?= esc($actionUrl) ?>"
                                    onclick="if(typeof universalRouter !== 'undefined') { universalRouter.navigateToRoute('<?= esc($actionUrl) ?>'); closeNotificationModal(); } else { window.location.href = '<?= base_url($actionUrl) ?>'; }"
                                >
                                    <?= esc($notification['action_text']) ?>
                                    <svg class="w-3 h-3 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                    </svg>
                                </button>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Unread indicator -->
                        <?php if (!$notification['is_read']): ?>
                            <div class="w-2 h-2 bg-blue-500 rounded-full flex-shrink-0"></div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <!-- Empty State -->
            <div class="p-8 text-center">
                <div class="text-gray-400 mb-4">
                    <svg class="w-12 h-12 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                    </svg>
                </div>
                <p class="text-gray-500">No new notifications</p>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Footer (if needed) -->
    <?php if (!empty($notifications) && isset($unread_count) && $unread_count > 0): ?>
        <div class="p-3 border-t border-gray-200 bg-gray-50">
            <button onclick="markAllAsRead()" class="text-xs text-blue-600 hover:text-blue-800 font-medium">
                Mark all as read
            </button>
        </div>
    <?php endif; ?>
</div>

<script>
function markAllAsRead() {
    fetch('<?= base_url('api/notifications/mark-all-read') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeNotificationModal();
            updateNotificationCount();
        }
    })
    .catch(error => {
        console.error('Error marking all notifications as read:', error);
    });
}

function timeAgo(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diffMs = now - date;
    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMs / 3600000);
    const diffDays = Math.floor(diffMs / 86400000);
    
    if (diffMins < 1) return 'Just now';
    if (diffMins < 60) return `${diffMins}m ago`;
    if (diffHours < 24) return `${diffHours}h ago`;
    if (diffDays < 7) return `${diffDays}d ago`;
    return date.toLocaleDateString();
}

function updateNotificationCount() {
    fetch('<?= base_url('api/notifications/unread-count') ?>')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update all notification count badges
                const badges = document.querySelectorAll('.notification-count-badge');
                badges.forEach(badge => {
                    if (data.unread_count > 0) {
                        badge.textContent = data.unread_count;
                        badge.classList.remove('hidden');
                    } else {
                        badge.classList.add('hidden');
                    }
                });
            }
        })
        .catch(error => {
            console.error('Error updating notification count:', error);
        });
}
</script>