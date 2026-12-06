<?= $this->extend('layouts/student/main_layout') ?>

<?= $this->section('title') ?>Messages - PRODAXSYS<?= $this->endSection() ?>

<?php helper('photo'); ?>
<?= $this->section('content') ?>
<div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
    <!-- Page Header - Optimized -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-title-xl sm:text-title-xl2 font-bold text-black mb-1.5 flex items-center gap-3">
                    <svg class="h-7 w-7 sm:h-8 sm:w-8 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                    Messages
                </h1>
                <p class="text-sm sm:text-base text-bodydark">Chat with admin support</p>
            </div>
            
            <!-- Status Badge -->
            <div id="adminStatusBadge" class="flex items-center gap-2 px-3 py-1.5 bg-meta-3/10 text-meta-3 rounded-full text-xs sm:text-sm font-medium">
                <span id="statusDot" class="w-2 h-2 bg-meta-3 rounded-full animate-pulse"></span>
                <span id="statusText" class="hidden sm:inline">Checking...</span>
            </div>
        </div>
    </div>

    <!-- Chat Container - Optimized -->
    <div class="bg-white rounded-2xl shadow-card border border-stroke/50 overflow-hidden">
        <!-- Messages Area - Optimized Height & Scrolling -->
        <div id="messagesContainer" class="p-4 sm:p-6 bg-gradient-to-b from-gray-2/20 to-white" style="height: 60vh; min-height: 400px; max-height: 600px; overflow-y: auto;">
            <?php if (empty($messages)): ?>
                <!-- Empty State - Enhanced -->
                <div class="flex flex-col items-center justify-center h-full text-center px-4">
                    <div class="w-20 h-20 sm:w-24 sm:h-24 bg-primary/10 rounded-full flex items-center justify-center mb-4">
                        <svg class="w-10 h-10 sm:w-12 sm:h-12 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                        </svg>
                    </div>
                    <h3 class="text-base sm:text-lg font-semibold text-black mb-2">No messages yet</h3>
                    <p class="text-sm text-bodydark max-w-sm">Send a message to start a conversation with our admin support team</p>
                </div>
            <?php else: ?>
                <?php foreach ($messages as $msg): ?>
                    <div class="message-item mb-3 sm:mb-4 <?= $msg['sender_type'] === 'student' ? 'student-message' : 'admin-message' ?>">
                        <?php if ($msg['sender_type'] === 'admin'): ?>
                            <!-- Admin Photo -->
                            <img src="<?= base_url("images/branding/paxs-logo.png") ?>" 
                                 alt="Admin" 
                                 class="message-avatar me-2 sm:me-3 flex-shrink-0" 
                                 onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 width=%2740%27 height=%2740%27 viewBox=%270 0 40 40%27%3E%3Crect width=%2740%27 height=%2740%27 fill=%27%234B49AC%27/%3E%3Ctext x=%2750%25%27 y=%2750%25%27 dominant-baseline=%27middle%27 text-anchor=%27middle%27 fill=%27white%27 font-size=%2718%27 font-weight=%27bold%27%3EA%3C/text%3E%3C/svg%3E'">
                        <?php endif; ?>
                        
                        <div class="message-bubble <?= $msg['sender_type'] === 'student' ? 'bg-primary text-white' : 'bg-white border border-stroke/50 shadow-sm' ?>">
                            <div class="message-text text-sm sm:text-base leading-relaxed"><?= nl2br(esc($msg['message'])) ?></div>
                            <div class="message-time text-xs mt-1.5 <?= $msg['sender_type'] === 'student' ? 'text-white/70' : 'text-bodydark/70' ?>">
                                <?= date('M j, Y g:i A', strtotime($msg['created_at'])) ?>
                            </div>
                        </div>
                        
                        <?php if ($msg['sender_type'] === 'student'): ?>
                            <!-- Student Photo -->
                            <img src="<?= getSessionPhotoSafe() ?>" 
                                 alt="You" 
                                 class="message-avatar ms-2 sm:ms-3 flex-shrink-0">
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <!-- Typing Indicator - Enhanced -->
            <div id="typingIndicator" class="typing-indicator mb-3 sm:mb-4" style="display: none;">
                <img src="<?= base_url("images/branding/paxs-logo.png") ?>" 
                     alt="Admin" 
                     class="message-avatar me-2 sm:me-3 flex-shrink-0" 
                     onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 width=%2740%27 height=%2740%27 viewBox=%270 0 40 40%27%3E%3Crect width=%2740%27 height=%2740%27 fill=%27%234B49AC%27/%3E%3Ctext x=%2750%25%27 y=%2750%25%27 dominant-baseline=%27middle%27 text-anchor=%27middle%27 fill=%27white%27 font-size=%2718%27 font-weight=%27bold%27%3EA%3C/text%3E%3C/svg%3E'">
                <div class="message-bubble bg-white border border-stroke/50 shadow-sm">
                    <div class="flex items-center gap-2">
                        <span class="typing-text text-sm text-bodydark/70 italic">Admin is typing</span>
                        <span class="typing-dots flex gap-1">
                            <span class="dot"></span>
                            <span class="dot"></span>
                            <span class="dot"></span>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Message Input - Optimized -->
        <div class="border-t border-stroke/50 p-4 sm:p-5 bg-white">
            <form id="messageForm" class="flex flex-col sm:flex-row gap-3">
                <textarea 
                    id="messageInput" 
                    class="flex-1 px-4 py-3 border border-stroke rounded-xl focus:border-primary focus:ring-2 focus:ring-primary/20 resize-none transition-all duration-200 text-sm sm:text-base"
                    rows="2" 
                    placeholder="Type your message here... (Shift+Enter for new line)"
                    required
                ></textarea>
                <button 
                    type="submit" 
                    class="px-6 py-3 bg-primary text-white rounded-xl hover:bg-primary/90 active:scale-95 transition-all duration-200 flex items-center justify-center gap-2 font-medium shadow-sm hover:shadow-md whitespace-nowrap"
                    style="min-width: 100px; max-height: 48px;"
                >
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                    </svg>
                    <span>Send</span>
                </button>
            </form>
            <p class="text-xs text-bodydark/60 mt-2 hidden sm:block">Press Enter to send • Shift+Enter for new line</p>
        </div>
    </div>
