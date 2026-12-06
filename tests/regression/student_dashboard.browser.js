// Run with agent-browser eval --stdin on the isolated student_dashboard_preview.php.
// All purchases and pre-orders below use browser-only responses.
(async () => {
    const originals = { fetch: window.fetch, modal: window.openVariationModal, toast: window.Utils?.showToast, timeout: window.setTimeout, isStudent: window.APP_CONFIG.isStudent };
    const results = [];
    const check = (value, label) => { if (!value) throw new Error(label); results.push(label); };
    const json = body => new Response(JSON.stringify(body), { headers: { 'Content-Type': 'application/json' } });
    let modalCall, toastCall, requests = [];
    const button = document.querySelector('.home-product-actions button');
    const originalButton = button.innerHTML;
    const originalStats = Object.fromEntries(['total-orders', 'pending-orders', 'ready-orders', 'cart-items', 'total-spent'].map(id => [id, document.getElementById(id).textContent]));
    try {
        window.APP_CONFIG.isStudent = true;
        window.setTimeout = () => 0; // Prevent test redirects and toasts from navigating.
        window.openVariationModal = (...args) => { modalCall = args; };
        window.Utils.showToast = (...args) => { toastCall = args; };

        window.fetch = async () => json({ success: true, data: { totalOrders: 18, pendingOrders: 4, readyOrders: 2, cartCount: 5, totalSpent: 2345.5 } });
        await refreshDashboardStats();
        check(document.getElementById('total-orders').textContent === '18' && document.getElementById('pending-orders').textContent === '4', 'Order and pending counters consume the real camelCase API contract');
        check(document.getElementById('ready-orders').textContent === '2' && document.getElementById('cart-items').textContent === '5', 'Pickup and cart counters refresh');
        check(document.getElementById('total-spent').textContent === '₱2,345.50', 'Completed spending keeps peso formatting');
        window.fetch = async () => new Response('', { status: 500 });
        await refreshDashboardStats();
        check(document.getElementById('total-orders').textContent === '18', 'Failed statistics refresh preserves the last values');

        await addToCart(900000);
        check(modalCall?.[0] === 900000 && modalCall?.[1] === 'cart', 'Add to cart retains variation selection');
        window.fetch = async () => json({ success: true, data: { has_variations: true } });
        await buyNow(900000, 1, button);
        check(modalCall?.[1] === 'buy_now', 'Buy now retains variation selection');

        window.fetch = async url => String(url).includes('has-variations')
            ? json({ success: true, data: { has_variations: false } })
            : json({ success: false, message: 'Fixture checkout failure' });
        await buyNow(900000, 1, button);
        check(!button.disabled && button.innerHTML === originalButton && toastCall?.[0] === 'Fixture checkout failure', 'Failed direct checkout restores the clicked button without relying on window.event');

        window.fetch = async (url, options) => {
            requests.push({ url: String(url), body: options?.body });
            return json(String(url).endsWith('/check') ? { success: true, results: { 900010: true } } : { success: true });
        };
        await addToPreOrder(900010);
        check(requests.length === 1 && toastCall?.[1] === 'info', 'Existing pre-orders are not added twice');
        requests = [];
        window.fetch = async (url, options) => {
            requests.push({ url: String(url), body: options?.body });
            return json(String(url).endsWith('/check') ? { success: true, results: {} } : { success: true, message: 'Fixture pre-order saved', pre_orders_count: 1 });
        };
        await addToPreOrder(900010);
        check(requests.length === 2 && JSON.parse(requests[1].body).product_id === 900010 && toastCall?.[1] === 'success', 'Out-of-stock cards retain the pre-order flow');

        window.APP_CONFIG.isStudent = false;
        requests = [];
        modalCall = null;
        await addToCart(900000);
        await buyNow(900000, 1, button);
        await addToPreOrder(900010);
        check(!modalCall && !requests.length && toastCall?.[1] === 'warning', 'Guests are prompted to sign in before changing cart or orders');
        check(document.querySelectorAll('.home-product-card').length === 7, 'In-stock and out-of-stock products both render');
        check([...document.querySelectorAll('.home-product-actions button')].every(b => b.getAttribute('aria-label')), 'Product actions have distinct accessible names');
        return JSON.stringify({ passed: results.length, checks: results });
    } finally {
        window.fetch = originals.fetch;
        window.openVariationModal = originals.modal;
        window.Utils.showToast = originals.toast;
        window.setTimeout = originals.timeout;
        window.APP_CONFIG.isStudent = originals.isStudent;
        for (const [id, value] of Object.entries(originalStats)) document.getElementById(id).textContent = value;
        button.innerHTML = originalButton;
        button.disabled = false;
    }
})()
