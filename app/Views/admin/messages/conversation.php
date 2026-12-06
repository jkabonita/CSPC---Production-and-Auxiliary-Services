<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?= $this->section('page_title') ?>Chat with <?= esc($student['name'] ?? 'Student') ?><?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
<li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Dashboard</a></li>
<li class="breadcrumb-item"><a href="<?= base_url('admin/messages') ?>">Messages</a></li>
<li class="breadcrumb-item active" aria-current="page"><?= esc($student['name'] ?? 'Student') ?></li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="content-wrapper">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <a href="<?= base_url('admin/messages') ?>" class="btn btn-light btn-sm me-3">
                                <i class="mdi mdi-arrow-left"></i>
                            </a>
                            <img src="<?= getStudentPhotoSafe($student) ?>" 
                                 alt="<?= esc($student['name']) ?>" 
                                 class="rounded-circle me-3" 
                                 style="width: 48px; height: 48px; object-fit: cover; border: 2px solid white;">
                            <div>
                                <h5 class="mb-0 text-white">
                                    <?= esc($student['name'] ?? 'Student') ?>
                                </h5>
                                <small class="text-white-50">
                                    <i class="mdi mdi-email"></i> <?= esc($student['email']) ?>
                                </small>
                            </div>
                        </div>
                        <button type="button" class="btn btn-light btn-sm" onclick="showUserInfoModal(<?= $student['id'] ?>)">
                            <i class="mdi mdi-information"></i> View Profile
                        </button>
                    </div>
                </div>

                <div class="card-body p-0" style="height: 600px; display: flex; flex-direction: column;">
                    <!-- Messages Container -->
                    <div id="messagesContainer" class="flex-grow-1 p-4" style="overflow-y: auto; background: #f8f9fa;">
                        <?php if (empty($messages)): ?>
                            <div class="text-center text-muted py-5">
                                <i class="mdi mdi-message-text-outline" style="font-size: 48px;"></i>
                                <p class="mt-2">No messages yet. Start the conversation!</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($messages as $msg): ?>
                                <div class="message-item mb-3 <?= $msg['sender_type'] === 'admin' ? 'admin-message' : 'student-message' ?>">
                                    <?php if ($msg['sender_type'] === 'student'): ?>
                                        <!-- Student Photo -->
                                        <img src="<?= getStudentPhotoSafe($student) ?>" alt="<?= esc($student['name']) ?>" class="message-avatar me-2">
                                    <?php endif; ?>
                                    
                                    <div class="message-bubble <?= $msg['sender_type'] === 'admin' ? 'bg-primary text-white' : 'bg-white' ?>">
                                        <div class="message-text"><?= nl2br(esc($msg['message'])) ?></div>
                                        <div class="message-time <?= $msg['sender_type'] === 'admin' ? 'text-white-50' : 'text-muted' ?>">
                                            <small><?= date('g:i A', strtotime($msg['created_at'])) ?></small>
                                        </div>
                                    </div>
                                    
                                    <?php if ($msg['sender_type'] === 'admin'): ?>
                                        <!-- Admin Photo (ProdAxsys logo) -->
                                        <img src="<?= base_url("images/branding/paxs-logo.png") ?>" alt="Admin" class="message-avatar ms-2" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 width=%2740%27 height=%2740%27 viewBox=%270 0 40 40%27%3E%3Crect width=%2740%27 height=%2740%27 fill=%27%234B49AC%27/%3E%3Ctext x=%2750%25%27 y=%2750%25%27 dominant-baseline=%27middle%27 text-anchor=%27middle%27 fill=%27white%27 font-size=%2718%27 font-weight=%27bold%27%3EA%3C/text%3E%3C/svg%3E'">
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        
                        <!-- Typing Indicator (kept at bottom) -->
                        <div id="typingIndicator" class="typing-indicator" style="display: none;">
                            <img src="<?= getStudentPhotoSafe($student) ?>" alt="<?= esc($student['name']) ?>" class="message-avatar me-2">
                            <div class="message-bubble bg-white">
                                <span class="typing-text"><?= esc($student['name'] ?? 'Student') ?> is typing</span>
                                <span class="typing-dots">
                                    <span class="dot"></span>
                                    <span class="dot"></span>
                                    <span class="dot"></span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Message Input -->
                    <div class="border-top p-3 bg-white">
                        <form id="messageForm" class="d-flex">
                            <input type="hidden" id="studentId" value="<?= $student['id'] ?>">
                            <textarea 
                                id="messageInput" 
                                class="form-control me-2" 
                                rows="2" 
                                placeholder="Type your message..." 
                                style="resize: none;"
                            ></textarea>
                            <button type="submit" class="btn btn-primary" style="width: 100px;">
                                <i class="mdi mdi-send"></i> Send
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.message-item {
    display: flex;
    align-items: flex-end;
}

