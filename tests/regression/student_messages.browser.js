// Run only on the isolated fixture /?page=messages&mock=1. Every send is mocked.
(async () => {
    if (!window.__fixtureRequests || !document.getElementById('messageForm')) throw new Error('Use the isolated messages fixture.');
    const checks = [], check = (ok, label) => { if (!ok) throw new Error(label); checks.push(label); };
    const original = window.fetch, config = { ...window.APP_CONFIG };
    const json = (body, status = 200) => new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });
    const tick = () => new Promise(resolve => setTimeout(resolve, 20));
    const form = document.getElementById('messageForm'), input = document.getElementById('messageInput'), container = document.getElementById('messagesContainer');
    try {
        check(container.querySelectorAll('[data-message-id]').length === 2, 'Existing messages carry IDs for deduplication');
        check(document.querySelector('.messages-composer').getBoundingClientRect().bottom <= innerHeight, 'Message composer remains in the visible viewport');
        let sends = 0, complete;
        window.fetch = async (url, options) => {
            if (String(url).endsWith('/send')) { sends++; return new Promise(resolve => { complete = resolve; }); }
            return original(url, options);
        };
        input.value = '<img src=x onerror=alert(1)> Hello support';
        form.requestSubmit(); form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
        input.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true }));
        check(sends === 1 && form.querySelector('button').disabled, 'Double submit and repeated Enter produce one send');
        complete(json({ success: true, data: { id: 4, message: input.value, sender_type: 'student', created_at: '2026-12-07 10:00:00' } })); await tick();
        check(!input.value && !form.querySelector('button').disabled && container.querySelectorAll('[data-message-id="4"]').length === 1, 'Confirmed sends append once and restore the composer');
        check(!container.querySelector('[data-message-id="4"] img') && container.querySelector('[data-message-id="4"]').textContent.includes('<img'), 'Message text is rendered safely');
        let cursor;
        window.fetch = async (url, options) => {
            if (String(url).includes('/messages/new/')) {
                cursor = String(url);
                return json({ success: true, messages: [
                    { id: 3, message: 'An earlier support reply', sender_type: 'admin', created_at: '2026-12-07 09:59:00' },
                    { id: 4, message: 'Echo of the sent message', sender_type: 'student', created_at: '2026-12-07 10:00:00' }
                ], is_typing: true });
            }
            return original(url, options);
        };
        document.dispatchEvent(new Event('visibilitychange')); await tick();
        check(cursor.endsWith('/2') && container.querySelector('[data-message-id="3"]'), 'Sending does not skip earlier incoming support replies');
        check(container.querySelectorAll('[data-message-id="4"]').length === 1, 'Polling echoes do not duplicate sent messages');
        check([...container.querySelectorAll('[data-message-id]')].map(el => el.dataset.messageId).join(',') === '1,2,3,4', 'Replies received during a send keep chronological order');
        check(!document.getElementById('typingIndicator').hidden, 'Support typing state appears');
        window.fetch = async (url, options) => String(url).endsWith('/send') ? json({ success: false }, 503) : original(url, options);
        input.value = 'Keep this draft'; form.requestSubmit(); await tick();
        check(input.value === 'Keep this draft' && !input.readOnly && document.getElementById('messageFeedback').textContent.includes('not sent'), 'Failed sends preserve the draft and show inline retry guidance');
        sends = 0; window.fetch = async (url, options) => { if (String(url).endsWith('/send')) sends++; return original(url, options); };
        input.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', isComposing: true, bubbles: true, cancelable: true }));
        check(sends === 0, 'IME composition Enter does not send a message');
        Object.defineProperty(document, 'hidden', { configurable: true, value: true });
        let requests = 0; window.fetch = async (...args) => { requests++; return original(...args); };
        document.dispatchEvent(new Event('visibilitychange')); await tick();
        check(requests === 0, 'Polling pauses when the page is hidden');
        delete document.hidden;
        window.APP_CONFIG.isStudent = false; form.requestSubmit(); await tick();
        check(sends === 0 && document.getElementById('messageFeedback').textContent.includes('sign in'), 'Expired sessions prevent further message sends');
        check(document.documentElement.scrollWidth <= innerWidth, 'Messages layout has no horizontal overflow');
        return JSON.stringify({ passed: checks.length, checks });
    } finally { delete document.hidden; window.fetch = original; Object.assign(window.APP_CONFIG, config); }
})();
