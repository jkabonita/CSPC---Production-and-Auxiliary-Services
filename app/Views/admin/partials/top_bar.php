<?php
$base_url = base_url();
$admin_name = session()->get('admin_name') ?? 'Admin';
$admin_email = session()->get('admin_email') ?? 'admin@prodaxsys.com';
?>

<!-- Admin Top Bar with Finalcss Styling -->
<header class="admin-topbar">
    <div class="topbar-left">
        <!-- Mobile Menu Toggle -->
        <button id="mobile-menu-toggle" class="mobile-menu-toggle btn-ghost">
            <i class="fi fi-rr-menu-burger"></i>
        </button>
        
        <!-- Breadcrumb Navigation -->
        <nav class="breadcrumb-nav">
            <ol class="breadcrumb">
                <li class="breadcrumb-item">
                    <a href="<?= $base_url ?>/admin/dashboard">
                        <i class="fi fi-rr-home"></i>
                        Dashboard
                    </a>
                </li>
                <?php if (isset($breadcrumbs) && !empty($breadcrumbs)): ?>
                    <?php foreach ($breadcrumbs as $breadcrumb): ?>
                        <li class="breadcrumb-item">
                            <?php if (isset($breadcrumb['url'])): ?>
                                <a href="<?= $breadcrumb['url'] ?>"><?= $breadcrumb['title'] ?></a>
                            <?php else: ?>
                                <span><?= $breadcrumb['title'] ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ol>
        </nav>
    </div>

    <div class="topbar-center">
        <!-- Global Search -->
        <div class="search-container">
            <div class="search-input-wrapper">
                <i class="fi fi-rr-search search-icon"></i>
                <input 
                    type="text" 
                    id="global-search" 
                    placeholder="Search products, orders, students..." 
                    class="search-input"
                    autocomplete="off"
                >
                <button id="search-clear" class="search-clear" style="display: none;">
                    <i class="fi fi-rr-cross-small"></i>
                </button>
            </div>
            
            <!-- Search Results Dropdown -->
            <div id="search-results" class="search-results" style="display: none;">
                <div class="search-results-content">
                    <div class="search-loading" style="display: none;">
                        <i class="fi fi-rr-spinner animate-spin"></i>
                        <span>Searching...</span>
                    </div>
                    <div class="search-results-list"></div>
                    <div class="search-no-results" style="display: none;">
                        <i class="fi fi-rr-search"></i>
                        <span>No results found</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="topbar-right">
        <!-- Quick Actions -->
        <div class="quick-actions">
            <button class="quick-action-btn" title="Add New Product" onclick="window.location.href='<?= $base_url ?>/admin/products/create'">
                <i class="fi fi-rr-plus"></i>
            </button>
            <button class="quick-action-btn" title="Scan QR Code" onclick="window.location.href='<?= $base_url ?>/admin/qr-scanner'">
                <i class="fi fi-rr-qr-code"></i>
            </button>
        </div>

        <!-- Notifications -->
        <div class="notification-dropdown">
            <button class="notification-btn" id="notification-toggle">
                <i class="fi fi-rr-bell"></i>
                <span class="notification-badge" id="notification-count">3</span>
            </button>
            
            <div class="notification-panel" id="notification-panel" style="display: none;">
                <div class="notification-header">
                    <h3>Notifications</h3>
                    <button class="mark-all-read" id="mark-all-read">Mark all read</button>
                </div>
                <div class="notification-list" id="notification-list">
                    <div class="notification-loading">
                        <i class="fi fi-rr-spinner animate-spin"></i>
                        <span>Loading notifications...</span>
                    </div>
                </div>
                <div class="notification-footer">
                    <a href="<?= $base_url ?>/admin/notifications" class="view-all-btn">View All Notifications</a>
                </div>
            </div>
        </div>

        <!-- User Menu -->
        <div class="user-dropdown">
            <button class="user-menu-btn" id="user-menu-toggle">
                <img src="<?= $base_url ?>/assets/images/placeholders/profile-avatar.svg" alt="Admin" class="user-avatar">
                <div class="user-info">
                    <span class="user-name"><?= $admin_name ?></span>
                    <span class="user-role">Administrator</span>
                </div>
                <i class="fi fi-rr-angle-down"></i>
            </button>
            
            <div class="user-menu" id="user-menu" style="display: none;">
                <div class="user-menu-header">
                    <img src="<?= $base_url ?>/assets/images/placeholders/profile-avatar.svg" alt="Admin" class="user-avatar-large">
                    <div class="user-details">
                        <strong><?= $admin_name ?></strong>
                        <span><?= $admin_email ?></span>
                    </div>
                </div>
                <ul class="user-menu-list">
                    <li>
                        <a href="<?= $base_url ?>/admin/profile" class="user-menu-link">
                            <i class="fi fi-rr-user"></i>
                            <span>My Profile</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= $base_url ?>/admin/settings" class="user-menu-link">
                            <i class="fi fi-rr-settings"></i>
                            <span>Settings</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= $base_url ?>/admin/help" class="user-menu-link">
                            <i class="fi fi-rr-interrogation"></i>
                            <span>Help & Support</span>
                        </a>
                    </li>
                    <li class="menu-divider"></li>
                    <li>
                        <a href="<?= $base_url ?>/admin/logout" class="user-menu-link logout">
                            <i class="fi fi-rr-sign-out-alt"></i>
                            <span>Sign Out</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</header>

