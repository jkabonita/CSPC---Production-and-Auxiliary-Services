/* One shared runtime for the student portal. Authentication comes from the server. */
(() => {
    'use strict';
    const config = window.APP_CONFIG;
    const url = path => config.baseUrl.replace(/\/$/, '') + '/' + path.replace(/^\//, '');
    const badge = (selector, count) => {
        count = Math.max(0, Number(count) || 0);
        document.querySelectorAll(selector).forEach(el => { el.textContent = count; el.classList.toggle('hidden', count === 0); });
    };
    function expireSession() {
        config.isStudent = config.isAuthenticated = false;
        config.studentId = config.userId = null;
        window.updateCartBadge(0);
        badge('[data-notification-count], [data-messages-count], .preorder-count-badge', 0);
        try { sessionStorage.removeItem('student_id'); sessionStorage.removeItem('cart_count'); } catch (_) {}
    }
    async function request(path, options = {}) {
        const response = await fetch(url(path), { credentials: 'same-origin', ...options, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...options.headers } });
        if (response.status === 401) expireSession();
        let data;
        try { data = await response.json(); } catch (_) { throw new Error('Unable to load this information. Please try again.'); }
        if (!response.ok || data.success === false) {
            const error = new Error(response.status === 401 ? 'Your session has ended. Please sign in again.' : data.message || 'Unable to complete the request. Please try again.');
            error.status = response.status;
            throw error;
        }
        return data;
    }
    const post = (path, body) => request(path, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrfToken }, body: JSON.stringify(body) });
    function showToast(message, type = 'info', duration = 6000) {
        const host = document.getElementById('toast-container');
        if (!host) return;
        const toast = document.createElement('div'); toast.className = 'student-toast'; toast.dataset.type = type;
        toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
        const text = document.createElement('p'); text.textContent = String(message);
        const close = document.createElement('button'); close.type = 'button'; close.textContent = '×'; close.setAttribute('aria-label', 'Dismiss notification');
        close.onclick = () => toast.remove(); toast.append(text, close); host.append(toast);
        while (host.children.length > 3) host.firstElementChild.remove();
        setTimeout(() => toast.remove(), duration);
    }
    window.Utils = { ...window.Utils, showToast, isCspcEmail: email => /@(?:my\.)?cspc\.edu\.ph$/i.test(String(email || '').trim()) };
    window.StudentShell = { request, post, url, badge, expireSession };
    window.showToast = showToast;
    window.updateCartBadge = function(count) {
        const value = config.isStudent ? Math.max(0, Number(count) || 0) : 0;
        config.cartCount = value;
        badge('#cart-badge, #mobile-cart-badge, [data-cart-count]', value);
        const stat = document.getElementById('cart-items'); if (stat) stat.textContent = value;
    };
    window.updateCartCount = async () => {
        if (!config.isStudent) return window.updateCartBadge(0);
        try { const result = await request('/api/cart'); window.updateCartBadge(result.data?.count ?? result.count ?? result.cart_count ?? 0); } catch (_) {}
    };
    if (!config.isStudent) expireSession();

    if (config.isStudent && config.syncGooglePhoto) {
        const syncPhoto = async () => {
            try {
                const result = await post('/api/profile/sync-google-photo', { background: true });
                if (result.photo_url) document.querySelectorAll('[data-student-photo]').forEach(img => { img.src = result.photo_url; });
            } catch (_) { /* Keep the current avatar; retry at the next sign-in. */ }
        };
        const schedulePhoto = () => {
            if ('requestIdleCallback' in window) window.requestIdleCallback(syncPhoto, { timeout: 2000 });
            else setTimeout(syncPhoto, 0);
        };
        if (document.readyState === 'complete') schedulePhoto();
        else window.addEventListener('load', schedulePhoto, { once: true });
    }

    let active = null;
    const focusables = root => [...root.querySelectorAll('button, a[href], input, textarea, select, [tabindex]')].filter(el => !el.disabled && el.tabIndex >= 0 && el.getClientRects().length);
    window.StudentDialogs = {
        open(root) {
            if (active?.root === root) return;
            if (active) this.close();
            const previous = document.activeElement;
            active = { root, previous, overflow: document.body.style.overflow };
            root.classList.remove('hidden'); document.body.style.overflow = 'hidden';
            const panel = root.querySelector('[role="dialog"]') || root;
            panel.tabIndex = -1;
            (focusables(root)[0] || panel).focus();
        },
        close(root) {
            if (!active || (root && active.root !== root)) return;
            const closed = active; active = null;
            closed.root.classList.add('hidden'); document.body.style.overflow = closed.overflow;
            closed.root.dispatchEvent(new Event('student-dialog-closed'));
            if (closed.previous?.isConnected) closed.previous.focus();
        },
        isOpen: root => active?.root === root
    };
    document.addEventListener('keydown', event => {
        if (!active || event.defaultPrevented || document.getElementById('remove-item-modal')?.classList.contains('hidden') === false) return;
        if (event.key === 'Escape' && document.getElementById('remove-item-modal')?.classList.contains('hidden') !== false) { event.preventDefault(); window.StudentDialogs.close(); }
        if (event.key === 'Tab') {
            const list = focusables(active.root);
            if (!list.length) { event.preventDefault(); return; }
            if (event.shiftKey && (document.activeElement === list[0] || !active.root.contains(document.activeElement))) { event.preventDefault(); list.at(-1).focus(); }
            else if (!event.shiftKey && (document.activeElement === list.at(-1) || !active.root.contains(document.activeElement))) { event.preventDefault(); list[0].focus(); }
        }
    });
    window.toggleCartModal = () => {
        const root = document.getElementById('cart-modal'); if (!root) return;
        if (window.StudentDialogs.isOpen(root)) return window.StudentDialogs.close(root);
        window.StudentDialogs.open(root);
        window.cartManager?.loadCartItems();
    };
    window.loadCartContents = () => window.cartManager?.loadCartItems();
    window.addToCart = id => config.isStudent ? window.openVariationModal(id, 'cart') : showToast('Please sign in to add items to your cart.', 'warning');
    window.closeAddToCartModal = () => window.StudentDialogs.close(document.getElementById('addToCartSuccessModal'));
    window.openAddToCartModal = (id, name) => {
        const root = document.getElementById('addToCartSuccessModal');
        document.getElementById('modalMessage').textContent = (name || 'This item') + ' was added to your cart. Remove it from your pre-orders?';
        document.getElementById('removeFromPreOrderBtn').onclick = async () => { await window.removeFromPreOrders(id); window.closeAddToCartModal(); };
        window.StudentDialogs.open(root);
    };
    function mobile(id, show) {
        const el = document.getElementById(id); if (!el) return;
        el.classList.toggle('show', show);
        document.querySelector('[aria-controls="' + id + '"]')?.setAttribute('aria-expanded', String(show));
        if (id === 'mobile-menu') {
            document.getElementById('menu-icon')?.classList.toggle('hidden', show);
            document.getElementById('close-icon')?.classList.toggle('hidden', !show);
        }
    }
    window.closeMobileMenu = () => mobile('mobile-menu', false);
    window.toggleMobileMenu = () => { mobile('mobile-search', false); mobile('mobile-menu', !document.getElementById('mobile-menu').classList.contains('show')); };
    window.toggleMobileSearch = () => { mobile('mobile-menu', false); const show = !document.getElementById('mobile-search').classList.contains('show'); mobile('mobile-search', show); if (show) document.getElementById('mobile-search-input').focus(); };
    document.addEventListener('click', e => { if (!e.target.closest('#main-navigation')) { mobile('mobile-menu', false); mobile('mobile-search', false); } });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') { mobile('mobile-menu', false); mobile('mobile-search', false); } });
    window.addEventListener('resize', () => { if (innerWidth >= 1200) { mobile('mobile-menu', false); mobile('mobile-search', false); } });
    document.querySelectorAll('#main-navigation a[href]').forEach(a => { if (new URL(a.href).pathname.replace(/\/$/, '') === location.pathname.replace(/\/$/, '')) a.setAttribute('aria-current', 'page'); });
    let welcomeComplete = Promise.resolve();
    const welcome = document.getElementById('login-welcome');
    if (config.isStudent && config.showLoginWelcome && welcome) {
        const photo = welcome.querySelector('img');
        photo?.addEventListener('error', () => { photo.style.visibility = 'hidden'; });
        photo?.addEventListener('load', () => { photo.style.visibility = ''; });
        if (photo?.complete && photo.naturalWidth === 0) photo.style.visibility = 'hidden';
        welcomeComplete = new Promise(resolve => {
            welcome.addEventListener('student-dialog-closed', () => { welcome.remove(); resolve(); }, { once: true });
        });
        welcome.querySelectorAll('[data-dismiss-welcome]').forEach(button => {
            button.addEventListener('click', () => window.StudentDialogs.close(welcome));
        });
        window.StudentDialogs.open(welcome);
    }
    document.addEventListener('DOMContentLoaded', async () => {
        window.updateCartBadge(config.cartCount);
        if (!config.isStudent || !config.studentId) return;
        try {
            const result = await request('/api/profile/check-setup-status');
            window.studentSetupRequired = result.setup_required || [];
            window.updateSchoolIdReminder?.(result.student_status?.student_id_office_pending === true);
            // Let the welcome finish before showing an account setup dialog.
            await welcomeComplete;
            if (window.studentSetupRequired.includes('password') && !window.isPasswordSetupDeferred()) window.showPasswordSetupModal();
            else if (window.studentSetupRequired.includes('student_id')) window.showStudentIdSetupModal();
        } catch (_) { /* Setup is retried on the next navigation. */ }
    });
})();