.message-item.admin-message {
    justify-content: flex-end;
}

.message-item.student-message {
    justify-content: flex-start;
}

.message-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #fff;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    flex-shrink: 0;
}

.message-bubble {
    max-width: 70%;
    padding: 12px 16px;
    border-radius: 12px;
    box-shadow: 0 1px 2px rgba(0,0,0,0.1);
}

.message-item.admin-message .message-bubble {
    border-bottom-right-radius: 4px;
}

.message-item.student-message .message-bubble {
    border-bottom-left-radius: 4px;
    border: 1px solid #e0e0e0;
}

.message-text {
    margin-bottom: 4px;
    word-wrap: break-word;
}

.message-time {
    font-size: 11px;
}

#messagesContainer {
    scroll-behavior: smooth;
}

#messagesContainer::-webkit-scrollbar {
    width: 6px;
}

#messagesContainer::-webkit-scrollbar-track {
    background: #f1f1f1;
}

#messagesContainer::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 3px;
}

#messagesContainer::-webkit-scrollbar-thumb:hover {
    background: #555;
}

/* Typing Indicator Styles */
.typing-indicator {
    display: flex;
    justify-content: flex-start;
    margin-bottom: 1rem;
}

.typing-indicator .message-bubble {
    max-width: 70%;
    padding: 12px 16px;
    border-radius: 12px;
    border-bottom-left-radius: 4px;
    box-shadow: 0 1px 2px rgba(0,0,0,0.1);
    border: 1px solid #e0e0e0;
    display: flex;
    align-items: center;
    gap: 8px;
}

.typing-text {
    font-size: 14px;
    color: #666;
    font-style: italic;
}

.typing-dots {
    display: inline-flex;
    gap: 4px;
    align-items: center;
}

.typing-dots .dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background-color: #888;
    animation: typing-bounce 1.4s infinite ease-in-out;
}

.typing-dots .dot:nth-child(1) {
    animation-delay: -0.32s;
}

.typing-dots .dot:nth-child(2) {
    animation-delay: -0.16s;
}

@keyframes typing-bounce {
    0%, 80%, 100% {
        transform: translateY(0);
        opacity: 0.5;
    }
    40% {
        transform: translateY(-8px);
        opacity: 1;
    }
}

/* Dropdown styles for products - matching Orders page */
.dropdown-menu {
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2) !important;
    border: 2px solid rgba(59, 130, 246, 0.3) !important;
    background: white !important;
    margin-top: 0.25rem !important;
    max-height: 350px;
    overflow-y: auto;
}

.dropdown-menu .dropdown-item-text {
    padding: 0.75rem 1rem;
    white-space: normal;
    word-wrap: break-word;
    background: white;
}

.dropdown-menu .dropdown-item-text:hover {
    background-color: #f3f4f6 !important;
}

.dropdown-divider {
    margin: 0.25rem 0;
}
</style>

<script>
// Declare variables globally so all functions can access them
let typingTimer;
let isTyping = false;

// Wait for both DOM and jQuery to be fully loaded
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        // Give jQuery a moment to initialize from vendor.bundle.base.js
        setTimeout(initMessageSystem, 100);
    });
} else {
    // DOM already loaded, wait for jQuery
    setTimeout(initMessageSystem, 100);
}

