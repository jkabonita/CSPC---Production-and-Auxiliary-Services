(() => {
    'use strict';
    const form = document.getElementById('messageForm'); if (!form) return;
    const input = document.getElementById('messageInput'), button = form.querySelector('button[type="submit"]');
    const container = document.getElementById('messagesContainer'), typing = document.getElementById('typingIndicator');
    const feedback = document.getElementById('messageFeedback'), shell = window.StudentShell;
    const ids = new Set([...container.querySelectorAll('[data-message-id]')].map(el => String(el.dataset.messageId)));
    let lastId = Math.max(0, ...[...ids].map(Number)), sending = false, polling = false, timer, typingTimer, lastTyping = 0, nextStatusAt = 0, retryDelay = 10000, updatesPaused = false;
    const bottom = () => { container.scrollTop = container.scrollHeight; };
    const nearBottom = () => container.scrollHeight - container.scrollTop - container.clientHeight < 90;
    const note = (message = '', error = false) => { feedback.textContent = message; feedback.classList.toggle('is-error', error); };
    function append(message) {
        if (!message || !Number(message.id) || ids.has(String(message.id))) return;
        ids.add(String(message.id));
        document.getElementById('messagesEmpty')?.remove();
        const row = document.createElement('article'); row.className = 'message-item ' + (message.sender_type === 'student' ? 'student-message' : 'admin-message'); row.dataset.messageId = message.id;
        const bubble = document.createElement('div'); bubble.className = 'message-bubble';
        const author = document.createElement('p'); author.className = 'message-author'; author.textContent = message.sender_type === 'student' ? 'You' : 'PAXS Support';
        const text = document.createElement('p'); text.className = 'message-text'; text.textContent = message.message;
        const time = document.createElement('time'); time.className = 'message-time';
        const date = new Date(String(message.created_at).replace(' ', 'T'));
        if (!Number.isNaN(date.getTime())) { time.dateTime = date.toISOString(); time.textContent = date.toLocaleString('en-PH', { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' }); }
        bubble.append(author, text, time); row.append(bubble);
        const following = [...container.querySelectorAll('[data-message-id]')].find(el => Number(el.dataset.messageId) > Number(message.id));
        container.insertBefore(row, following || typing);
    }
    const post = (path, values) => {
        const body = new URLSearchParams(new FormData(form)); body.delete('message');
        Object.entries(values).forEach(([key, value]) => body.set(key, value));
        return shell.request(path, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body });
    };
    form.addEventListener('submit', async event => {
        event.preventDefault(); const message = input.value.trim();
        if (sending || !message) return;
        if (!window.APP_CONFIG.isStudent) { note('Your session has ended. Please sign in again to send your message.', true); return; }
        sending = true; button.disabled = true; input.readOnly = true; note('Sending…');
        try {
            const data = await post('/student/messages/send', { message });
            if (!data.data?.id) throw new Error('The message could not be confirmed.');
            append({ ...data.data, sender_type: 'student' }); input.value = ''; bottom(); note('Message sent.');
            // Polling cursor advances only after a complete poll, so earlier admin replies are never skipped by a send.
            clearTimeout(typingTimer); post('/student/messages/typing', { typing: 0 }).catch(() => {});
        } catch (error) { note(error.status === 401 ? error.message : 'Message not sent. Your draft is saved here; please try again.', true); }
        finally { sending = false; button.disabled = false; input.readOnly = false; input.focus(); }
    });
    input.addEventListener('keydown', event => { if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) { event.preventDefault(); if (!sending) form.requestSubmit(); } });
    input.addEventListener('input', () => {
        if (!window.APP_CONFIG.isStudent) return;
        if (Date.now() - lastTyping > 4000) { lastTyping = Date.now(); post('/student/messages/typing', { typing: 1 }).catch(() => {}); }
        clearTimeout(typingTimer); typingTimer = setTimeout(() => post('/student/messages/typing', { typing: 0 }).catch(() => {}), 2500);
    });
    async function poll() {
        clearTimeout(timer); if (polling || document.hidden || !window.APP_CONFIG.isStudent) return;
        polling = true;
        const stick = nearBottom();
        try {
            const data = await shell.request('/student/messages/new/' + lastId);
            if (document.hidden) { polling = false; return; }
            for (const message of data.messages || []) { append(message); lastId = Math.max(lastId, Number(message.id) || 0); }
            typing.hidden = !data.is_typing;
            if (stick) bottom();
            if (updatesPaused && !sending) note();
            updatesPaused = false; retryDelay = 10000;
        } catch (error) {
            updatesPaused = true; retryDelay = Math.min(retryDelay * 2, 60000);
            note(error.status === 401 ? error.message : 'Updates paused. We’ll retry automatically.', true);
        }
        try {
            if (window.APP_CONFIG.isStudent && !document.hidden && Date.now() >= nextStatusAt) {
                nextStatusAt = Date.now() + 30000;
                const data = await shell.request('/student/messages/admin-status');
                document.getElementById('adminStatusBadge').classList.toggle('is-online', !!data.online);
                document.getElementById('statusText').textContent = data.online ? 'Online' : 'Offline';
            }
        } catch (_) {
            document.getElementById('adminStatusBadge').classList.remove('is-online');
            document.getElementById('statusText').textContent = 'Status unavailable';
        } finally {
            polling = false;
            if (!document.hidden && window.APP_CONFIG.isStudent) timer = setTimeout(poll, retryDelay);
        }
    }
    document.addEventListener('visibilitychange', () => { clearTimeout(timer); if (!document.hidden) poll(); });
    bottom(); poll();
})();
