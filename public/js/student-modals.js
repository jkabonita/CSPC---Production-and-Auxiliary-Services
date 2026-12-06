/* Accessible student dialogs with one polling loop and server-provided authentication. */
(() => {
    'use strict';
    const shell = window.StudentShell, dialogs = window.StudentDialogs;
    const el = (tag, className, text) => {
        const node = document.createElement(tag); if (className) node.className = className;
        if (text !== undefined) node.textContent = String(text); return node;
    };
    const action = (text, handler, secondary = false) => {
        const button = el('button', 'student-action' + (secondary ? ' student-action-secondary' : ''), text);
        button.type = 'button'; button.onclick = handler; return button;
    };
    function createDialog(id, title, subtitle, icon) {
        const root = el('div', 'student-dialog-backdrop hidden'); root.id = id;
        const panel = el('section', 'student-dialog'); panel.setAttribute('role', 'dialog'); panel.setAttribute('aria-modal', 'true'); panel.setAttribute('aria-labelledby', id + '-title');
        const header = el('header', 'student-dialog-header');
        const symbol = el('span', 'student-dialog-icon'); symbol.setAttribute('aria-hidden', 'true'); symbol.append(el('i', icon));
        const heading = el('div'); const h2 = el('h2', '', title); h2.id = id + '-title'; heading.append(h2, el('p', '', subtitle));
        const close = el('button', 'student-dialog-close', '×'); close.type = 'button'; close.setAttribute('aria-label', 'Close ' + title.toLowerCase()); close.onclick = () => dialogs.close(root);
        header.append(symbol, heading, close);
        const body = el('div', 'student-dialog-body'); const footer = el('footer', 'student-dialog-footer');
        panel.append(header, body, footer); root.append(panel); document.body.append(root);
        root.addEventListener('click', e => { if (e.target === root) dialogs.close(root); });
        const view = { root, body, footer, generation: 0 };
        root.addEventListener('student-dialog-closed', () => { view.generation++; body.removeAttribute('aria-busy'); });
        return view;
    }
    const notifications = createDialog('student-notifications', 'Notifications', 'Updates on orders, requests, and campus services', 'fa-regular fa-bell');
    const preorders = createDialog('student-preorders', 'Pre-orders', 'Keep track of products you are waiting for', 'fa-regular fa-bookmark');
    function state(view, title, message, button) {
        const card = el('div', 'student-dialog-state'); card.setAttribute('role', 'status');
        card.append(el('h3', '', title), el('p', '', message)); if (button) card.append(button);
        view.body.replaceChildren(card);
    }
    function signIn(view) {
        const link = el('a', 'student-action', 'Sign in'); link.href = shell.url('/login');
        state(view, 'Sign in to continue', 'Sign in to access your account.', link);
    }
    async function load(view, path, render) {
        dialogs.open(view.root); const generation = ++view.generation;
        view.footer.replaceChildren();
        if (!window.APP_CONFIG.isStudent) { signIn(view); return; }
        state(view, 'Loading…', 'Getting the latest information.');
        view.body.setAttribute('aria-busy', 'true');
        try {
            const data = await shell.request(path);
            if (generation !== view.generation || !dialogs.isOpen(view.root)) return;
            render(data);
        } catch (_) {
            if (generation !== view.generation || !dialogs.isOpen(view.root)) return;
            if (!window.APP_CONFIG.isStudent) signIn(view);
            else state(view, 'Unable to load', 'Please check your connection and try again.', action('Try again', () => load(view, path, render)));
        } finally { if (generation === view.generation) view.body.removeAttribute('aria-busy'); }
    }
    const date = value => {
        const parsed = new Date(String(value || '').replace(' ', 'T'));
        return Number.isNaN(parsed.getTime()) ? '' : parsed.toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric' });
    };
    const safeLink = path => {
        try { const url = new URL(path, shell.url('/')); return url.origin === location.origin && /^https?:$/.test(url.protocol) ? url.href : null; } catch (_) { return null; }
    };
    function renderNotifications(data) {
        const items = data.notifications || data.data?.notifications || [];
        shell.badge('[data-notification-count]', data.total_unread ?? data.unread_count ?? 0);
        notifications.footer.replaceChildren(el('span', '', 'Latest ' + items.length + ' updates'));
        if (!items.length) { state(notifications, 'You’re all caught up', 'New updates will appear here.'); return; }
        notifications.body.replaceChildren();
        for (const item of items) {
            const card = el('article', 'student-notification' + (!Number(item.is_read) ? ' is-unread' : ''));
            card.append(el('h3', '', item.title || 'Update'), el('p', '', item.message || ''));
            const href = item.action_url && safeLink(item.action_url);
            if (href) { const link = el('a', '', item.action_text || 'View details'); link.href = href; card.append(link); }
            const meta = el('div', 'student-notification-meta'); meta.append(el('time', '', date(item.created_at)));
            if (!Number(item.is_read)) meta.append(action('Mark as read', async event => {
                const button = event.currentTarget; button.disabled = true;
                try {
                    const result = await shell.post('/api/universal-notifications/mark-read/' + Number(item.id), {});
                    card.classList.remove('is-unread'); button.remove(); shell.badge('[data-notification-count]', result.unread_count ?? 0);
                } catch (_) { button.disabled = false; window.Utils.showToast('Unable to mark this notification as read. Please try again.', 'error'); }
            }, true));
            card.append(meta); notifications.body.append(card);
        }
        notifications.footer.append(action('Mark all as read', async event => {
            const button = event.currentTarget; button.disabled = true;
            try { await shell.post('/api/universal-notifications/mark-all-read', {}); window.openNotificationModal(); } catch (_) { button.disabled = false; window.Utils.showToast('Unable to update notifications.', 'error'); }
        }, true));
    }
    let preorderLimit = 20;
    function renderPreorders(data) {
        const items = data.pre_order_items || [];
        const available = new Set((data.available_items || []).map(item => String(item.product_id)));
        shell.badge('.preorder-count-badge', data.pre_orders_count ?? items.length);
        const total = data.pre_orders_count ?? items.length;
        preorders.footer.replaceChildren(el('span', '', items.length + ' of ' + total + ' pre-orders'));
        if (items.length < total) preorders.footer.append(action('Load more', () => {
            preorderLimit += 20;
            load(preorders, '/student/pre-orders/items?limit=' + preorderLimit, renderPreorders);
        }, true));
        if (!items.length) {
            const browse = el('a', 'student-action', 'Browse products'); browse.href = shell.url('/student/products');
            state(preorders, 'No pre-orders yet', 'Save out-of-stock products and get notified when they become available.', browse); return;
        }
        preorders.body.replaceChildren();
        if (available.size) preorders.body.append(el('p', 'student-preorder-note', available.size + ' of your saved products are available. Choose your options to add them to your cart.'));
        for (const item of items) {
            const row = el('article', 'student-preorder-item'); const image = el('img'); image.alt = ''; image.loading = 'lazy';
            image.src = item.image ? shell.url('/product-image/' + encodeURIComponent(item.image)) : window.APP_CONFIG.brandLogo;
            image.onerror = () => { image.onerror = null; image.src = window.APP_CONFIG.brandLogo; };
            const content = el('div'); content.append(el('h3', '', item.product_name || 'Product'), el('p', '', new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(Number(item.price) || 0)));
            content.append(el('p', '', available.has(String(item.product_id)) ? 'Available now' : 'Waiting for stock'));
            const buttons = el('div', 'student-preorder-actions');
            if (available.has(String(item.product_id))) buttons.append(action('Choose options', () => window.addToCartFromPreOrder(item.product_id)));
            buttons.append(action('Remove', async event => {
                const button = event.currentTarget; button.disabled = true;
                try { await window.removeFromPreOrders(item.product_id); } finally { if (button.isConnected) button.disabled = false; }
            }, true));
            content.append(buttons); row.append(image, content); preorders.body.append(row);
        }
    }
    window.openNotificationModal = () => load(notifications, '/api/universal-notifications/?limit=20', renderNotifications);
    window.closeNotificationModal = () => dialogs.close(notifications.root);
    window.openPreOrdersModal = () => { preorderLimit = 20; return load(preorders, '/student/pre-orders/items?limit=20', renderPreorders); };
    window.loadPreOrdersModal = window.openPreOrdersModal;
    window.closePreOrdersModal = () => dialogs.close(preorders.root);
    window.removeFromPreOrders = async id => {
        if (!window.APP_CONFIG.isStudent) return;
        try {
            const result = await shell.post('/student/pre-orders/remove', { product_id: Number(id) });
            shell.badge('.preorder-count-badge', result.pre_orders_count ?? 0);
            document.dispatchEvent(new CustomEvent('preOrdersUpdated', { detail: result }));
            if (dialogs.isOpen(preorders.root)) await window.openPreOrdersModal();
            window.Utils.showToast('Removed from pre-orders.', 'success');
        } catch (_) { window.Utils.showToast('Unable to remove this pre-order. Please try again.', 'error'); }
    };
    window.addToCartFromPreOrder = id => { dialogs.close(preorders.root); window.openVariationModal(Number(id), 'cart'); };
    let refreshing = false, timer, delay = 60000;
    async function counts() {
        clearTimeout(timer);
        if (document.hidden || !window.APP_CONFIG.isStudent || refreshing) return;
        refreshing = true;
        const results = await Promise.allSettled([
            shell.request('/api/universal-notifications/unread-count').then(data => { if (window.APP_CONFIG.isStudent) shell.badge('[data-notification-count]', data.count ?? data.unread_count); }),
            shell.request('/api/messages/unread-count').then(data => { if (window.APP_CONFIG.isStudent) shell.badge('[data-messages-count]', data.count); }),
            shell.request('/api/pre-orders/count').then(data => { if (window.APP_CONFIG.isStudent) shell.badge('.preorder-count-badge', data.count ?? data.pre_orders_count); })
        ]);
        delay = results.some(result => result.status === 'rejected') ? Math.min(delay * 2, 300000) : 60000;
        refreshing = false;
        if (window.APP_CONFIG.isStudent && !document.hidden) timer = setTimeout(counts, delay);
    }
    window.updateMessagesCount = counts;
    window.updatePreOrdersCount = counts;
    document.addEventListener('visibilitychange', () => { clearTimeout(timer); if (!document.hidden) counts(); });
    document.addEventListener('DOMContentLoaded', counts);
})();
