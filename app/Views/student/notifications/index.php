<?= $this->extend('layouts/student_layout') ?>

<?= $this->section('content') ?>
<div class="container mx-auto px-4 py-8">
    <!-- Header -->
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Notifications</h1>
            <p class="text-gray-600 mt-2">Stay updated with the latest information</p>
        </div>
        <div class="flex items-center space-x-4">
            <!-- Mark All as Read -->
            <button onclick="markAllAsRead()" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg transition-colors">
                <svg class="w-4 h-4 inline-block mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                Mark All Read
            </button>
            
            <!-- Preferences -->
            <a href="<?= base_url('student/notifications/preferences') ?>" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg transition-colors">
                <svg class="w-4 h-4 inline-block mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
                Preferences
            </a>
        </div>
    </div>

    <!-- Notification Statistics -->
    <?php if ($stats): ?>
    <div class="grid grid-cols-1 md:grid-cols-5 gap-6 mb-8">
        <div class="bg-white rounded-lg shadow-sm border p-6">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <svg class="h-8 w-8 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5zM4 15h8a2 2 0 002-2V5a2 2 0 00-2-2H4a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                    </svg>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Total</p>
                    <p class="text-2xl font-semibold text-gray-900"><?= $stats['total_notifications'] ?></p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border p-6">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="h-8 w-8 bg-red-100 rounded-full flex items-center justify-center">
                        <span class="text-red-600 font-bold text-sm"><?= $stats['unread_count'] ?></span>
                    </div>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Unread</p>
                    <p class="text-2xl font-semibold text-gray-900"><?= $stats['unread_count'] ?></p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border p-6">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <svg class="h-8 w-8 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                    </svg>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Stock Alerts</p>
                    <p class="text-2xl font-semibold text-gray-900"><?= $stats['stock_alerts'] ?></p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border p-6">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <svg class="h-8 w-8 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                    </svg>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Wishlist</p>
                    <p class="text-2xl font-semibold text-gray-900"><?= $stats['wishlist_notifications'] ?></p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border p-6">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <svg class="h-8 w-8 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                    </svg>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Promotions</p>
                    <p class="text-2xl font-semibold text-gray-900"><?= $stats['promotions'] ?></p>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Filter Tabs -->
    <div class="bg-white rounded-lg shadow-sm border mb-6">
        <div class="border-b border-gray-200">
            <nav class="-mb-px flex">
                <button onclick="filterNotifications('')" 
                        class="filter-tab py-4 px-6 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 <?= empty($current_type) ? 'border-blue-500 text-blue-600' : '' ?>">
                    All Notifications
                </button>
                <button onclick="filterNotifications('stock_alert')" 
                        class="filter-tab py-4 px-6 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 <?= $current_type === 'stock_alert' ? 'border-blue-500 text-blue-600' : '' ?>">
                    Stock Alerts
                </button>
                <button onclick="filterNotifications('wishlist')" 
                        class="filter-tab py-4 px-6 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 <?= $current_type === 'wishlist' ? 'border-blue-500 text-blue-600' : '' ?>">
                    Wishlist
                </button>
                <button onclick="filterNotifications('order_update')" 
                        class="filter-tab py-4 px-6 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 <?= $current_type === 'order_update' ? 'border-blue-500 text-blue-600' : '' ?>">
                    Orders
                </button>
                <button onclick="filterNotifications('promotion')" 
                        class="filter-tab py-4 px-6 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 <?= $current_type === 'promotion' ? 'border-blue-500 text-blue-600' : '' ?>">
                    Promotions
                </button>
                <button onclick="filterNotifications('system')" 
                        class="filter-tab py-4 px-6 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 <?= $current_type === 'system' ? 'border-blue-500 text-blue-600' : '' ?>">
                    System
                </button>
                <div class="ml-auto flex items-center px-6">
                    <label class="flex items-center">
                        <input type="checkbox" id="unreadOnly" <?= $unread_only ? 'checked' : '' ?> 
                               class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                        <span class="ml-2 text-sm text-gray-700">Unread only</span>
                    </label>
                </div>
            </nav>
        </div>
    </div>

    <!-- Notifications List -->
    <div class="bg-white rounded-lg shadow-sm border">
        <div id="notificationsContainer" class="divide-y divide-gray-200">
            <?php if (empty($notifications)): ?>
            <div class="p-12 text-center">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5zM4 15h8a2 2 0 002-2V5a2 2 0 00-2-2H4a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                </svg>
                <h3 class="mt-4 text-lg font-medium text-gray-900">No notifications found</h3>
                <p class="mt-2 text-gray-500">You're all caught up! Check back later for new notifications.</p>
            </div>
            <?php else: ?>
                <?php foreach ($notifications as $notification): ?>
                <div class="notification-item p-6 hover:bg-gray-50 <?= !$notification['is_read'] ? 'bg-blue-50' : '' ?>" 
                     data-notification-id="<?= $notification['id'] ?>" 
                     data-is-read="<?= $notification['is_read'] ?>">
                    <div class="flex items-start space-x-4">
                        <!-- Notification Icon -->
                        <div class="flex-shrink-0 mt-1">
                            <?php
                            $iconClass = '';
                            $bgClass = '';
                            switch ($notification['type']) {
                                case 'stock_alert':
                                    $iconClass = 'text-green-600';
                                    $bgClass = 'bg-green-100';
                                    $icon = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>';
                                    break;
                                case 'wishlist':
                                    $iconClass = 'text-purple-600';
                                    $bgClass = 'bg-purple-100';
                                    $icon = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>';
                                    break;
                                case 'order_update':
                                    $iconClass = 'text-blue-600';
                                    $bgClass = 'bg-blue-100';
                                    $icon = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>';
                                    break;
                                case 'promotion':
                                    $iconClass = 'text-yellow-600';
                                    $bgClass = 'bg-yellow-100';
                                    $icon = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>';
                                    break;
                                case 'system':
                                default:
                                    $iconClass = 'text-gray-600';
                                    $bgClass = 'bg-gray-100';
                                    $icon = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>';
                                    break;
                            }
                            ?>
                            <div class="w-10 h-10 <?= $bgClass ?> rounded-full flex items-center justify-center">
                                <svg class="w-5 h-5 <?= $iconClass ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <?= $icon ?>
                                </svg>
                            </div>
                        </div>

                        <!-- Notification Content -->
                        <div class="flex-1 min-w-0">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <h3 class="text-lg font-semibold text-gray-900 <?= !$notification['is_read'] ? 'font-bold' : '' ?>">
                                        <?= esc($notification['title']) ?>
                                        <?php if (!$notification['is_read']): ?>
                                        <span class="inline-block w-2 h-2 bg-blue-500 rounded-full ml-2"></span>
                                        <?php endif; ?>
                                    </h3>
                                    <p class="text-gray-700 mt-1"><?= esc($notification['message']) ?></p>
                                    
                                    <!-- Notification Data (if any) -->
                                    <?php if (!empty($notification['data'])): ?>
                                    <div class="mt-3">
                                        <?php if ($notification['type'] === 'stock_alert' && isset($notification['data']['action_url'])): ?>
                                        <a href="<?= esc($notification['data']['action_url']) ?>" 
                                           class="inline-flex items-center px-3 py-1 bg-green-600 text-white text-sm rounded-lg hover:bg-green-700 transition-colors">
                                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                            </svg>
                                            View Product
                                        </a>
                                        <?php elseif ($notification['type'] === 'order_update' && isset($notification['data']['action_url'])): ?>
                                        <a href="<?= esc($notification['data']['action_url']) ?>" 
                                           class="inline-flex items-center px-3 py-1 bg-blue-600 text-white text-sm rounded-lg hover:bg-blue-700 transition-colors">
                                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                            </svg>
                                            View Order
                                        </a>
                                        <?php elseif ($notification['type'] === 'wishlist' && isset($notification['data']['action_url'])): ?>
                                        <a href="<?= base_url('student/wishlist') ?>" 
                                           class="inline-flex items-center px-3 py-1 bg-purple-600 text-white text-sm rounded-lg hover:bg-purple-700 transition-colors">
                                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                                            </svg>
                                            View Wishlist
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="flex items-center mt-3 text-sm text-gray-500">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        <?= date('M j, Y g:i A', strtotime($notification['created_at'])) ?>
                                        
                                        <!-- Type Badge -->
                                        <span class="ml-4 px-2 py-1 text-xs rounded-full <?= $bgClass . ' ' . $iconClass ?>">
                                            <?= ucwords(str_replace('_', ' ', $notification['type'])) ?>
                                        </span>
                                    </div>
                                </div>

                                <!-- Actions -->
                                <div class="flex items-center space-x-2 ml-4">
                                    <?php if (!$notification['is_read']): ?>
                                    <button onclick="markAsRead(<?= $notification['id'] ?>)" 
                                            class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                        Mark as read
                                    </button>
                                    <?php endif; ?>
                                    
                                    <button onclick="deleteNotification(<?= $notification['id'] ?>)" 
                                            class="text-red-600 hover:text-red-800 text-sm font-medium ml-4">
                                        Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Load More Button -->
    <?php if (!empty($notifications) && count($notifications) >= 20): ?>
    <div class="mt-6 text-center">
        <button onclick="loadMoreNotifications()" id="loadMoreBtn" 
                class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg transition-colors">
            Load More Notifications
        </button>
    </div>
    <?php endif; ?>