function initMessageSystem() {
    console.log('💬 Message system initializing...');
    
    const studentId = $('#studentId').val();
    let lastMessageId = <?= !empty($messages) ? end($messages)['id'] : 0 ?>;
    
    console.log('Student ID:', studentId);
    console.log('Last Message ID:', lastMessageId);
    
    // Scroll to bottom on load
    scrollToBottom();
    
    // Handle form submission
    $('#messageForm').on('submit', function(e) {
        e.preventDefault();
        console.log('📤 Form submitted');
        
        const message = $('#messageInput').val().trim();
        if (!message) {
            console.warn('Empty message');
            return;
        }
        
        console.log('Sending message:', message);
        
        // Disable send button
        const $btn = $(this).find('button[type="submit"]');
        $btn.prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin"></i> Sending...');
        
        // Get CSRF token from meta tag or generate new one
        const csrfToken = $('meta[name="csrf-token"]').attr('content') || '<?= csrf_hash() ?>';
        
        $.ajax({
            url: '<?= base_url('admin/messages/send') ?>',
            method: 'POST',
            dataType: 'json',
            data: {
                student_id: studentId,
                message: message,
                '<?= csrf_token() ?>': csrfToken
            },
            success: function(response) {
                console.log('✅ Response:', response);
                if (response.success) {
                    $('#messageInput').val('');
                    appendMessage(response.data, 'admin');
                    lastMessageId = response.data.id;
                    scrollToBottom();
                    // Clear typing status
                    stopTyping();
                    console.log('✅ Message sent successfully');
                } else {
                    console.error('❌ Failed:', response.message);
                    alert('Failed to send message: ' + (response.message || 'Unknown error'));
                }
            },
            error: function(xhr, status, error) {
                console.error('❌ AJAX Error:', status, error);
                console.error('Response:', xhr.responseText);
                alert('Network error. Please check console and try again.');
            },
            complete: function() {
                $btn.prop('disabled', false).html('<i class="mdi mdi-send"></i> Send');
            }
        });
    });
    
    // Typing detection
    $('#messageInput').on('input', function() {
        if (!isTyping) {
            isTyping = true;
            sendTypingStatus(true);
        }
        
        clearTimeout(typingTimer);
        typingTimer = setTimeout(function() {
            isTyping = false;
            sendTypingStatus(false);
        }, 1000);
    });
    
    // Poll for new messages and typing status every 2 seconds
    setInterval(function() {
        $.get('<?= base_url('admin/messages/new-messages') ?>/' + studentId + '/' + lastMessageId, function(response) {
            if (response.success) {
                if (response.messages.length > 0) {
                    console.log('📨 New messages:', response.messages.length);
                    response.messages.forEach(function(msg) {
                        appendMessage(msg, msg.sender_type);
                        lastMessageId = msg.id;
                    });
                    scrollToBottom();
                }
                
                // Update typing indicator
                if (response.is_typing) {
                    $('#typingIndicator').show();
                    scrollToBottom();
                } else {
                    $('#typingIndicator').hide();
                }
            }
        });
    }, 2000);
    
    // Enter to send (Shift+Enter for new line)
    $('#messageInput').on('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            $('#messageForm').submit();
        }
    });
    
    console.log('✅ Message system initialized');
}

function sendTypingStatus(typing) {
    $.post('<?= base_url('admin/messages/typing') ?>', {
        student_id: $('#studentId').val(),
        typing: typing ? 1 : 0,
        '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
    });
}

function stopTyping() {
    clearTimeout(typingTimer);
    isTyping = false;
    sendTypingStatus(false);
}