</div>

<style>
/* Message Layout - Optimized */
.message-item {
    display: flex;
    align-items: flex-end;
    gap: 0.5rem;
    animation: slideIn 0.3s ease-out;
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.message-item.student-message {
    justify-content: flex-end;
}

.message-item.admin-message {
    justify-content: flex-start;
}

/* Avatar Styling - Enhanced */
.message-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #fff;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    flex-shrink: 0;
}

@media (min-width: 640px) {
    .message-avatar {
        width: 40px;
        height: 40px;
    }
}

/* Message Bubble - Enhanced */
.message-bubble {
    max-width: 75%;
    padding: 10px 14px;
    border-radius: 16px;
    word-wrap: break-word;
    position: relative;
    transition: all 0.2s ease;
}

@media (min-width: 640px) {
    .message-bubble {
        max-width: 70%;
        padding: 12px 16px;
        border-radius: 18px;
    }
}

.message-item.student-message .message-bubble {
    border-bottom-right-radius: 4px;
}

.message-item.admin-message .message-bubble {
    border-bottom-left-radius: 4px;
}

.message-item.student-message .message-bubble:hover {
    background-color: rgba(var(--primary-rgb, 75, 73, 172), 0.95);
    box-shadow: 0 4px 12px rgba(75, 73, 172, 0.3);
}

.message-item.admin-message .message-bubble:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    border-color: rgba(75, 73, 172, 0.2);
}

.message-text {
    word-wrap: break-word;
    line-height: 1.6;
}

/* Scrollbar Styling - Modern */
#messagesContainer {
    scroll-behavior: smooth;
}

#messagesContainer::-webkit-scrollbar {
    width: 8px;
}

#messagesContainer::-webkit-scrollbar-track {
    background: #f3f4f6;
    border-radius: 10px;
}

#messagesContainer::-webkit-scrollbar-thumb {
    background: #cbd5e0;
    border-radius: 10px;
    transition: background 0.2s;
}