<!-- Top Bar Styles -->
<style>
.admin-topbar {
    height: 70px;
    background: white;
    border-bottom: 1px solid var(--color-border);
    padding: 0 2rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: fixed;
    top: 0;
    left: 280px;
    right: 0;
    z-index: 999;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.topbar-left {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.mobile-menu-toggle {
    display: none;
    background: transparent;
    border: none;
    padding: 0.5rem;
    border-radius: 0.5rem;
    color: var(--color-text);
    cursor: pointer;
    transition: background-color 0.2s;
}

.mobile-menu-toggle:hover {
    background: var(--color-gray-100);
}

.breadcrumb-nav {
    margin: 0;
}

.breadcrumb {
    display: flex;
    align-items: center;
    list-style: none;
    margin: 0;
    padding: 0;
    font-size: 0.875rem;
    gap: 0.5rem;
}

.breadcrumb-item {
    display: flex;
    align-items: center;
}

.breadcrumb-item:not(:last-child)::after {
    content: '/';
    margin-left: 0.5rem;
    color: var(--color-text-muted);
}

.breadcrumb-item a {
    color: var(--color-primary-600);
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 0.25rem;
}

.breadcrumb-item a:hover {
    color: var(--color-primary-700);
}

.breadcrumb-item span {
    color: var(--color-text-muted);
}

.topbar-center {
    flex: 1;
    max-width: 500px;
    margin: 0 2rem;
}

.search-container {
    position: relative;
}

.search-input-wrapper {
    position: relative;
    display: flex;
    align-items: center;
}

.search-icon {
    position: absolute;
    left: 1rem;
    color: var(--color-text-muted);
    z-index: 1;
}

.search-input {
    width: 100%;
    padding: 0.75rem 1rem 0.75rem 3rem;
    border: 1px solid var(--color-border);
    border-radius: 0.5rem;
    font-size: 0.875rem;
    background: var(--color-gray-50);
    transition: all 0.2s ease;
}

.search-input:focus {
    outline: none;
    border-color: var(--color-primary-500);
    background: white;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.search-clear {
    position: absolute;
    right: 0.75rem;
    background: transparent;
    border: none;
    color: var(--color-text-muted);
    cursor: pointer;
    padding: 0.25rem;
    border-radius: 0.25rem;
}

.search-clear:hover {
    color: var(--color-text);
}

.search-results {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border: 1px solid var(--color-border);
    border-radius: 0.5rem;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    max-height: 400px;
    overflow-y: auto;
    z-index: 1000;
    margin-top: 0.25rem;
}

.search-results-content {
    padding: 0.5rem 0;
}

.search-loading,
.search-no-results {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 2rem;
    color: var(--color-text-muted);
    font-size: 0.875rem;
}

.topbar-right {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.quick-actions {
    display: flex;
    gap: 0.5rem;
}

.quick-action-btn {
    background: var(--color-gray-100);
    border: none;
    padding: 0.75rem;
    border-radius: 0.5rem;
    color: var(--color-text);
    cursor: pointer;
    transition: all 0.2s ease;
}

.quick-action-btn:hover {
    background: var(--color-primary-100);
    color: var(--color-primary-600);
    transform: translateY(-1px);
}

.notification-dropdown {
    position: relative;
}

.notification-btn {
    position: relative;
    background: transparent;
    border: none;
    padding: 0.75rem;
    border-radius: 0.5rem;
    color: var(--color-text);
    cursor: pointer;
    transition: background-color 0.2s;
}

.notification-btn:hover {
    background: var(--color-gray-100);
}

.notification-badge {
    position: absolute;
    top: 0.5rem;
    right: 0.5rem;
    background: var(--color-danger-500);
    color: white;
    font-size: 0.75rem;
    font-weight: 600;
    padding: 0.125rem 0.375rem;
    border-radius: 0.75rem;
    min-width: 1.25rem;
    text-align: center;
}

.notification-panel {
    position: absolute;
    top: 100%;
    right: 0;
    width: 350px;
    background: white;
    border: 1px solid var(--color-border);
    border-radius: 0.5rem;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    z-index: 1000;
    margin-top: 0.25rem;
}

.notification-header {
    padding: 1rem;
    border-bottom: 1px solid var(--color-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.notification-header h3 {
    margin: 0;
    font-size: 1rem;
    font-weight: 600;
}

.mark-all-read {
    background: transparent;
    border: none;
    color: var(--color-primary-600);
    font-size: 0.875rem;
    cursor: pointer;
}

.mark-all-read:hover {
    color: var(--color-primary-700);
}

.notification-list {
    max-height: 300px;
    overflow-y: auto;
}

.notification-loading {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 2rem;
    color: var(--color-text-muted);
    font-size: 0.875rem;
}

.notification-footer {
    padding: 0.75rem 1rem;
    border-top: 1px solid var(--color-border);
    text-align: center;
}

.view-all-btn {
    color: var(--color-primary-600);
    text-decoration: none;
    font-size: 0.875rem;
    font-weight: 500;
}

.view-all-btn:hover {
    color: var(--color-primary-700);
}

.user-dropdown {
    position: relative;
}

.user-menu-btn {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    background: transparent;
    border: none;
    padding: 0.5rem;
    border-radius: 0.5rem;
    cursor: pointer;
    transition: background-color 0.2s;
}

.user-menu-btn:hover {
    background: var(--color-gray-100);
}

.user-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
}

.user-info {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
}

.user-name {
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--color-text);
}

.user-role {
    font-size: 0.75rem;
    color: var(--color-text-muted);
}

.user-menu {
    position: absolute;
    top: 100%;
    right: 0;
    width: 250px;
    background: white;
    border: 1px solid var(--color-border);
    border-radius: 0.5rem;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    z-index: 1000;
    margin-top: 0.25rem;
}

.user-menu-header {
    padding: 1rem;
    border-bottom: 1px solid var(--color-border);
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.user-avatar-large {
    width: 48px;
    height: 48px;
    border-radius: 50%;
}

.user-details {
    display: flex;
    flex-direction: column;
}

.user-details strong {
    font-size: 0.875rem;
    color: var(--color-text);
}

.user-details span {
    font-size: 0.75rem;
    color: var(--color-text-muted);
}

.user-menu-list {
    list-style: none;
    margin: 0;
    padding: 0.5rem 0;
}

.user-menu-link {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.75rem 1rem;
    color: var(--color-text);
    text-decoration: none;
    transition: background-color 0.2s;
}

.user-menu-link:hover {
    background: var(--color-gray-50);
}

.user-menu-link.logout {
    color: var(--color-danger-600);
}

.user-menu-link.logout:hover {
    background: var(--color-danger-50);
}

.menu-divider {
    height: 1px;
    background: var(--color-border);
    margin: 0.5rem 0;
}

.animate-spin {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .admin-topbar {
        left: 0;
        padding: 0 1rem;
    }
    
    .mobile-menu-toggle {
        display: block;
    }
    
    .topbar-center {
        margin: 0 1rem;
    }
    
    .breadcrumb-nav {
        display: none;
    }
    
    .quick-actions {
        display: none;
    }
    
    .user-info {
        display: none;
    }
}
</style>

<!-- Top Bar JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    initializeTopBar();
    initializeSearch();
    initializeNotifications();
    initializeUserMenu();
});

function initializeTopBar() {
    const mobileToggle = document.getElementById('mobile-menu-toggle');
    if (mobileToggle) {
        mobileToggle.addEventListener('click', function() {
            const sidebar = document.getElementById('admin-sidebar');
            if (sidebar) {
                sidebar.classList.toggle('mobile-open');
            }
        });
    }
}

function initializeSearch() {
    const searchInput = document.getElementById('global-search');
    const searchResults = document.getElementById('search-results');
    const searchClear = document.getElementById('search-clear');
    let searchTimeout;

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.trim();
            
            if (query.length > 0) {
                searchClear.style.display = 'block';
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => performSearch(query), 300);
            } else {
                searchClear.style.display = 'none';
                searchResults.style.display = 'none';
            }
        });

        searchInput.addEventListener('focus', function() {
            if (this.value.trim().length > 0) {
                searchResults.style.display = 'block';
            }
        });

        // Clear search
        if (searchClear) {
            searchClear.addEventListener('click', function() {
                searchInput.value = '';
                searchResults.style.display = 'none';
                this.style.display = 'none';
                searchInput.focus();
            });
        }
    }

    // Close search results when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.search-container')) {
            searchResults.style.display = 'none';
        }
    });
}