function appendMessage(msg, senderType) {
    const isAdmin = senderType === 'admin';
    const studentPhoto = '<?= getStudentPhotoSafe($student) ?>';
    const adminPhoto = '<?= base_url("images/branding/paxs-logo.png") ?>';
    const adminPhotoFallback = 'data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 width=%2740%27 height=%2740%27 viewBox=%270 0 40 40%27%3E%3Crect width=%2740%27 height=%2740%27 fill=%27%234B49AC%27/%3E%3Ctext x=%2750%25%27 y=%2750%25%27 dominant-baseline=%27middle%27 text-anchor=%27middle%27 fill=%27white%27 font-size=%2718%27 font-weight=%27bold%27%3EA%3C/text%3E%3C/svg%3E';
    
    const messageHtml = `
        <div class="message-item mb-3 ${isAdmin ? 'admin-message' : 'student-message'}">
            ${!isAdmin ? `<img src="${studentPhoto}" alt="Student" class="message-avatar me-2">` : ''}
            <div class="message-bubble ${isAdmin ? 'bg-primary text-white' : 'bg-white'}">
                <div class="message-text">${escapeHtml(msg.message).replace(/\n/g, '<br>')}</div>
                <div class="message-time ${isAdmin ? 'text-white-50' : 'text-muted'}">
                    <small>${formatTime(msg.created_at)}</small>
                </div>
            </div>
            ${isAdmin ? `<img src="${adminPhoto}" alt="Admin" class="message-avatar ms-2" onerror="this.src='${adminPhotoFallback}'">` : ''}
        </div>
    `;
    
    $('#messagesContainer').append(messageHtml);
}

