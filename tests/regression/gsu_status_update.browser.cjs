// NODE_PATH must include Playwright. Requests and application data are synthetic.
const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');
const { chromium } = require('playwright');
const root = resolve(__dirname, '../..');
const rendered = spawnSync('php', ['-r', [
    "define('STAFF_VIEW_REGRESSION', true);",
    "$_SERVER['REQUEST_URI'] = '/'; $_SERVER['REQUEST_METHOD'] = 'GET';",
    "$_GET = ['page' => 'details']; require 'tests/regression/staff_preview.php';",
].join(' ')], { cwd: root, encoding: 'utf8' });
assert.equal(rendered.status, 0, rendered.stderr || rendered.stdout);
const functions = ['updateStatus', 'toggleDocumentSelection', 'closeStatusModal'].map(name => {
    const match = rendered.stdout.match(new RegExp('function ' + name + '\\([^]*?^}', 'm'));
    assert.ok(match, name);
    return match[0];
}).join('\n');
const html = rendered.stdout.replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, '')
    .replace(/http:\/\/127\.0\.0\.1:8101/g, 'https://status.test');
(async () => {
    const browser = await chromium.launch({ channel: 'chrome', headless: true });
    try {
        const page = await browser.newPage();
        const errors = [], requests = [], consoleMessages = [];
        page.on('pageerror', error => errors.push(error.message));
        page.on('console', message => consoleMessages.push(message.text()));
        let mode = 'success', release;
        const gate = new Promise(resolve => { release = resolve; });
        await page.route('**/*', async route => {
            const url = new URL(route.request().url());
            if (url.hostname !== 'status.test') return route.abort();
            if (url.pathname === '/') return route.fulfill({ contentType: 'text/html', body: html });
            if (url.pathname.endsWith('/update-status')) {
                requests.push({ body: route.request().postDataJSON(), headers: route.request().headers() });
                if (mode === 'success') {
                    await gate;
                    return route.fulfill({ json: { success: true, message: 'Application status updated to Rejected successfully.' } });
                }
                if (mode === 'json_error') return route.fulfill({ status: 500, json: { success: false, message: 'The status could not be saved. Please try again.' } });
                if (mode === 'html_error') return route.fulfill({ status: 500, contentType: 'text/html', body: '<h1>Internal server error</h1>' });
                if (mode === 'expired') return route.fulfill({ status: 401, json: { message: 'Your session has expired. Please sign in again.' } });
                return route.abort();
            }
            return route.fulfill({ body: '' });
        });
        await page.goto('https://status.test/');
        await page.addStyleTag({ content: '.hidden { display: none !important; }' });
        await page.evaluate(() => {
            window.toasts = [];
            window.Utils = { showToast: (message, type) => window.toasts.push({ message, type }) };
            const original = window.setTimeout;
            window.setTimeout = (callback, delay, ...args) => delay === 1500 ? (window.reloadScheduled = true) : original(callback, delay, ...args);
        });
        await page.addScriptTag({ content: functions });
        await page.addScriptTag({ content: readFileSync(resolve(root, 'public/js/gsu-vehicle-pass-status.js'), 'utf8') });
        async function openReview() {
            await page.evaluate(() => updateStatus(1, 'rejected'));
            await page.locator('#requireResubmissionCheckbox').check();
            await page.locator('input[name="resubmit_documents[]"][value="student_id_scan"]').check();
        }
        const button = page.locator('#statusUpdateForm button[type="submit"]');
        await openReview();
        await page.locator('#statusUpdateForm').evaluate(form => {
            form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
            form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
        });
        await page.waitForFunction(() => document.querySelector('#statusUpdateForm button[type="submit"]').disabled);
        await page.waitForTimeout(50);
        assert.equal(requests.length, 1, 'Repeated submission must not duplicate the update');
        assert.equal(requests[0].body.status, 'rejected');
        assert.equal(requests[0].body.remarks, '');
        assert.deepEqual(requests[0].body.resubmit_documents, ['student_id_scan']);
        assert.equal(requests[0].headers['content-type'], 'application/json');
        release();
        await page.waitForFunction(() => window.toasts.length === 1);
        assert.equal(await page.locator('#statusUpdateModal').isVisible(), false);
        assert.equal(await page.evaluate(() => window.reloadScheduled), true);
        // Restore the button as a page reload would, then exercise recoverable failures.
        await button.evaluate(element => { element.disabled = false; element.innerHTML = 'Update Status'; });
        for (const [nextMode, message] of [['json_error', /status could not be saved/], ['html_error', /status could not be saved/], ['expired', /session has expired/], ['network', /Connection failed/]]) {
            mode = nextMode;
            const count = await page.evaluate(() => window.toasts.length);
            await openReview();
            await button.click();
            await page.waitForFunction(count => window.toasts.length > count, count);
            assert.match(await page.evaluate(() => window.toasts.at(-1).message), message);
            assert.equal(await page.locator('#statusUpdateModal').isVisible(), true);
            assert.equal(await button.isDisabled(), false);
        }
        assert.deepEqual(errors, []);
        assert.equal(consoleMessages.some(message => /GSU-DEBUG|CSRF Token Value|preview-only-token/.test(message)), false);
        console.log('PASS: Rejection/reupload payload, duplicate prevention, server errors, expired sessions, retry state, and no token logging');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
