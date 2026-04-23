<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?= $this->section('page_title') ?>Student Messages<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
<li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Dashboard</a></li>
<li class="breadcrumb-item active" aria-current="page">Messages</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="content-wrapper">
    <div class="row">
        <div class="col-12">
            <div class="page-header mb-4">
                <div class="d-flex align-items-center">
                    <div>
                        <h3 class="page-title">
                            <i class="mdi mdi-message-text menu-icon"></i> Student Messages
                        </h3>
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Dashboard</a></li>
                                <li class="breadcrumb-item active" aria-current="page">Messages</li>
                            </ol>
                        </nav>
                    </div>
                    <div class="ms-auto">
                        <span class="badge badge-primary" style="font-size: 14px; padding: 8px 16px;">
                            <?= $totalUnread ?> Unread Message<?= $totalUnread != 1 ? 's' : '' ?>
                        </span>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <?php if (empty($conversations)): ?>
                        <div class="text-center py-5" id="emptyState">
                            <i class="mdi mdi-message-text-outline" style="font-size: 64px; color: #ccc;"></i>
                            <h4 class="mt-3 text-muted">No messages yet</h4>
                            <p class="text-muted">Student messages will appear here when they contact you.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive" id="conversationsTable">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Last Message</th>
                                        <th>Time</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody id="conversationsBody">
                                    <?php foreach ($conversations as $conv): ?>
                                        <?php 
                                            // Use photo helper for proper photo URL resolution
                                            $photoUrl = getStudentPhotoSafe($conv);
                                        ?>
                                        <tr class="<?= $conv['unread_count'] > 0 ? 'table-primary' : '' ?> clickable-row" 
                                            data-student-id="<?= $conv['student_id'] ?>"
                                            data-href="<?= base_url('admin/messages/conversation/' . $conv['student_id']) ?>"
                                            style="cursor: pointer;">
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <img src="<?= $photoUrl ?>" 
                                                         alt="<?= esc($conv['name'] ?? 'Student') ?>" 
                                                         class="rounded-circle me-2" 
                                                         style="width: 40px; height: 40px; object-fit: cover;"
                                                         onerror="this.onerror=null;">
                                                    <div>
                                                        <h6 class="mb-0"><?= esc($conv['name'] ?? 'Student') ?></h6>
                                                        <small class="text-muted"><?= esc($conv['email']) ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="message-preview">
                                                    <?= esc(substr($conv['last_message'], 0, 60)) ?><?= strlen($conv['last_message']) > 60 ? '...' : '' ?>
                                                </div>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?= date('M j, Y g:i A', strtotime($conv['last_message_time'])) ?>
                                                </small>
                                            </td>
                                            <td>
                                                <?php if ($conv['unread_count'] > 0): ?>
                                                    <span class="badge badge-danger">
                                                        <?= $conv['unread_count'] ?> New
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge badge-success">Read</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.avatar-sm {
    width: 40px;
    height: 40px;
}

.avatar-title {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 18px;
}

.bg-soft-primary {
    background-color: rgba(98, 89, 202, 0.1);
}

