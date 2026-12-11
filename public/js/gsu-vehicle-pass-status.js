/* Submit the review once and keep server error messages visible to the reviewer. */
(() => {
    const form = document.getElementById('statusUpdateForm');
    if (!form) return;
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        if (button.disabled) return;
        const originalText = button.innerHTML;
        const formData = new FormData(form);
        const csrfName = document.querySelector('meta[name="csrf-token-name"]')?.content;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        if (csrfName && csrfToken) formData.set(csrfName, csrfToken);
        const payload = {};
        formData.forEach((value, key) => {
            if (key.endsWith('[]')) (payload[key.slice(0, -2)] ??= []).push(value);
            else payload[key] = value;
        });
        button.disabled = true;
        button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Updating…';
        let saved = false;
        try {
            const response = await fetch(form.action, {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify(payload),
            });
            if (response.redirected) throw new Error('Your session has expired. Please sign in again.');
            const data = await response.json().catch(() => null);
            if (!response.ok || !data?.success) {
                throw new Error(data?.message || (response.status === 401
                    ? 'Your session has expired. Please sign in again.'
                    : 'The status could not be saved. Please try again.'));
            }
            saved = true;
            Utils.showToast(data.message || 'Status updated successfully.', 'success');
            closeStatusModal();
            setTimeout(() => window.location.reload(), 1500);
        } catch (error) {
            Utils.showToast(error instanceof TypeError ? 'Connection failed. Please try again.' : error.message, 'error');
        } finally {
            if (!saved) {
                button.disabled = false;
                button.innerHTML = originalText;
            }
        }
    });
})();
