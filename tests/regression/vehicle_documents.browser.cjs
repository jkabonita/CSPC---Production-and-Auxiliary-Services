// NODE_PATH must include Playwright. All requests and document data stay in this fixture.
const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');
const { chromium } = require('playwright');
const root = resolve(__dirname, '../..');
const rendered = spawnSync('php', ['-r', [
    "define('STAFF_VIEW_REGRESSION', true);",
    "$_SERVER['REQUEST_URI'] = '/'; $_SERVER['REQUEST_METHOD'] = 'GET';",
    "$_GET = ['page' => 'details', 'state' => 'documents'];",
    "require 'tests/regression/staff_preview.php';",
].join(' ')], { cwd: root, encoding: 'utf8' });
assert.equal(rendered.status, 0, rendered.stderr || rendered.stdout);
assert.match(rendered.stdout, /id="documentViewModal"/);
// Keep the real view markup; isolate document behavior from unrelated dashboard scripts.
const html = rendered.stdout.replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, '')
    .replace(/http:\/\/127\.0\.0\.1:8101/g, 'https://documents.test');
const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aZxkAAAAASUVORK5CYII=', 'base64');
(async () => {
    const browser = await chromium.launch({ channel: 'chrome', headless: true });
    try {
        const page = await browser.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.route('**/*', async route => {
            const url = new URL(route.request().url());
            if (url.hostname !== 'documents.test') return route.abort();
            if (url.pathname === '/') return route.fulfill({ contentType: 'text/html', body: html });
            if (url.pathname.endsWith('/or_document')) return route.fulfill({ contentType: 'application/pdf', body: '%PDF-1.4 fixture' });
            if (url.pathname.endsWith('/cr_document')) return route.fulfill({ contentType: 'image/png', body: png });
            if (url.pathname === '/missing') return route.fulfill({ status: 404, json: { message: 'Document unavailable' } });
            if (url.pathname === '/expired') return route.fulfill({ contentType: 'text/html', body: '<h1>Login</h1>' });
            if (url.pathname === '/failure') return route.fulfill({ status: 503, json: { message: 'Service unavailable' } });
            if (url.pathname === '/network') return route.abort();
            if (url.pathname === '/slow') {
                await new Promise(resolve => setTimeout(resolve, 150));
                return route.fulfill({ contentType: 'image/png', body: png }).catch(() => {});
            }
            return route.fulfill({ body: '' });
        });
        await page.goto('https://documents.test/');
        await page.addStyleTag({ content: '.hidden { display: none !important; }' });
        await page.addScriptTag({ content: readFileSync(resolve(root, 'public/js/vehicle-document-preview.js'), 'utf8') });
        assert.equal(await page.getByRole('button', { name: 'View', exact: true }).count(), 2);
        assert.equal(await page.locator('img[src$="/or_document"]').count(), 0, 'PDF cards must not use image elements');
        assert.equal(await page.locator('a[href$="/id_document"]').count(), 0, 'Missing documents must not offer broken downloads');
        assert.match(await page.locator('body').innerText(), /Document unavailable. Request a reupload/);
        await page.getByRole('button', { name: 'View', exact: true }).first().click();
        await page.waitForFunction(() => document.getElementById('documentPdf').src.startsWith('blob:'));
        assert.equal(await page.locator('#documentImage').isVisible(), false);
        assert.equal(await page.locator('#documentPdf').isVisible(), true);
        assert.equal(await page.locator('#documentPreviewDownload').isVisible(), true);
        await page.evaluate(() => closeDocumentModal());
        assert.equal(await page.locator('#documentPdf').getAttribute('src'), null);
        await page.getByRole('button', { name: 'View', exact: true }).nth(1).click();
        await page.waitForFunction(() => document.getElementById('documentImage').complete && document.getElementById('documentImage').naturalWidth > 0);
        assert.equal(await page.locator('#documentPdf').isVisible(), false);
        for (const [path, message] of [['/missing', /reupload/], ['/expired', /session has expired/], ['/failure', /try again/], ['/network', /Connection failed/]]) {
            await page.evaluate(path => viewDocument(path), path);
            assert.match(await page.locator('#documentPreviewStatus').innerText(), message);
            assert.equal(await page.locator('#documentImage').isVisible(), false);
            assert.equal(await page.locator('#documentPdf').isVisible(), false);
            assert.equal(await page.locator('#documentPreviewDownload').isVisible(), false);
        }
        await page.evaluate(() => { viewDocument('/slow'); closeDocumentModal(); });
        await page.waitForTimeout(200);
        assert.equal(await page.locator('#documentViewModal').isVisible(), false);
        assert.equal(await page.locator('#documentImage').getAttribute('src'), null);
        assert.deepEqual(errors, []);
        console.log('PASS: GSU cards, PDF/image previews, missing files, expired sessions, network errors, and cancelled requests');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