</div>

<!-- Toast Notification -->
<div id="toast" class="fixed top-4 right-4 transform translate-x-full transition-transform duration-300 z-50">
    <div class="bg-white border border-gray-200 rounded-lg shadow-lg p-4 max-w-sm">
        <div class="flex items-center">
            <div id="toastIcon" class="flex-shrink-0 mr-3"></div>
            <div id="toastMessage" class="text-sm text-gray-700"></div>
        </div>
    </div>
</div>

<script>
let currentPage = <?= $current_page ?>;
let currentType = '<?= $current_type ?>';
let unreadOnly = <?= $unread_only ? 'true' : 'false' ?>;

// Toast notification function
function showToast(message, type = 'success') {
    const toast = document.getElementById('toast');
    const toastIcon = document.getElementById('toastIcon');
    const toastMessage = document.getElementById('toastMessage');
    
    toastMessage.textContent = message;
    
    if (type === 'success') {
        toastIcon.innerHTML = '<svg class="w-5 h-5 text-green-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>';
    } else {
        toastIcon.innerHTML = '<svg class="w-5 h-5 text-red-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>';
    }
    
    toast.classList.remove('translate-x-full');
    
    setTimeout(() => {
        toast.classList.add('translate-x-full');
    }, 3000);
}

// Mark single notification as read
function markAsRead(notificationId) {
    fetch('<?= base_url('student/notifications/markAsRead') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            notification_id: notificationId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update UI
            const item = document.querySelector(`[data-notification-id="${notificationId}"]`);
            if (item) {
                item.classList.remove('bg-blue-50');
                item.dataset.isRead = '1';
                
                // Remove unread indicator
                const title = item.querySelector('h3');
                title.classList.remove('font-bold');
                const indicator = title.querySelector('.bg-blue-500');
                if (indicator) indicator.remove();
                
                // Remove mark as read button
                const markReadBtn = item.querySelector('button[onclick*="markAsRead"]');
                if (markReadBtn) markReadBtn.remove();
            }
            
            showToast(data.message, 'success');
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('An error occurred. Please try again.', 'error');
    });
}

