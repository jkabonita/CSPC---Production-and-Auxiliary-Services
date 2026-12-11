// Loaded only by the isolated PHP fixture with ?mock=1. Never sends application requests.
window.__fixtureRequests = [];
window.__fixtureErrors = [];
window.addEventListener('error', event => window.__fixtureErrors.push(event.message));
window.addEventListener('unhandledrejection', event => window.__fixtureErrors.push(String(event.reason)));
window.fetch = async (input, options = {}) => {
    const path = new URL(String(input), location.href).pathname;
    window.__fixtureRequests.push({ path, method: options.method || 'GET' });
    let data = { success: true, count: 0, pre_orders_count: 0 };
    if (path === '/api/profile/check-setup-status') {
        const office = new URLSearchParams(location.search).get('setup') === 'office';
        data = { success: true, setup_required: office ? [] : ['student_id'], student_status: { student_id_office_pending: office, has_student_id: false } };
        if (new URLSearchParams(location.search).get('setup') === 'password') data.setup_required = ['password'];
    }
    if (path === '/api/cart') data = { success: true, data: { cart_items: [], total: 0 } };
    if (path === '/student/pre-orders/items') data = { success: true, pre_order_items: [], available_items: [], pre_orders_count: 0 };
    if (path === '/api/universal-notifications/') data = { success: true, notifications: [], total_unread: 0 };
    if (path.includes('/student/messages/new/')) data = { success: true, messages: [], is_typing: false };
    if (path.endsWith('/admin-status')) data = { success: true, online: true };
    if (path.endsWith('/stats')) data = { success: true, data: { totalOrders: 12, pendingOrders: 2, readyOrders: 1, cartCount: 3, totalSpent: 1450.5 } };
    if (options.method === 'POST') return new Response(JSON.stringify({ success: false, message: 'Mutations require an explicit browser test response.' }), { status: 400, headers: { 'Content-Type': 'application/json' } });
    return new Response(JSON.stringify(data), { headers: { 'Content-Type': 'application/json' } });
};
