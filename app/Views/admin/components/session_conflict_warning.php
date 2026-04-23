<!-- Session Conflict Warning Component -->
<?php if (isset($session_warning) && $session_warning): ?>
<div class="alert alert-warning alert-dismissible fade show mb-3" role="alert" id="sessionConflictAlert">
    <div class="d-flex align-items-center">
        <i class="mdi mdi-account-switch me-2"></i>
        <div class="flex-grow-1">
            <strong>Session Conflict Detected</strong><br>
            <small><?= esc($session_warning['message']) ?></small>
            
            <?php if (!empty($session_warning['other_sessions'])): ?>
                <div class="mt-2">
                    <small class="text-muted">Other active sessions:</small>
                    <?php foreach ($session_warning['other_sessions'] as $type => $data): ?>
                        <span class="badge bg-info text-dark me-1"><?= ucfirst($type) ?>: <?= esc($data['name']) ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="ms-3">
            <button type="button" class="btn btn-sm btn-warning" onclick="clearOtherSessions()">
                <i class="mdi mdi-logout me-1"></i>Clear Other Sessions
            </button>
        </div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>

<script>
function clearOtherSessions() {
    if (confirm('This will log out all other user types. Are you sure?')) {
        fetch('<?= base_url('admin/clear-other-sessions') ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('sessionConflictAlert').style.display = 'none';
                if (typeof showToast === 'function') {
                    showToast(data.message || 'Other sessions cleared successfully', 'success');
                }
                // Reload page to refresh session state
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            } else {
                if (typeof showToast === 'function') {
                    showToast(data.message || 'Failed to clear sessions', 'error');
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            if (typeof showToast === 'function') {
                showToast('Network error occurred', 'error');
            }
        });
    }
}
</script>
<?php endif; ?>