.message-preview {
    max-width: 400px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.table-primary {
    background-color: rgba(98, 89, 202, 0.05);
}

.table-hover tbody tr:hover {
    background-color: rgba(0, 0, 0, 0.02);
}

.clickable-row:hover {
    background-color: rgba(98, 89, 202, 0.08) !important;
    transition: background-color 0.2s ease;
}

/* New message animation */
@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateX(-10px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.new-conversation {
    animation: slideIn 0.3s ease-out;
}

/* Pulse animation for updated conversations */
@keyframes pulse {
    0%, 100% {
        background-color: rgba(98, 89, 202, 0.05);
    }
    50% {
        background-color: rgba(98, 89, 202, 0.15);
    }
}

.updated-conversation {
    animation: pulse 1s ease-in-out;
}
</style>

<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
// Make table rows clickable
$(document).ready(function() {
    // Click handler for conversation rows
    $(document).on('click', '.clickable-row', function(e) {
        // Don't trigger if clicking on a link or button
        if ($(e.target).closest('a, button').length === 0) {
            window.location.href = $(this).data('href');
        }
    });
});

// jQuery is guaranteed to be loaded here
(function($) {
    
    // Real-time updates for messages list
    let lastUpdateTime = Date.now();
    let previousUnreadCounts = {}; // Track unread counts per student
    let isFirstLoad = true; // Flag to prevent sound on initial load

    function updateConversations() {
        console.log('🔄 Checking for new messages...');
        
        $.ajax({
            url: '<?= base_url('admin/messages/conversations-data') ?>',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    console.log('✅ Received conversations data:', response.data.length);
                    
                    // Update total unread count
                    const totalUnread = response.total_unread || 0;
                    $('.badge-primary').first().text(totalUnread + ' Unread Message' + (totalUnread != 1 ? 's' : ''));
                    
                    // Update sidebar badge
                    if (totalUnread > 0) {
                        $('#sidebar-unread-messages').text(totalUnread).show();
                    } else {
                        $('#sidebar-unread-messages').hide();
                    }
                    
                    // If no conversations, show empty state
                    if (response.data.length === 0) {
                        $('#conversationsTable').html(`
                            <div class="text-center py-5">
                                <i class="mdi mdi-message-text-outline" style="font-size: 64px; color: #ccc;"></i>
                                <h4 class="mt-3 text-muted">No messages yet</h4>
                                <p class="text-muted">Student messages will appear here when they contact you.</p>
                            </div>
                        `);
                        return;
                    }
                    
                    // Update conversations table
                    updateConversationsTable(response.data);
                }
            },
            error: function(xhr, status, error) {
                console.error('❌ Failed to update conversations:', error);
            }
        });
    }

    function updateConversationsTable(conversations) {
        const tbody = $('#conversationsBody');
        const existingRows = {};
        
        // Store existing rows by student_id
        tbody.find('tr').each(function() {
            const studentId = $(this).data('student-id');
            existingRows[studentId] = $(this);
        });
        
        // Process each conversation
        conversations.forEach(function(conv) {
            const existingRow = existingRows[conv.student_id];
            const newRow = createConversationRow(conv);
            const studentId = conv.student_id;
            const currentUnread = conv.unread_count || 0;
            const previousUnread = previousUnreadCounts[studentId] || 0;
            
            if (existingRow) {
                // Update existing row
                const oldMessagePreview = existingRow.find('.message-preview').text().trim();
                const newMessagePreview = conv.last_message.substring(0, 60);
                
                // Check if conversation was updated
                if (oldMessagePreview !== newMessagePreview) {
                    console.log('🔔 Conversation updated:', conv.name);
                    existingRow.replaceWith(newRow);
                    $(newRow).addClass('updated-conversation');
                    
                    // Play notification sound ONLY if unread count increased (new messages)
                    if (!isFirstLoad && currentUnread > previousUnread && currentUnread > 0) {
                        console.log('🔊 New message from:', conv.name, '- Count increased from', previousUnread, 'to', currentUnread);
                        playNotificationSound();
                    }
                }
                
                delete existingRows[conv.student_id];
            } else {
                // New conversation - only play sound if not first load
                console.log('🆕 New conversation detected:', conv.name);
                tbody.prepend(newRow);
                $(newRow).addClass('new-conversation');
                
                if (!isFirstLoad && currentUnread > 0) {
                    console.log('🔊 New conversation with unread messages:', conv.name);
                    playNotificationSound();
                }
            }
            
            // Update the tracked unread count for this student
            previousUnreadCounts[studentId] = currentUnread;
        });
        
        // Remove conversations that no longer exist
        Object.values(existingRows).forEach(function(row) {
            row.fadeOut(300, function() { $(this).remove(); });
        });
    }

    function createConversationRow(conv) {
        // Use photo helper for proper photo URL resolution
        const photoUrl = '<?= base_url("profile-photo/") ?>' + (conv.photo || conv.google_photo || conv.profile_photo || 'default');
        
        const messagePrev = conv.last_message.substring(0, 60) + (conv.last_message.length > 60 ? '...' : '');
        const date = new Date(conv.last_message_time);
        const formattedDate = date.toLocaleString('en-US', { 
            month: 'short', 
            day: 'numeric', 
            year: 'numeric', 
            hour: 'numeric', 
            minute: '2-digit', 
            hour12: true 
        });
        
        const badgeHtml = conv.unread_count > 0 
            ? `<span class="badge badge-danger">${conv.unread_count} New</span>` 
            : '<span class="badge badge-success">Read</span>';
        
        const rowClass = conv.unread_count > 0 ? 'table-primary' : '';
        
        return `
            <tr class="${rowClass} clickable-row" 
                data-student-id="${conv.student_id}"
                data-href="${window.baseURL}admin/messages/conversation/${conv.student_id}"
                style="cursor: pointer;">
                <td>
                    <div class="d-flex align-items-center">
                        <img src="${photoUrl}" 
                             alt="${escapeHtml(conv.name || 'Student')}" 
                             class="rounded-circle me-2" 
                             style="width: 40px; height: 40px; object-fit: cover;"
                             onerror="this.onerror=null;">
                        <div>
                            <h6 class="mb-0">${escapeHtml(conv.name || 'Student')}</h6>
                            <small class="text-muted">${escapeHtml(conv.email)}</small>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="message-preview">
                        ${escapeHtml(messagePrev)}
                    </div>
                </td>
                <td>
                    <small class="text-muted">
                        ${formattedDate}
                    </small>
                </td>
                <td>
                    ${badgeHtml}
                </td>
            </tr>
        `;
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function playNotificationSound() {
        // Simple notification sound using Web Audio API
        try {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            oscillator.frequency.value = 800;
            oscillator.type = 'sine';
            
            gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.2);
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.2);
        } catch (e) {
            console.warn('Could not play notification sound:', e);
        }
    }

    // Initialize when DOM is ready
    $(document).ready(function() {
        console.log('📱 Real-time message updates initialized');
        
        // Load initial state without playing sound
        updateConversations();
        
        // After first load, enable sound notifications
        setTimeout(function() {
            isFirstLoad = false;
            console.log('✅ First load complete - notification sounds enabled');
        }, 1000);
        
        // Poll for updates every 5 seconds
        setInterval(updateConversations, 5000);
    });
})(jQuery);
</script>
<?= $this->endSection() ?>
