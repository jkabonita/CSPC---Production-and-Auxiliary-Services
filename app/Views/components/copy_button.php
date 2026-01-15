<!-- Copy to Clipboard Global Component -->
<script>
if (typeof window.copyToClipboard === 'undefined') {
    window.copyToClipboard = function(text, button) {
        navigator.clipboard.writeText(text).then(() => {
            // Store original button content
            const originalHTML = button.innerHTML;
            
            // Show success feedback
            button.innerHTML = '<i class="mdi mdi-check"></i>';
            button.classList.remove('btn-outline-primary', 'btn-outline-secondary');
            button.classList.add('btn-success');
            
            // Show toast notification if available
            if (typeof showToast !== 'undefined') {
                showToast('Copied: ' + text, 'success');
            }
            
            // Reset button after 2 seconds
            setTimeout(() => {
                button.innerHTML = originalHTML;
                button.classList.remove('btn-success');
                button.classList.add('btn-outline-primary');
            }, 2000);
        }).catch(err => {
            console.error('Failed to copy:', err);
            if (typeof showToast !== 'undefined') {
                showToast('Failed to copy to clipboard', 'error');
            } else {
                alert('Failed to copy to clipboard');
            }
        });
    };
}
</script>

<style>
.copy-btn {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
    transition: all 0.2s ease;
    border-radius: 0.375rem;
    cursor: pointer;
}

.copy-btn:hover {
    transform: scale(1.05);
}

.copy-btn i {
    font-size: 1rem;
}

.gap-2 {
    gap: 0.5rem !important;
}

.d-inline-flex {
    display: inline-flex !important;
}

.align-items-center {
    align-items: center !important;
}
</style>