#messagesContainer::-webkit-scrollbar-thumb:hover {
    background: #a0aec0;
}

/* Typing Indicator - Enhanced */
.typing-indicator {
    display: flex;
    justify-content: flex-start;
    align-items: flex-end;
    gap: 0.5rem;
}

.typing-indicator .message-bubble {
    padding: 10px 14px;
    border-radius: 16px;
    border-bottom-left-radius: 4px;
}

@media (min-width: 640px) {
    .typing-indicator .message-bubble {
        padding: 12px 16px;
        border-radius: 18px;
    }
}

.typing-dots {
    display: inline-flex;
    gap: 3px;
    align-items: center;
}

.typing-dots .dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background-color: #9ca3af;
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
        opacity: 0.4;
    }
    40% {
        transform: translateY(-6px);
        opacity: 1;
    }
}

/* Input Focus Animation */
#messageInput:focus {
    outline: none;
}

/* Button Hover Effect */
button[type="submit"]:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

/* Responsive Adjustments */
@media (max-width: 640px) {
    .message-bubble {
        max-width: 85%;
    }
}

/* Loading State */
.message-sending {
    opacity: 0.6;
}
</style>

<script>
// Declare variables globally so all functions can access them
let lastMessageId = <?= !empty($messages) ? end($messages)['id'] : 0 ?>;
let typingTimer;
let isTyping = false;
let adminOnline = false;