function scrollToBottom() {
    const container = document.getElementById('messagesContainer');
    if (container) {
        container.scrollTop = container.scrollHeight;
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatTime(dateStr) {
    const date = new Date(dateStr);
    return date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
}

// User Information Modal Functions
function showUserInfoModal(userId) {
    console.log('📊 Loading user information for ID:', userId);
    
    // Show loading modal
    const loadingHtml = `
        <div class="modal fade" id="userInfoModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-body text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-3">Loading user information...</p>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Remove existing modal
    $('#userInfoModal').remove();
    $('body').append(loadingHtml);
    
    const modal = new bootstrap.Modal(document.getElementById('userInfoModal'));
    modal.show();
    
    // Fetch user data
    $.get('<?= base_url('admin/messages/student-info') ?>/' + userId, function(response) {
        if (response.success) {
            renderUserInfoModal(response);
        } else {
            $('#userInfoModal .modal-content').html(`
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Error</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-danger">${response.message || 'Failed to load user information'}</p>
                </div>
            `);
        }
    }).fail(function() {
        $('#userInfoModal .modal-content').html(`
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Error</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-danger">Network error occurred</p>
            </div>
        `);
    });
}

function renderUserInfoModal(data) {
    const student = data.student;
    const orders = data.orders;
    const vehiclePasses = data.vehicle_passes;
    const messages = data.messages;
    
    // Use photo helper for proper photo URL resolution  
    const photoUrl = '<?= base_url("profile-photo/") ?>' + (student.photo || student.google_photo || student.profile_photo || 'default');
    
    const modalHtml = `
        <div class="modal-header bg-primary text-white">
            <h5 class="modal-title">
                <i class="mdi mdi-account-details"></i> User Information
            </h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <!-- User Profile -->
            <div class="row mb-4">
                <div class="col-md-3 text-center">
                    <img src="${photoUrl}" 
                         alt="${student.first_name || 'Student'}" 
                         class="rounded-circle mb-3" 
                         style="width: 150px; height: 150px; object-fit: cover; border: 4px solid #4B49AC;">
                    <h5 class="mb-1">${student.first_name || ''} ${student.middle_name || ''} ${student.last_name || ''}</h5>
                    <p class="text-muted mb-2">${student.student_id_number || 'N/A'}</p>
                    <span class="badge bg-${student.is_verified ? 'success' : 'warning'}">
                        ${student.is_verified ? 'Verified' : 'Unverified'}
                    </span>
                </div>
                <div class="col-md-9">
                    <h6 class="text-primary mb-3"><i class="mdi mdi-account"></i> Personal Information</h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="text-muted small">Email</label>
                            <p class="mb-0"><i class="mdi mdi-email"></i> ${student.email || 'N/A'}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="text-muted small">Program</label>
                            <p class="mb-0"><i class="mdi mdi-school"></i> ${student.program || 'N/A'}</p>
                        </div>
                       
                        <div class="col-md-6 mb-3">
                            <label class="text-muted small">Phone</label>
                            <p class="mb-0"><i class="mdi mdi-phone"></i> ${student.phone || 'N/A'}</p>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="text-muted small">Address</label>
                            <p class="mb-0"><i class="mdi mdi-map-marker"></i> ${student.address || 'N/A'}</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card bg-gradient-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h2 class="mb-0">${orders.stats.total_orders || 0}</h2>
                                    <p class="mb-0">Total Orders</p>
                                </div>
                                <i class="mdi mdi-cart" style="font-size: 3rem; opacity: 0.3;"></i>
                            </div>
                            <div class="mt-3">
                                <small>${orders.stats.completed_orders || 0} Completed · ${orders.stats.pending_orders || 0} Pending · ${orders.stats.cancelled_orders || 0} Cancelled</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-gradient-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h2 class="mb-0">₱${parseFloat(orders.stats.total_spent || 0).toLocaleString('en-US', {minimumFractionDigits: 2})}</h2>
                                    <p class="mb-0">Total Spent</p>
                                </div>
                                <i class="mdi mdi-cash-multiple" style="font-size: 3rem; opacity: 0.3;"></i>
                            </div>
                            <div class="mt-3">
                                <small>From completed orders</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-gradient-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h2 class="mb-0">${vehiclePasses.stats.total_applications || 0}</h2>
                                    <p class="mb-0">Vehicle Passes</p>
                                </div>
                                <i class="mdi mdi-car" style="font-size: 3rem; opacity: 0.3;"></i>
                            </div>
                            <div class="mt-3">
                                <small>${vehiclePasses.stats.approved_passes || 0} Approved · ${vehiclePasses.stats.active_passes || 0} Active · ${vehiclePasses.stats.pending_passes || 0} Pending</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Tabs for detailed information -->
            <ul class="nav nav-tabs mb-3" id="studentInfoTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="orders-tab" data-bs-toggle="tab" data-bs-target="#orders-content" type="button">
                        <i class="mdi mdi-cart"></i> Orders (${orders.stats.total_orders || 0})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="vehicle-tab" data-bs-toggle="tab" data-bs-target="#vehicle-content" type="button">
                        <i class="mdi mdi-car"></i> Vehicle Passes (${vehiclePasses.stats.total_applications || 0})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="messages-tab" data-bs-toggle="tab" data-bs-target="#messages-content" type="button">
                        <i class="mdi mdi-message"></i> Messages (${messages.total_messages || 0})
                    </button>
                </li>
            </ul>
            
            <div class="tab-content" id="studentInfoTabContent">
                <!-- Orders Tab -->
                <div class="tab-pane fade show active" id="orders-content">
                    ${renderOrdersTab(orders.recent)}
                </div>
                
                <!-- Vehicle Passes Tab -->
                <div class="tab-pane fade" id="vehicle-content">
                    ${renderVehiclePassesTab(vehiclePasses.recent)}
                </div>
                
                <!-- Messages Tab -->
                <div class="tab-pane fade" id="messages-content">
                    ${renderMessagesTab(messages)}
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        </div>
    `;
    
    $('#userInfoModal .modal-content').html(modalHtml);
}

function renderOrdersTab(orders) {
    if (!orders || orders.length === 0) {
        return '<div class="text-center py-4 text-muted">No orders found</div>';
    }
    
    let html = '<div class="table-responsive"><table class="table table-hover">';
    html += '<thead><tr><th>Order Number</th><th>Status</th><th>Amount</th><th>Date</th><th>Products</th></tr></thead><tbody>';
    
    orders.forEach(order => {
        const statusClass = order.status === 'completed' ? 'success' : 
                           order.status === 'pending' ? 'warning' : 
                           order.status === 'cancelled' ? 'danger' : 'secondary';
        
        // Build products column
        let productsHtml = '';
        if (order.items && order.items.length > 0) {
            if (order.items.length === 1) {
                productsHtml = order.items[0].product_name || 'N/A';
            } else {
                // Multiple items - use dropdown like Orders page
                const dropdownId = `products-dropdown-${order.order_id}`;
                let itemsPreview = '';
                
                order.items.forEach((item, index) => {
                    const itemName = item.product_name || 'Unknown';
                    const qty = item.quantity || 1;
                    const price = item.price ? parseFloat(item.price).toFixed(2) : '0.00';
                    
                    itemsPreview += `
                        <li>
                            <div class="dropdown-item-text">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <strong class="d-block text-dark">${itemName}</strong>
                                        <small class="text-muted">Quantity: ${qty}</small>
                                    </div>
                                    <div class="text-end ms-2">
                                        <span class="badge bg-success">₱${price}</span>
                                    </div>
                                </div>
                            </div>
                        </li>
                    `;
                    
                    if (index < order.items.length - 1) {
                        itemsPreview += '<li><hr class="dropdown-divider my-1"></li>';
                    }
                });
                
                productsHtml = `
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-primary dropdown-toggle" 
                                type="button" 
                                id="${dropdownId}" 
                                data-bs-toggle="dropdown" 
                                data-bs-auto-close="outside"
                                data-bs-display="static"
                                aria-expanded="false">
                            <i class="mdi mdi-package-variant"></i> 
                            ${order.items.length} item${order.items.length > 1 ? 's' : ''}
                        </button>
                        <ul class="dropdown-menu shadow-lg" 
                            aria-labelledby="${dropdownId}"
                            style="min-width: 300px; max-height: 350px; overflow-y: auto;">
                            ${itemsPreview}
                        </ul>
                    </div>
                `;
            }
        } else {
            productsHtml = '<em class="text-muted">No items</em>';
        }
        
        html += `
            <tr>
                <td><strong>${order.order_number}</strong></td>
                <td><span class="badge bg-${statusClass}">${order.status.toUpperCase()}</span></td>
                <td>₱${parseFloat(order.total_amount).toFixed(2)}</td>
                <td>${new Date(order.created_at).toLocaleDateString()}</td>
                <td>${productsHtml}</td>
            </tr>
        `;
    });
    
    html += '</tbody></table></div>';
    return html;
}

function renderVehiclePassesTab(passes) {
    if (!passes || passes.length === 0) {
        return '<div class="text-center py-4 text-muted">No vehicle passes found</div>';
    }
    
    let html = '<div class="table-responsive"><table class="table table-hover">';
    html += '<thead><tr><th>Application #</th><th>Vehicle</th><th>Plate</th><th>Sticker</th><th>Status</th><th>Valid Until</th></tr></thead><tbody>';
    
    passes.forEach(pass => {
        const statusClass = pass.status === 'approved' ? 'success' : 
                           pass.status === 'active' ? 'info' : 
                           pass.status === 'pending' ? 'warning' : 
                           pass.status === 'rejected' ? 'danger' : 'secondary';
        html += `
            <tr>
                <td><strong>${pass.application_number}</strong></td>
                <td>${pass.vehicle_make} ${pass.vehicle_model}</td>
                <td>${pass.plate_number}</td>
                <td>${pass.sticker_number || '<em class="text-muted">Not assigned</em>'}</td>
                <td><span class="badge bg-${statusClass}">${pass.status.toUpperCase()}</span></td>
                <td>${pass.valid_until ? new Date(pass.valid_until).toLocaleDateString() : '-'}</td>
            </tr>
        `;
    });
    
    html += '</tbody></table></div>';
    return html;
}

function renderMessagesTab(stats) {
    return `
        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="mdi mdi-message-text" style="font-size: 3rem; color: #4B49AC;"></i>
                        <h3 class="mt-3">${stats.total_messages || 0}</h3>
                        <p class="text-muted">Total Messages</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="mdi mdi-send" style="font-size: 3rem; color: #57B657;"></i>
                        <h3 class="mt-3">${stats.sent_messages || 0}</h3>
                        <p class="text-muted">Sent by Student</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="mdi mdi-inbox-arrow-down" style="font-size: 3rem; color: #FFC100;"></i>
                        <h3 class="mt-3">${stats.received_messages || 0}</h3>
                        <p class="text-muted">Sent by Admin</p>
                    </div>
                </div>
            </div>
        </div>
    `;
}
</script>

<!-- User Information Modal Container -->
<div id="userInfoModalContainer"></div>

<?= $this->endSection() ?>
