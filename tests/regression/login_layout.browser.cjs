// Real rendered login, local assets, intercepted auth writes. No account changes.
// Run: node tests/regression/login_layout.browser.cjs (Playwright on NODE_PATH).
const assert = require('node:assert/strict');
const { mkdirSync } = require('node:fs');
const { resolve } = require('node:path');
const { chromium } = require('playwright');
const { rendered, firebaseAuth, serveAsset } = require('./login_fixture.cjs');
const artifacts = process.env.LOGIN_ARTIFACT_DIR;
if (artifacts) mkdirSync(artifacts, { recursive: true });

async function fixture(browser, options = {}) {
    const page = await browser.newPage({ viewport: options.viewport || { width: 1440, height: 900 }, reducedMotion: options.reducedMotion || 'no-preference' });
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.route('**/*', route => {
        const url = new URL(route.request().url());
        if (url.hostname === 'www.gstatic.com') {
            if (options.blockGoogle) return route.abort();
            return route.fulfill({ contentType: 'text/javascript', body: url.pathname.endsWith('/firebase-app.js') ? 'export const initializeApp = () => ({});' : firebaseAuth });
        }
        if (url.hostname !== 'login.test') return route.abort();
        if (url.pathname === '/login') return route.fulfill({ contentType: 'text/html', body: rendered.stdout });
        if (['/attempt-login', '/attempt-email-login', '/auth/firebaseAuth'].includes(url.pathname)) return options.auth(route);
        if (['/student/dashboard', '/verify-email-code'].includes(url.pathname)) return route.fulfill({ contentType: 'text/html', body: '<h1>Fixture destination</h1>' });
        return serveAsset(route);
    });
    await page.goto('http://login.test/login');
    await page.waitForFunction(() => window.firebaseReady || !document.getElementById('googleAvailability').hidden);
    await page.evaluate(() => document.fonts.ready);
    return { page, errors };
}

