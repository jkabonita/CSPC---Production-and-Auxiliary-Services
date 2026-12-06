// Run through agent-browser eval --stdin on the authenticated admin dashboard.
// Responses are replaced only in this browser; no application records are written.
(async () => {
    const realFetch = window.fetch;
    const results = [];
    const check = (value, label) => { if (!value) throw new Error(label); results.push(label); };
    const json = (body, status = 200) => new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });
    const payload = '<img src=x onerror="window.dashboardInjected=true">';
    let fail = '';
    window.fetch = async (url, options = {}) => {
        const endpoint = String(url).split('/').pop();
        if (endpoint.startsWith(fail) && fail) return json({ error: 'Fixture failure' }, 500);
        if (endpoint === 'recent-orders-data') return json({ success: true, orders: [{ id: 10, order_number: payload, student_name: payload, student_number: '2026-001', total_amount: '1234.50', status: 'completed', formatted_date: 'Dec 7, 2026 10:00 AM' }] });
        if (endpoint === 'recent-activity') return json({ success: true, activities: [{ title: payload, description: payload, time: 'Just now', type: 'success' }] });
        if (endpoint === 'orderStatusData') return json({ labels: ['Completed'], data: [3], backgroundColor: ['#28a745'] });
        if (endpoint === 'quick-stats') return json({ success: true, todays_orders: 12, total_revenue: 1234.5, orders_growth: -25, revenue_growth: null, total_vehicle_passes: 7, pending_vehicle_passes: 2, total_students: 15, new_students_month: 3 });
        if (endpoint.startsWith('revenueData')) {
            const period = new URL(String(url), location.href).searchParams.get('period');
            const days = { '7days': 7, '30days': 30, '90days': 90 }[period];
            await new Promise((resolve, reject) => {
                const timer = setTimeout(resolve, days === 30 ? 50 : 5);
                options.signal?.addEventListener('abort', () => { clearTimeout(timer); reject(new DOMException('Aborted', 'AbortError')); }, { once: true });
            });
            return json({ success: true, dates: Array.from({ length: days }, (_, i) => 'Day ' + i), revenues: Array(days).fill(100), period });
        }
        return realFetch(url, options);
    };
    try {
        await refreshOrders();
        const tbody = document.getElementById('recent-orders-tbody');
        check(!tbody.querySelector('img') && tbody.textContent.includes(payload), 'Order/customer markup renders as text');
        check(tbody.textContent.includes('1,234.50'), 'Amounts include thousands separators and two decimals');
        check(tbody.querySelector('button[data-order-id="10"]'), 'Order details has a keyboard-accessible button');
        await refreshActivity();
        const activity = document.getElementById('recent-activity');
        check(!activity.querySelector('img') && activity.textContent.includes(payload), 'Activity markup renders as text');
        check(!window.dashboardInjected, 'Untrusted text cannot execute scripts');
        await initializeOrderStatusChart();
        check(Chart.getChart('order-status-chart').data.datasets[0].backgroundColor[0] === '#28a745', 'Chart uses the API status color');
        await updateDashboardStats();
        check(document.getElementById('todays-orders').textContent === '12', 'Today count refreshes without resetting to zero');
        check(document.getElementById('total-students').textContent === '15' && document.getElementById('total-vehicle-passes').textContent === '7', 'All metric cards refresh');
        check(document.getElementById('orders-growth').textContent.startsWith('-25%'), 'Negative growth stays negative');
        check(document.getElementById('revenue-growth').textContent === 'No prior 30-day baseline', 'Missing baselines have an explicit label');
        await Promise.all([updateChart('30days'), updateChart('90days')]);
        check(Chart.getChart('sales-chart').data.labels.length === 90 && document.getElementById('revenue-period-label').textContent === 'Last 3 Months', 'Latest filter wins when responses arrive out of order');
        fail = 'recent-activity'; await refreshActivity();
        check(activity.textContent.includes('Unable to load') && !document.getElementById('refresh-activity').disabled, 'Activity failure is visible and can be retried');
        fail = 'recent-orders-data'; await refreshOrders();
        check(tbody.textContent.includes('Unable to load') && !document.getElementById('refresh-orders').disabled, 'Order failure is visible and can be retried');
        fail = 'quick-stats'; await updateDashboardStats();
        check(document.getElementById('todays-orders').textContent === '12' && !document.getElementById('dashboard-stats-feedback').hidden, 'Failed refresh preserves the last statistics');
        fail = 'revenueData'; await updateChart('7days');
        check(document.getElementById('revenue-chart-feedback').textContent.includes('Unable to load'), 'Revenue failure is shown instead of a blank chart');
        fail = 'orderStatusData'; await initializeOrderStatusChart();
        check(document.getElementById('order-chart-feedback').textContent.includes('Unable to load'), 'Status failure is shown instead of an empty chart');
        return JSON.stringify({ passed: results.length, checks: results });
    } finally {
        window.fetch = realFetch;
        await Promise.all([refreshOrders(), refreshActivity(), updateDashboardStats(), updateChart('7days'), initializeOrderStatusChart()]);
    }
})()
