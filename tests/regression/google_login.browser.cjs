// Run with Playwright on NODE_PATH: node tests/regression/google_login.browser.cjs
// OAuth and HTTP responses are mocked. No application accounts or remote APIs are used.
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');
const { chromium } = require('playwright');
const { root, rendered, firebaseAuth, serveAsset } = require('./login_fixture.cjs');
(async () => {
    const browser = await chromium.launch({ channel: 'chrome', headless: true });
    try {
        for (const setup of [['password', 'student_id'], []]) {
            const page = await browser.newPage();
            let authRequests = 0;
            let respondedAt;
            await page.route('**/*', async route => {
                const request = route.request(), url = new URL(request.url());
                if (url.pathname.endsWith('/firebase-app.js')) return route.fulfill({ contentType: 'text/javascript', body: 'export const initializeApp = () => ({});' });
                if (url.pathname.endsWith('/firebase-auth.js')) return route.fulfill({ contentType: 'text/javascript', body: firebaseAuth });
                if (url.hostname !== 'login.test') return route.abort();
                if (url.pathname === '/login') return route.fulfill({ contentType: 'text/html', body: rendered.stdout });
                if (url.pathname === '/auth/firebaseAuth') {
                    authRequests++;
                    assert.equal(request.headers().authorization, 'Bearer fixture-token');
                    assert.deepEqual(await page.evaluate(() => window.tokenArguments), []);
                    respondedAt = Date.now();
                    return route.fulfill({ json: { success: true, redirect: 'http://login.test/student/dashboard', setup_required: setup, welcome: { name: 'Fixture Student', photo_url: 'https://lh3.googleusercontent.com/fixture' } } });
                }
                if (url.pathname === '/student/dashboard') return route.fulfill({ contentType: 'text/html', body: '<h1>Signed-in dashboard</h1>' });
                return serveAsset(route);
            });
            await page.goto('http://login.test/login');
            await page.waitForFunction(() => !document.getElementById('googleSignInBtn').disabled);
            await page.locator('#googleSignInBtn').click({ force: true });
            await page.locator('#login-welcome').waitFor({ state: 'visible' });
            assert.equal(new URL(page.url()).pathname, '/login');
            assert.equal(await page.locator('#welcome-title').textContent(), 'Welcome, Fixture Student!');
            await page.waitForURL('http://login.test/student/dashboard*');
            assert.equal(authRequests, 1);
            assert.equal(new URL(page.url()).searchParams.get('setup'), setup.length ? setup.join(',') : null);
            const elapsed = Date.now() - respondedAt;
            assert.ok(elapsed >= 3000 && elapsed < 4500, `Expected a three-second welcome, got ${elapsed}ms`);
            console.log('PASS: ' + (setup.length ? 'New' : 'Existing') + ' user sees the welcome on /login for three seconds, then opens the dashboard with one backend request');
            await page.close();
        }
        for (const failure of [
            { status: 401, json: { success: false, message: 'Google sign-in could not be verified. Please sign in again.' } },
            { status: 503, contentType: 'text/html', body: '<h1>Upstream unavailable</h1>' },
            { status: 401, json: { success: false, message: '<img src=x onerror=alert(1)> Please sign in again.' } },
        ]) {
            const failurePage = await browser.newPage();
            let attempts = 0;
            await failurePage.route('**/*', route => {
                const url = new URL(route.request().url());
                if (url.pathname.endsWith('/firebase-app.js')) return route.fulfill({ contentType: 'text/javascript', body: 'export const initializeApp = () => ({});' });
                if (url.pathname.endsWith('/firebase-auth.js')) return route.fulfill({ contentType: 'text/javascript', body: firebaseAuth });
                if (url.hostname !== 'login.test') return route.abort();
                if (url.pathname === '/login') return route.fulfill({ contentType: 'text/html', body: rendered.stdout });
                if (url.pathname === '/auth/firebaseAuth') { attempts++; return route.fulfill(failure); }
                return serveAsset(route);
            });
            await failurePage.goto('http://login.test/login');
            await failurePage.waitForFunction(() => !document.getElementById('googleSignInBtn').disabled);
            await failurePage.locator('#googleSignInBtn').click({ force: true });
            const message = failure.json?.message || 'Google sign-in is temporarily unavailable. Please try again shortly.';
            await failurePage.waitForFunction(expected => document.querySelector('#alertContainer p')?.textContent === expected, message);
            assert.equal(await failurePage.locator('#googleSignInBtn').isDisabled(), false);
            assert.equal(await failurePage.locator('#alertContainer img').count(), 0, 'Error messages must render as text');
            assert.equal(attempts, 1);
            assert.equal(new URL(failurePage.url()).pathname, '/login');
            console.log('PASS: HTTP ' + failure.status + ' shows an actionable text-safe error and permits retry');
            await failurePage.close();
        }
        const page = await browser.newPage();
        await page.route('**/*', async route => {
            const path = new URL(route.request().url()).pathname;
            if (path === '/shell.js') return route.fulfill({ contentType: 'text/javascript', body: readFileSync(resolve(root, 'public/js/student-shell.js'), 'utf8') });
            if (path === '/') return route.fulfill({ contentType: 'text/html', body: `<img data-student-photo src="data:,avatar"><script>
                window.APP_CONFIG = { baseUrl: location.origin, isStudent: true, studentId: 1, syncGooglePhoto: true, csrfToken: 'fixture' };
                window.fetch = async (url, options) => {
                    window.photoStartedAfterLoad = document.readyState === 'complete';
                    await new Promise(resolve => window.finishPhoto = resolve);
                    return new Response(JSON.stringify({ success: true, photo_url: '/photo.jpg' }));
                };
                </script><script src="/shell.js"></script>` });
            return route.fulfill({ body: '' });
        });
        await page.goto('http://login.test/');
        await page.waitForFunction(() => typeof window.finishPhoto === 'function');
        assert.equal(await page.evaluate(() => window.photoStartedAfterLoad), true);
        await page.evaluate(() => window.finishPhoto());
        await page.waitForFunction(() => document.querySelector('[data-student-photo]').getAttribute('src') === '/photo.jpg');
        console.log('PASS: Dashboard loads before deferred photo work and updates the avatar when it completes');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
