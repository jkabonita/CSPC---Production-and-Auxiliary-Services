// Run on /?mock=1&setup=office and /?mock=1&setup=missing.
(() => {
    const state = new URLSearchParams(location.search).get('setup');
    if (!window.__fixtureRequests || !['office', 'missing'].includes(state)) throw new Error('Use the isolated setup fixture.');
    const visible = id => !document.getElementById(id).classList.contains('hidden');
    const pending = state === 'office';
    if (visible('student-id-setup-modal') === pending) throw new Error('Unexpected school ID prompt after startup');
    if (visible('school-id-office-reminder') !== pending) throw new Error('Pending office choice must remain visible as a reminder');
    if (window.__fixtureRequests.filter(r => r.path === '/api/profile/check-setup-status').length !== 1) throw new Error('Setup status should be requested once');
    if (window.LocalDocumentOCR) throw new Error('Setup status must not download the OCR engine');
    return { state, passed: 4, modalShown: !pending, officeReminderShown: pending };
})();