function performSearch(query) {
    const searchResults = document.getElementById('search-results');
    const searchLoading = searchResults.querySelector('.search-loading');
    const searchResultsList = searchResults.querySelector('.search-results-list');
    const searchNoResults = searchResults.querySelector('.search-no-results');

    searchResults.style.display = 'block';
    searchLoading.style.display = 'block';
    searchResultsList.innerHTML = '';
    searchNoResults.style.display = 'none';

    fetch(`<?= $base_url ?>/admin/api/search?q=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(data => {
            searchLoading.style.display = 'none';
            
            if (data.results && data.results.length > 0) {
                displaySearchResults(data.results);
            } else {
                searchNoResults.style.display = 'block';
            }
        })
        .catch(error => {
            console.error('Search error:', error);
            searchLoading.style.display = 'none';
            searchNoResults.style.display = 'block';
        });
}

function displaySearchResults(results) {
    const searchResultsList = document.querySelector('.search-results-list');
    searchResultsList.innerHTML = results.map(result => `
        <a href="${result.url}" class="search-result-item">
            <div class="search-result-icon">
                <i class="${result.icon}"></i>
            </div>
            <div class="search-result-content">
                <div class="search-result-title">${result.title}</div>
                <div class="search-result-subtitle">${result.subtitle}</div>
            </div>
        </a>
    `).join('');
}

function initializeNotifications() {
    const notificationBtn = document.getElementById('notification-toggle');
    const notificationPanel = document.getElementById('notification-panel');
    const markAllRead = document.getElementById('mark-all-read');

    if (notificationBtn) {
        notificationBtn.addEventListener('click', function() {
            const isVisible = notificationPanel.style.display === 'block';
            notificationPanel.style.display = isVisible ? 'none' : 'block';
            
            if (!isVisible) {
                loadNotifications();
            }
        });
    }

    if (markAllRead) {
        markAllRead.addEventListener('click', function() {
            fetch('<?= $base_url ?>/admin/api/notifications/mark-all-read', {
                method: 'POST'
            }).then(() => {
                loadNotifications();
                updateNotificationCount();
            });
        });
    }

    // Load notification count on page load
    updateNotificationCount();
}

function loadNotifications() {
    const notificationList = document.getElementById('notification-list');
    notificationList.innerHTML = '<div class="notification-loading"><i class="fi fi-rr-spinner animate-spin"></i><span>Loading notifications...</span></div>';

    fetch('<?= $base_url ?>/admin/api/notifications/recent')
        .then(response => response.json())
        .then(data => {
            if (data.notifications && data.notifications.length > 0) {
                displayNotifications(data.notifications);
            } else {
                notificationList.innerHTML = '<div class="notification-empty">No notifications</div>';
            }
        })
        .catch(error => {
            console.error('Error loading notifications:', error);
            notificationList.innerHTML = '<div class="notification-error">Error loading notifications</div>';
        });
}

function displayNotifications(notifications) {
    const notificationList = document.getElementById('notification-list');
    notificationList.innerHTML = notifications.map(notification => `
        <div class="notification-item ${notification.read ? '' : 'unread'}">
            <div class="notification-icon">
                <i class="${notification.icon}"></i>
            </div>
            <div class="notification-content">
                <div class="notification-title">${notification.title}</div>
                <div class="notification-message">${notification.message}</div>
                <div class="notification-time">${notification.time}</div>
            </div>
        </div>
    `).join('');
}

function updateNotificationCount() {
    fetch('<?= $base_url ?>/admin/api/notifications/count')
        .then(response => response.json())
        .then(data => {
            const badge = document.getElementById('notification-count');
            if (badge) {
                badge.textContent = data.count;
                badge.style.display = data.count > 0 ? 'block' : 'none';
            }
        })
        .catch(console.error);
}

function initializeUserMenu() {
    const userMenuBtn = document.getElementById('user-menu-toggle');
    const userMenu = document.getElementById('user-menu');

    if (userMenuBtn) {
        userMenuBtn.addEventListener('click', function() {
            const isVisible = userMenu.style.display === 'block';
            userMenu.style.display = isVisible ? 'none' : 'block';
        });
    }

    // Close dropdowns when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.notification-dropdown')) {
            document.getElementById('notification-panel').style.display = 'none';
        }
        if (!e.target.closest('.user-dropdown')) {
            document.getElementById('user-menu').style.display = 'none';
        }
    });
}
</script>

<!-- Additional Search Result Styles -->
<style>
.search-result-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.75rem 1rem;
    text-decoration: none;
    color: var(--color-text);
    transition: background-color 0.2s;
}

.search-result-item:hover {
    background: var(--color-gray-50);
}

.search-result-icon {
    width: 32px;
    height: 32px;
    background: var(--color-primary-100);
    border-radius: 0.5rem;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--color-primary-600);
}

.search-result-content {
    flex: 1;
}

.search-result-title {
    font-weight: 600;
    font-size: 0.875rem;
    margin-bottom: 0.125rem;
}

.search-result-subtitle {
    font-size: 0.75rem;
    color: var(--color-text-muted);
}

.notification-item {
    display: flex;
    gap: 0.75rem;
    padding: 0.75rem 1rem;
    border-left: 3px solid transparent;
    transition: all 0.2s;
}

.notification-item.unread {
    background: var(--color-primary-50);
    border-left-color: var(--color-primary-500);
}

.notification-icon {
    width: 32px;
    height: 32px;
    background: var(--color-gray-100);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--color-text-muted);
    flex-shrink: 0;
}

.notification-content {
    flex: 1;
}

.notification-title {
    font-weight: 600;
    font-size: 0.875rem;
    margin-bottom: 0.25rem;
}

.notification-message {
    font-size: 0.75rem;
    color: var(--color-text-muted);
    margin-bottom: 0.25rem;
}

.notification-time {
    font-size: 0.75rem;
    color: var(--color-text-muted);
}

.notification-empty,
.notification-error {
    padding: 2rem;
    text-align: center;
    color: var(--color-text-muted);
    font-size: 0.875rem;
}
</style> 