document.addEventListener('DOMContentLoaded', function() {
    
    // Scroll to bottom on load
    scrollToBottom();
    
    // Check admin status immediately on load
    checkAdminStatus();
    
    // Handle form submission
    document.getElementById('messageForm').addEventListener('submit', function(e) {
        e.preventDefault();
        console.log('[MESSAGES] Send button clicked - Form submit triggered');
        console.log('[MESSAGES] Timestamp:', new Date().toISOString());
        
        const messageInput = document.getElementById('messageInput');
        const message = messageInput.value.trim();
        console.log('[MESSAGES] Message content:', message);
        console.log('[MESSAGES] Message length:', message.length);
        
        if (!message) {
            console.warn('[MESSAGES] Message is empty - aborting send');
            return;
        }
        console.log('[MESSAGES] Message validation passed - proceeding to send');
        
        const submitBtn = this.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<svg class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg><span>Sending...</span>';
        console.log('[MESSAGES] Submit button disabled - showing loading state');
        
        const url = '<?= base_url('student/messages/send') ?>';
        const csrfToken = '<?= csrf_token() ?>';
        // Get fresh CSRF hash from meta tag (preferred) or fallback to inline
        let csrfHash = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '<?= csrf_hash() ?>';
        console.log('[MESSAGES] Request URL:', url);
        console.log('[MESSAGES] CSRF Token Name:', csrfToken);
        console.log('[MESSAGES] CSRF Hash (from meta or inline):', csrfHash);
        console.log('[MESSAGES] Meta tag CSRF available:', !!document.querySelector('meta[name="csrf-token"]'));
        
        const requestBody = new URLSearchParams({
            message: message,
            [csrfToken]: csrfHash
        });
        console.log('[MESSAGES] Request body:', requestBody.toString());
        
        // COMPREHENSIVE LOGGING - Check everything
        console.log('========== COMPREHENSIVE SEND DEBUG ==========');
        console.log('[DEBUG] Current URL:', window.location.href);
        console.log('[DEBUG] Request will be sent to:', url);
        console.log('[DEBUG] Request method: POST');
        console.log('[DEBUG] Content-Type: application/x-www-form-urlencoded');
        console.log('[DEBUG] X-Requested-With: XMLHttpRequest');
        console.log('[DEBUG] CSRF Token Name:', csrfToken);
        console.log('[DEBUG] CSRF Hash Value:', csrfHash);
        console.log('[DEBUG] CSRF from meta tag:', document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'));
        console.log('[DEBUG] Session ID (if any):', document.cookie.split('; ').find(row => row.startsWith('ci_session=')));
        console.log('[DEBUG] All cookies:', document.cookie);
        console.log('[DEBUG] Request body params:', {
            message: message,
            csrf_token: csrfToken,
            csrf_hash: csrfHash
        });
        console.log('[DEBUG] Raw request body string:', requestBody.toString());
        console.log('[DEBUG] Filters.php should have exception: student/messages/send');
        console.log('[DEBUG] Route pattern from Routes.php: student/messages/send');
        console.log('[DEBUG] Do patterns match? YES - they should match');
        console.log('[DEBUG] Cache cleared on server? User should confirm');
        console.log('==============================================');
        
        console.log('[MESSAGES] Initiating fetch request...');
        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: requestBody,
            credentials: 'same-origin' // Ensure cookies are sent
        })
        .then(response => {
            console.log('========== RESPONSE DEBUG ==========');
            console.log('[RESPONSE] Status Code:', response.status);
            console.log('[RESPONSE] Status Text:', response.statusText);
            console.log('[RESPONSE] OK:', response.ok);
            console.log('[RESPONSE] Response Type:', response.type);
            console.log('[RESPONSE] Response URL:', response.url);
            console.log('[RESPONSE] Headers:', Object.fromEntries(response.headers.entries()));
            console.log('[RESPONSE] Content-Type:', response.headers.get('content-type'));
            console.log('====================================');
            return response.text().then(text => {
                console.log('[MESSAGES] Raw response text:', text);
                try {
                    const json = JSON.parse(text);
                    console.log('[MESSAGES] Parsed JSON:', json);
                    return json;
                } catch (e) {
                    console.error('[MESSAGES] JSON parse error:', e);
                    console.error('[MESSAGES] Response was not valid JSON');
                    throw new Error('Invalid JSON response: ' + text.substring(0, 200));
                }
            });
        })
        .then(data => {
            console.log('[MESSAGES] Processing response data');
            if (data.success) {
                console.log('[MESSAGES] ✅ Message sent successfully');
                console.log('[MESSAGES] Message data:', data.data);
                console.log('[MESSAGES] New message ID:', data.data.id);
                messageInput.value = '';
                console.log('[MESSAGES] Input cleared');
                appendMessage(data.data, 'student');
                console.log('[MESSAGES] Message appended to UI');
                lastMessageId = data.data.id;
                console.log('[MESSAGES] Last message ID updated:', lastMessageId);
                scrollToBottom();
                console.log('[MESSAGES] Scrolled to bottom');
                // Clear typing status
                stopTyping();
                console.log('[MESSAGES] Typing status cleared');
            } else {
                console.error('[MESSAGES] ❌ Send failed:', data.message);
                alert('Failed to send message: ' + data.message);
            }
        })
        .catch(error => {
            console.error('[MESSAGES] ❌ Network/Fetch error:', error);
            console.error('[MESSAGES] Error stack:', error.stack);
            alert('Network error. Please try again.');
        })
        .finally(() => {
            console.log('[MESSAGES] Request completed - restoring button state');
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg><span>Send</span>';
            console.log('[MESSAGES] Button re-enabled');
            console.log('[MESSAGES] ========================================');
        });
    });
    
    // Typing detection
    const messageInput = document.getElementById('messageInput');
    messageInput.addEventListener('input', function() {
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
    
    // Poll for new messages and typing status every 10 seconds (reduced to avoid rate limiting)
    setInterval(function() {
        fetch('<?= base_url('student/messages/new') ?>/' + lastMessageId)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (data.messages.length > 0) {
                        data.messages.forEach(function(msg) {
                            appendMessage(msg, msg.sender_type);
                            lastMessageId = msg.id;
                        });
                        scrollToBottom();
                    }
                    
                    // Update typing indicator
                    const typingIndicator = document.getElementById('typingIndicator');
                    if (data.is_typing) {
                        typingIndicator.style.display = 'flex';
                        scrollToBottom();
                    } else {
                        typingIndicator.style.display = 'none';
                    }
                }
            })
            .catch(error => console.error('Polling error:', error));
    }, 10000); // 10 seconds
    
    // Poll for admin online status every 30 seconds (reduced to avoid rate limiting)
    setInterval(function() {
        checkAdminStatus();
    }, 30000); // 30 seconds
    
    // Enter to send (Shift+Enter for new line)
    messageInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            document.getElementById('messageForm').dispatchEvent(new Event('submit'));
        }
    });
});

