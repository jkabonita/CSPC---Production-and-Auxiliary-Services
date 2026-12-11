// Real login views with mocked authentication. No accounts or application data are changed.
const assert = require('node:assert/strict');
const { mkdirSync } = require('node:fs');
const { resolve } = require('node:path');
const { chromium } = require('playwright');
const { rendered, renderLogin, serveAsset } = require('./login_fixture.cjs');
const artifacts = process.env.LOGIN_ARTIFACT_DIR;
if (artifacts) mkdirSync(artifacts, { recursive: true });
const profile = { name: '<Fixture> Student', photo_url: '/images/branding/cspc-seal-160.png' };
const staged = renderLogin(profile).stdout;

async function fixture(browser, { width = 390, stagedWelcome = false, brokenPhoto = false, javaScriptEnabled = true } = {}) {
    const page = await browser.newPage({ viewport: { width, height: 844 }, javaScriptEnabled, reducedMotion: 'reduce' });
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    let loginVisits = 0;
    await page.route('**/*', route => {
        const url = new URL(route.request().url());
        if (url.hostname !== 'login.test') return route.abort();
        if (url.pathname === '/login') return route.fulfill({ contentType: 'text/html', body: stagedWelcome && loginVisits++ === 0 ? staged : rendered.stdout });
        if (url.pathname === '/attempt-login') return route.fulfill({ json: { success: true, redirect: '/student/dashboard', welcome: { ...profile, photo_url: brokenPhoto ? '/missing-photo.jpg' : profile.photo_url } } });
        if (url.pathname === '/student/dashboard') return route.fulfill({ contentType: 'text/html', body: '<h1>Student dashboard</h1>' });
        return serveAsset(route);
    });
    await page.goto('http://login.test/login');
    return { page, errors };
}

(async () => {
    const browser = await chromium.launch({ channel: 'chrome', headless: true });
    try {
        for (const width of [320, 390, 1440]) {
            const { page, errors } = await fixture(browser, { width });
            assert.equal(await page.locator('#login-welcome').isVisible(), false, 'A guest must not see a welcome');
            await page.clock.install({ time: new Date('2026-12-12T00:00:00Z') });
            await page.clock.pauseAt(new Date('2026-12-12T00:00:01Z'));
            await page.locator('#email').fill('fixture@my.cspc.edu.ph');
            await page.locator('#password').fill('fixture-password');
            await page.locator('#passwordSubmit').click();
            await page.locator('#login-welcome').waitFor({ state: 'visible' });
            assert.equal(new URL(page.url()).pathname, '/login');
            assert.equal(await page.locator('#welcome-title').textContent(), 'Welcome, <Fixture> Student!');
            assert.equal(await page.locator('#welcome-title img').count(), 0, 'Name must render as text');
            await page.waitForFunction(() => document.getElementById('welcome-photo').naturalWidth > 0);
            const metrics = await page.evaluate(() => {
                const card = document.querySelector('.login-welcome-card').getBoundingClientRect();
                return { withinViewport: card.left >= 0 && card.right <= innerWidth && card.top >= 0 && card.bottom <= innerHeight,
                    focused: document.querySelector('[role=dialog]') === document.activeElement,
                    inert: document.querySelector('.login-shell').inert,
                    seconds: document.getElementById('welcome-seconds').textContent };
            });
            assert.deepEqual(metrics, { withinViewport: true, focused: true, inert: true, seconds: '3' });
            await page.keyboard.press('Escape');
            await page.keyboard.press('Tab');
            assert.equal(await page.locator('.login-welcome-card').evaluate(el => el === document.activeElement), true);
            await page.clock.runFor(2000);
            assert.equal(await page.locator('#welcome-seconds').textContent(), '1');
            await page.clock.runFor(999);
            assert.equal(new URL(page.url()).pathname, '/login', 'Must stay on /login through 2,999ms');
            if (artifacts) await page.screenshot({ path: resolve(artifacts, `login-welcome-${width}.png`), fullPage: true });
            await page.clock.runFor(1);
            await page.waitForURL('http://login.test/student/dashboard');
            assert.equal(await page.locator('#login-welcome').count(), 0);
            assert.deepEqual(errors, []);
            console.log(`PASS: ${width}px welcome stays on /login for 3,000ms with photo, safe name, countdown and contained focus`);
            await page.close();
        }

        const { page: broken } = await fixture(browser, { brokenPhoto: true });
        await broken.locator('#email').fill('fixture@my.cspc.edu.ph');
        await broken.locator('#password').fill('fixture-password');
        await broken.locator('#passwordSubmit').click();
        await broken.locator('#login-welcome').waitFor({ state: 'visible' });
        await broken.waitForFunction(() => document.getElementById('welcome-photo').complete && document.getElementById('welcome-photo').naturalWidth === 0);
        assert.equal(await broken.locator('#welcome-photo').isVisible(), false);
        assert.equal(await broken.locator('#welcome-initial').textContent(), '<');
        await broken.waitForURL('http://login.test/student/dashboard');
        console.log('PASS: Missing photo falls back to the student initial without delaying navigation');
        await broken.close();

        for (const javaScriptEnabled of [true, false]) {
            const { page, errors } = await fixture(browser, { stagedWelcome: true, javaScriptEnabled });
            await page.locator('#login-welcome').waitFor({ state: 'visible' });
            assert.equal(new URL(page.url()).pathname, '/login');
            await page.waitForURL('http://login.test/student/dashboard');
            await page.goto('http://login.test/login');
            assert.equal(await page.locator('#login-welcome').isVisible(), false);
            assert.deepEqual(errors, []);
            console.log(`PASS: Email-code/non-AJAX sign-in shows the welcome once and redirects with JavaScript ${javaScriptEnabled ? 'enabled' : 'disabled'}`);
            await page.close();
        }
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