(async () => {
    const browser = await chromium.launch({ channel: 'chrome', headless: true });
    try {
        for (const width of [320, 390, 440, 768, 900, 1024, 1440, 1920]) {
            const { page, errors } = await fixture(browser, { viewport: { width, height: width < 500 ? 844 : 900 } });
            const metrics = await page.evaluate(() => ({
                overflow: document.documentElement.scrollWidth > innerWidth,
                logos: [...document.querySelectorAll('.site-header img')].map(img => img.complete && img.naturalWidth > 0),
                inputSize: getComputedStyle(document.getElementById('email')).fontSize,
                controls: [...document.querySelectorAll('button:not([hidden]), input:not([type=hidden])')].filter(el => el.getBoundingClientRect().height).map(el => el.getBoundingClientRect().height),
                welcomeVisible: getComputedStyle(document.querySelector('.welcome-panel')).display !== 'none',
            }));
            assert.equal(metrics.overflow, false, `Horizontal overflow at ${width}px`);
            assert.deepEqual(metrics.logos, [true, true]);
            assert.equal(metrics.inputSize, '16px');
            assert.ok(metrics.controls.every(height => height >= 44), `Touch target under 44px at ${width}px`);
            assert.equal(metrics.welcomeVisible, width > 850);
            assert.deepEqual(errors, []);
            if (artifacts && [390, 1440].includes(width)) await page.screenshot({ path: resolve(artifacts, `login-${width}.png`), fullPage: true, animations: 'disabled' });
            await page.locator('#emailCodeTab').click();
            assert.equal(await page.locator('#emailCodePanel').isVisible(), true);
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false);
            console.log(`PASS: ${width}px layout, both logos, readable inputs and touch targets`);
            await page.close();
        }

        const { page: tabs } = await fixture(browser, { reducedMotion: 'reduce' });
        await tabs.locator('#email').fill('fixture@my.cspc.edu.ph');
        await tabs.locator('#passwordTab').focus();
        await tabs.keyboard.press('ArrowRight');
        assert.equal(await tabs.locator('#emailCodeTab').getAttribute('aria-selected'), 'true');
        assert.equal(await tabs.locator('#emailCodeTab').evaluate(el => el === document.activeElement), true);
        assert.equal(await tabs.locator('#emailCode').inputValue(), 'fixture@my.cspc.edu.ph');
        await tabs.keyboard.press('Home');
        assert.equal(await tabs.locator('#passwordPanel').isVisible(), true);
        await tabs.locator('#togglePassword').click();
        assert.equal(await tabs.locator('#password').getAttribute('type'), 'text');
        assert.equal(await tabs.locator('#togglePassword').getAttribute('aria-label'), 'Hide password');
        await tabs.locator('#togglePassword').click();
        assert.equal(await tabs.locator('#password').getAttribute('type'), 'password');
        assert.equal(await tabs.locator('.form-content').evaluate(el => getComputedStyle(el).animationName), 'none');
        console.log('PASS: Keyboard tabs, carried email, password visibility and reduced motion');
        await tabs.close();

        for (const method of ['password', 'code', 'google']) {
            let requests = 0, release, payload, respondedAt;
            const held = new Promise(resolve => { release = resolve; });
            const { page, errors } = await fixture(browser, {
                auth: async route => {
                    requests++; payload = route.request().postData();
                    if (requests === 1) { await held; return route.fulfill({ status: 401, json: { success: false, message: '<img src=x onerror=alert(1)> Try again.' } }); }
                    respondedAt = Date.now();
                    return route.fulfill({ json: { success: true, redirect: method === 'code' ? '/verify-email-code' : '/student/dashboard', ...(method === 'code' ? {} : { welcome: { name: 'Fixture Student' } }) } });
                }
            });
            if (method === 'code') await page.locator('#emailCodeTab').click();
            if (method !== 'google') {
                await page.locator(method === 'code' ? '#emailCode' : '#email').fill('fixture@my.cspc.edu.ph');
                if (method === 'password') await page.locator('#password').fill('  exact password  ');
            }
            const selector = method === 'password' ? '#passwordSubmit' : method === 'code' ? '#sendCodeBtn' : '#googleSignInBtn';
            await page.locator(selector).click();
            await page.waitForFunction(selector => document.querySelector(selector).getAttribute('aria-busy') === 'true', selector);
            await page.waitForFunction(() => document.getElementById('sign-in').classList.contains('is-pending'));
            assert.equal(await page.locator(selector + ' .spinner').isVisible(), true);
            assert.equal(await page.locator('#passwordTab').isDisabled(), true);
            if (method === 'google') await page.evaluate(() => document.getElementById('googleSignInBtn').dispatchEvent(new MouseEvent('click')));
            else await page.evaluate(id => { for (let i = 0; i < 3; i++) document.getElementById(id).dispatchEvent(new Event('submit', { bubbles: true, cancelable: true })); }, method === 'password' ? 'passwordForm' : 'emailCodeForm');
            await page.waitForTimeout(80);
            assert.equal(requests, 1, 'Duplicate authentication request');
            if (method === 'password') assert.ok(payload.includes('  exact password  '), 'Password whitespace was changed');
            if (artifacts && method === 'password') await page.screenshot({ path: resolve(artifacts, 'login-pending.png'), fullPage: true, animations: 'disabled' });
            release();
            await page.waitForFunction(() => document.querySelector('#alertContainer p')?.textContent === '<img src=x onerror=alert(1)> Try again.');
            assert.equal(await page.locator('#alertContainer img').count(), 0);
            assert.equal(await page.locator(selector).isDisabled(), false);
            assert.equal(await page.locator(selector + ' .spinner').isVisible(), false);
            assert.equal(await page.locator('#passwordTab').isDisabled(), false);
            await page.locator(selector).click();
            if (method !== 'code') {
                await page.locator('#login-welcome').waitFor({ state: 'visible' });
                assert.equal(new URL(page.url()).pathname, '/login');
            }
            await page.waitForURL(`http://login.test/${method === 'code' ? 'verify-email-code' : 'student/dashboard'}`);
            assert.ok(method === 'code' ? Date.now() - respondedAt < 750 : Date.now() - respondedAt >= 3000, 'Incorrect welcome/verification timing');
            assert.equal(requests, 2);
            assert.deepEqual(errors, []);
            console.log(`PASS: ${method} loading, duplicate protection, safe error recovery, retry and ${method === 'code' ? 'immediate code verification' : 'three-second login welcome'}`);
            await page.close();
        }

        const { page: unavailable } = await fixture(browser, { blockGoogle: true, auth: route => route.fulfill({ json: { success: false, message: 'Password handler still works.' } }) });
        assert.equal(await unavailable.locator('#googleSignInBtn').isDisabled(), true);
        await unavailable.locator('#email').fill('fixture@my.cspc.edu.ph');
        await unavailable.locator('#password').fill('fixture-password');
        await unavailable.locator('#passwordSubmit').click();
        await unavailable.waitForFunction(() => document.querySelector('#alertContainer p')?.textContent === 'Password handler still works.');
        await unavailable.locator('#emailCodeTab').click();
        assert.equal(await unavailable.locator('#sendCodeBtn').isEnabled(), true);
        console.log('PASS: Google SDK failure leaves password and email-code sign-in usable');
        await unavailable.close();

        for (const failure of ['network', 'html', 'timeout']) {
            const { page } = await fixture(browser, { auth: route => failure === 'network' ? route.abort() : failure === 'html' ? route.fulfill({ status: 503, contentType: 'text/html', body: '<h1>Unavailable</h1>' }) : undefined });
            await page.locator('#email').fill('fixture@my.cspc.edu.ph');
            await page.locator('#password').fill('fixture-password');
            if (failure === 'timeout') await page.clock.install();
            await page.locator('#passwordSubmit').click();
            if (failure === 'timeout') await page.clock.fastForward(31000);
            await page.waitForFunction(() => document.querySelector('#alertContainer p')?.textContent.length > 0);
            const message = await page.locator('#alertContainer p').textContent();
            assert.ok(message.includes(failure === 'network' ? 'Unable to connect' : failure === 'timeout' ? 'longer than expected' : 'Unable to sign in'), message);
            assert.equal(await page.locator('#passwordSubmit').isEnabled(), true);
            console.log(`PASS: ${failure} response recovers with a useful error and enabled controls`);
            await page.close();
        }

        const { page: cancelled } = await fixture(browser);
        await cancelled.evaluate(() => { window.popupError = 'auth/popup-closed-by-user'; });
        await cancelled.locator('#googleSignInBtn').click();
        await cancelled.waitForFunction(() => document.querySelector('#alertContainer p')?.textContent.includes('cancelled'));
        assert.equal(await cancelled.locator('#googleSignInBtn').isEnabled(), true);
        assert.equal(await cancelled.locator('#passwordSubmit').isEnabled(), true);
        console.log('PASS: Cancelled Google popup restores sign-in controls');
        await cancelled.close();
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