// Mark all notifications as read
function markAllAsRead() {
    if (!confirm('Mark all notifications as read?')) {
        return;
    }
    
    fetch('<?= base_url('student/notifications/markAllAsRead') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast(data.message, 'success');
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('An error occurred. Please try again.', 'error');
    });
}

// Delete notification
function deleteNotification(notificationId) {
    if (!confirm('Delete this notification?')) {
        return;
    }
    
    fetch('<?= base_url('student/notifications/delete') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            notification_id: notificationId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Remove from UI
            const item = document.querySelector(`[data-notification-id="${notificationId}"]`);
            if (item) {
                item.remove();
            }
            
            showToast(data.message, 'success');
            
            // Check if container is empty
            const container = document.getElementById('notificationsContainer');
            if (container.children.length === 0) {
                container.innerHTML = `
                    <div class="p-12 text-center">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5zM4 15h8a2 2 0 002-2V5a2 2 0 00-2-2H4a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                        </svg>
                        <h3 class="mt-4 text-lg font-medium text-gray-900">No notifications found</h3>
                        <p class="mt-2 text-gray-500">You're all caught up! Check back later for new notifications.</p>
                    </div>
                `;
            }
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('An error occurred. Please try again.', 'error');
    });
}

// Filter notifications
function filterNotifications(type) {
    const url = new URL(window.location);
    if (type) {
        url.searchParams.set('type', type);
    } else {
        url.searchParams.delete('type');
    }
    url.searchParams.delete('page'); // Reset to first page
    
    window.location.href = url.toString();
}

// Handle unread only toggle
document.getElementById('unreadOnly').addEventListener('change', function() {
    const url = new URL(window.location);
    if (this.checked) {
        url.searchParams.set('unread', '1');
    } else {
        url.searchParams.delete('unread');
    }
    url.searchParams.delete('page'); // Reset to first page
    
    window.location.href = url.toString();
});

// Auto-refresh notifications every 30 seconds
setInterval(() => {
    fetch('<?= base_url('student/notifications/poll') ?>?' + new URLSearchParams({
        last_check: new Date().toISOString()
    }), {
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.has_new) {
            // Show notification count update in title
            const currentTitle = document.title;
            if (!currentTitle.includes('(')) {
                document.title = `(${data.unread_count}) ${currentTitle}`;
            } else {
                document.title = currentTitle.replace(/\(\d+\)/, `(${data.unread_count})`);
            }
            
            // Show toast for new notifications
            if (data.new_notifications.length > 0) {
                showToast(`${data.new_notifications.length} new notification(s) received`, 'success');
            }
        }
    })
    .catch(error => {
        console.error('Error polling for notifications:', error);
    });
}, 30000);
</script>

<?= $this->endSection() ?>