(() => {
    'use strict';
    const root = document.getElementById('admin-dashboard');
    if (!root) return;
    const base = root.dataset.dashboardUrl.replace(/\/$/, '');
    const money = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' });
    const count = new Intl.NumberFormat('en-PH');
    let salesChart = null;
    let statusChart = null;
    let revenueRequest = null;
    let selectedPeriod = '7days';
    const pending = new Set();
    const periods = { '7days': 'Last 7 Days', '30days': 'Last 30 Days', '90days': 'Last 3 Months' };
    const byId = (id) => document.getElementById(id);
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));
    const statusColor = (status) => ({ pending: 'warning', confirmed: 'info', ready: 'primary', completed: 'success', cancelled: 'danger' }[status] || 'secondary');

    async function request(endpoint, options = {}) {
        const response = await fetch(base + '/' + endpoint, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, ...options });
        if (!response.ok || response.redirected) throw new Error('Dashboard request failed: ' + response.status);
        const data = await response.json();
        if (!data || data.error || data.success === false) throw new Error('Dashboard data unavailable');
        return data;
    }

    function feedback(id, text) {
        const element = byId(id);
        element.textContent = text;
        element.hidden = !text;
    }

    function chartVisibility(id, visible) {
        byId(id).parentElement.hidden = !visible;
    }

    async function initializeSalesChart(period = selectedPeriod) {
        if (!Object.hasOwn(periods, period)) period = '7days';
        selectedPeriod = period;
        if (revenueRequest) revenueRequest.abort();
        const controller = new AbortController();
        revenueRequest = controller;
        byId('revenue-period-label').textContent = periods[period];
        root.querySelectorAll('[onclick^="updateChart"]').forEach((item) => {
            const active = item.getAttribute('onclick').includes("'" + period + "'");
            item.classList.toggle('active', active);
            if (active) item.setAttribute('aria-current', 'true');
            else item.removeAttribute('aria-current');
        });
        feedback('revenue-chart-feedback', 'Loading revenue...');
        try {
            const data = await request('revenueData?period=' + period, { signal: controller.signal });
            if (controller.signal.aborted) return;
            if (!Array.isArray(data.dates) || !Array.isArray(data.revenues) || data.dates.length !== data.revenues.length) throw new Error('Invalid revenue data');
            if (typeof Chart === 'undefined') throw new Error('Chart library unavailable');
            if (salesChart) salesChart.destroy();
            chartVisibility('sales-chart', true);
            salesChart = new Chart(byId('sales-chart'), {
                type: 'line',
                data: { labels: data.dates, datasets: [{ label: 'Revenue (PHP)', data: data.revenues.map(Number), borderColor: '#4b49ac', backgroundColor: 'rgba(75, 73, 172, .08)', borderWidth: 2, fill: true, tension: .25, pointRadius: period === '90days' ? 0 : 3 }] },
                options: { responsive: true, maintainAspectRatio: false, animation: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: (context) => money.format(context.parsed.y) } } }, scales: { x: { grid: { display: false }, ticks: { maxTicksLimit: 7, maxRotation: 0 } }, y: { beginAtZero: true, ticks: { callback: (value) => money.format(value) } } } }
            });
            feedback('revenue-chart-feedback', data.revenues.some((value) => Number(value) > 0) ? '' : 'No revenue recorded for this period.');
        } catch (error) {
            if (error.name === 'AbortError') return;
            chartVisibility('sales-chart', false);
            feedback('revenue-chart-feedback', 'Unable to load revenue. Select a period to try again.');
        }
    }

    async function initializeOrderStatusChart() {
        if (pending.has('status')) return;
        pending.add('status');
        try {
            const data = await request('orderStatusData');
            if (!Array.isArray(data.labels) || !Array.isArray(data.data) || data.labels.length !== data.data.length) throw new Error('Invalid order status data');
            if (statusChart) { statusChart.destroy(); statusChart = null; }
            byId('order-status-legend').replaceChildren();
            if (!data.data.some((value) => Number(value) > 0)) {
                chartVisibility('order-status-chart', false);
                feedback('order-chart-feedback', 'No orders yet. Status distribution will appear when orders are received.');
                return;
            }
            if (typeof Chart === 'undefined') throw new Error('Chart library unavailable');
            const colors = data.labels.map((label, index) => data.backgroundColor?.[index] || '#64748b');
            chartVisibility('order-status-chart', true);
            statusChart = new Chart(byId('order-status-chart'), {
                type: 'doughnut',
                data: { labels: data.labels, datasets: [{ data: data.data.map(Number), backgroundColor: colors }] },
                options: { responsive: true, maintainAspectRatio: false, animation: false, plugins: { legend: { display: false } } }
            });
            data.labels.forEach((label, index) => {
                const row = document.createElement('div');
                row.className = 'd-flex justify-content-between align-items-center mb-2';
                const labelContainer = document.createElement('span');
                const dot = document.createElement('span');
                Object.assign(dot.style, { display: 'inline-block', width: '12px', height: '12px', marginRight: '8px', borderRadius: '50%', backgroundColor: colors[index] });
                labelContainer.append(dot, document.createTextNode(String(label)));
                const total = document.createElement('strong');
                total.textContent = count.format(Number(data.data[index]) || 0);
                row.append(labelContainer, total);
                byId('order-status-legend').append(row);
            });
            feedback('order-chart-feedback', '');
        } catch (error) {
            chartVisibility('order-status-chart', false);
            byId('order-status-legend').replaceChildren();
            feedback('order-chart-feedback', 'Unable to load order status. Refresh the page to try again.');
        } finally { pending.delete('status'); }
    }

    async function loadRecentOrders() {
        if (pending.has('orders')) return;
        pending.add('orders');
        const button = byId('refresh-orders');
        button.disabled = true;
        const tbody = byId('recent-orders-tbody');
        tbody.setAttribute('aria-busy', 'true');
        try {
            const data = await request('recent-orders-data');
            if (!Array.isArray(data.orders)) throw new Error('Invalid orders data');
            tbody.innerHTML = data.orders.length ? data.orders.map((order) => {
                const id = Number(order.id);
                const reference = escapeHtml(order.order_number || order.id);
                const link = Number.isSafeInteger(id) && id > 0 ? '<button type="button" class="dashboard-order-link" data-order-id="' + id + '">#' + reference + '</button>' : '#' + reference;
                return '<tr><td>' + link + '</td><td><div>' + escapeHtml(order.student_name || 'Unknown') + '</div><small class="text-muted">' + escapeHtml(order.student_number) + '</small></td><td><strong>' + money.format(Number(order.total_amount) || 0) + '</strong></td><td><span class="badge badge-' + statusColor(order.status) + '">' + escapeHtml(order.status || 'Unknown') + '</span></td><td><small class="text-muted">' + escapeHtml(order.formatted_date || 'Unknown') + '</small></td></tr>';
            }).join('') : '<tr><td colspan="5" class="text-center py-4 text-muted">No recent orders found.</td></tr>';
        } catch (error) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-danger" role="status">Unable to load recent orders. Use Refresh to try again.</td></tr>';
        } finally { pending.delete('orders'); button.disabled = false; tbody.removeAttribute('aria-busy'); }
    }

    async function loadRecentActivity() {
        if (pending.has('activity')) return;
        pending.add('activity');
        const button = byId('refresh-activity');
        button.disabled = true;
        const container = byId('recent-activity');
        container.setAttribute('aria-busy', 'true');
        try {
            const data = await request('recent-activity');
            if (!Array.isArray(data.activities)) throw new Error('Invalid activity data');
            const icons = { info: 'mdi mdi-shopping', warning: 'mdi mdi-car', primary: 'mdi mdi-check-circle', success: 'mdi mdi-account-plus', secondary: 'mdi mdi-clock-outline' };
            container.innerHTML = data.activities.length ? data.activities.map((activity) => {
                const type = Object.hasOwn(icons, activity.type) ? activity.type : 'secondary';
                return '<div class="d-flex align-items-start mb-3 pb-3 border-bottom"><div class="dashboard-activity-icon bg-' + type + ' text-white"><i class="' + icons[type] + '" aria-hidden="true"></i></div><div class="dashboard-activity-copy"><h6 class="mb-1">' + escapeHtml(activity.title) + '</h6><p class="text-muted small mb-1">' + escapeHtml(activity.description) + '</p><small class="text-muted">' + escapeHtml(activity.time) + '</small></div></div>';
            }).join('') : '<p class="text-center py-4 text-muted">No recent activity.</p>';
        } catch (error) {
            container.innerHTML = '<p class="text-center py-4 text-danger">Unable to load recent activity. Use Refresh to try again.</p>';
        } finally { pending.delete('activity'); button.disabled = false; container.removeAttribute('aria-busy'); }
    }

    function updateCurrentTime() {
        byId('current-time').textContent = new Date().toLocaleTimeString('en-PH', { timeZone: 'Asia/Manila', hour: '2-digit', minute: '2-digit', hour12: false });
    }

    async function updateDashboardStats() {
        if (pending.has('stats')) return;
        pending.add('stats');
        try {
            const data = await request('quick-stats');
            const counters = { 'todays-orders': data.todays_orders, 'total-vehicle-passes': data.total_vehicle_passes, 'pending-vehicle-passes': data.pending_vehicle_passes, 'total-students': data.total_students, 'new-students': data.new_students_month };
            Object.entries(counters).forEach(([id, value]) => { byId(id).textContent = count.format(Number(value) || 0); });
            byId('total-revenue').textContent = money.format(Number(data.total_revenue) || 0);
            [['pending-orders-badge', data.pending_orders], ['pending-passes-badge', data.pending_vehicle_passes]].forEach(([id, value]) => {
                byId(id).textContent = count.format(Number(value) || 0);
                byId(id).hidden = !(Number(value) > 0);
            });
            byId('orders-growth').textContent = data.orders_growth == null ? 'No previous-day baseline' : (data.orders_growth >= 0 ? '+' : '') + data.orders_growth + '% vs yesterday';
            byId('revenue-growth').textContent = data.revenue_growth == null ? 'No prior 30-day baseline' : (data.revenue_growth >= 0 ? '+' : '') + data.revenue_growth + '% vs prior 30 days';
            feedback('dashboard-stats-feedback', '');
        } catch (error) {
            feedback('dashboard-stats-feedback', 'Statistics could not refresh. Showing the last loaded values.');
        } finally { pending.delete('stats'); }
    }

    Object.assign(window, { initializeSalesChart, initializeOrderStatusChart, loadRecentOrders, loadRecentActivity, updateDashboardStats, updateChart: initializeSalesChart, refreshOrders: loadRecentOrders, refreshActivity: loadRecentActivity, getStatusColor: statusColor });
    document.addEventListener('DOMContentLoaded', () => {
        initializeSalesChart();
        initializeOrderStatusChart();
        loadRecentOrders();
        loadRecentActivity();
        updateCurrentTime();
        root.addEventListener('click', (event) => {
            const button = event.target.closest('[data-order-id]');
            if (button) window.viewOrder(Number(button.dataset.orderId));
        });
        setInterval(updateCurrentTime, 60000);
        setInterval(() => {
            if (document.hidden) return;
            loadRecentOrders();
            loadRecentActivity();
            updateDashboardStats();
            initializeSalesChart();
            initializeOrderStatusChart();
        }, 300000);
    });
})();