// Define functions globally so they can access the global variables

function sendTypingStatus(typing) {
    fetch('<?= base_url('student/messages/typing') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: new URLSearchParams({
            typing: typing ? 1 : 0,
            '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
        })
    });
}

function stopTyping() {
    clearTimeout(typingTimer);
    isTyping = false;
    sendTypingStatus(false);
}

function appendMessage(msg, senderType) {
    // Check if message already exists to prevent duplicates
    const existingMessage = document.querySelector(`[data-message-id="${msg.id}"]`);
    if (existingMessage) {
        return; // Message already displayed, skip
    }
    
    const isStudent = senderType === 'student';
    const studentPhoto = "<?= getSessionPhotoSafe() ?>";
    const adminPhoto = "<?= base_url("images/branding/paxs-logo.png") ?>";
    const adminPhotoFallback = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40' viewBox='0 0 40 40'%3E%3Crect width='40' height='40' fill='%234B49AC'/%3E%3Ctext x='50%25' y='50%25' dominant-baseline='middle' text-anchor='middle' fill='white' font-size='18' font-weight='bold'%3EA%3C/text%3E%3C/svg%3E";
    
    const messageDiv = document.createElement('div');
    messageDiv.className = `message-item mb-4 ${isStudent ? 'student-message' : 'admin-message'}`;
    messageDiv.setAttribute('data-message-id', msg.id); // Add unique identifier
    
    messageDiv.innerHTML = `
        ${!isStudent ? `<img src="${adminPhoto}" alt="Admin" class="message-avatar me-3" onerror="this.src='${adminPhotoFallback}'">` : ''}
        <div class="message-bubble ${isStudent ? 'bg-primary text-white' : 'bg-white border border-stroke'}">
            <div class="message-text text-sm">${escapeHtml(msg.message).replace(/\n/g, '<br>')}</div>
            <div class="message-time text-xs mt-1 ${isStudent ? 'text-white/70' : 'text-bodydark'}">
                ${formatTime(msg.created_at)}
            </div>
        </div>
        ${isStudent ? `<img src="${studentPhoto}" alt="You" class="message-avatar ms-3">` : ''}
    `;
    
    // Insert before typing indicator to keep it at bottom
    const container = document.getElementById('messagesContainer');
    const typingIndicator = document.getElementById('typingIndicator');
    container.insertBefore(messageDiv, typingIndicator);
}

function scrollToBottom() {
    const container = document.getElementById('messagesContainer');
    container.scrollTop = container.scrollHeight;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatTime(dateStr) {
    const date = new Date(dateStr);
    return date.toLocaleDateString('en-US', { 
        month: 'short', 
        day: 'numeric', 
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
        hour12: true
    });
}

function checkAdminStatus() {
    fetch('<?= base_url('student/messages/admin-status') ?>')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                adminOnline = data.online;
                updateStatusBadge(data.online);
            }
        })
        .catch(error => {
            console.error('Admin status check error:', error);
            updateStatusBadge(false);
        });
}

function updateStatusBadge(isOnline) {
    const badge = document.getElementById('adminStatusBadge');
    const dot = document.getElementById('statusDot');
    const text = document.getElementById('statusText');
    
    if (isOnline) {
        // Online - green
        badge.className = 'flex items-center gap-2 px-3 py-1.5 bg-meta-3/10 text-meta-3 rounded-full text-xs sm:text-sm font-medium';
        dot.className = 'w-2 h-2 bg-meta-3 rounded-full animate-pulse';
        text.textContent = 'Online';
    } else {
        // Offline - gray
        badge.className = 'flex items-center gap-2 px-3 py-1.5 bg-gray-100 text-gray-500 rounded-full text-xs sm:text-sm font-medium';
        dot.className = 'w-2 h-2 bg-gray-400 rounded-full';
        text.textContent = 'Offline';
    }
}
</script>

<?= $this->endSection() ?>
