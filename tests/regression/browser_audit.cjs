// Start the isolated preview servers documented in the selected fixture files.
const { chromium } = require('playwright');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');

(async () => {
    const browser = await chromium.launch({ channel: 'chrome', headless: true });
    try {
        const suites = process.argv.includes('--ocr')
            ? [['vehicle_pass_ocr.browser.js', 'http://127.0.0.1:8098/']]
            : [
                ['student_portal.browser.js', 'http://127.0.0.1:8099/?mock=1'],
                ['student_dashboard.browser.js', 'http://127.0.0.1:8099/?mock=1'],
                ['student_pages.browser.js', 'http://127.0.0.1:8099/?mock=1'],
                ['staff_gsu.browser.js', 'http://127.0.0.1:8101/?page=gsu&mock=1'],
                ['staff_cashier.browser.js', 'http://127.0.0.1:8101/?mock=1'],
            ];
        for (const [name, url] of suites) {
            console.log('Running ' + name);
            const page = await browser.newPage({ viewport: { width: 1440, height: 1100 } });
            try {
                await page.route('**/*', route => new URL(route.request().url()).hostname === '127.0.0.1' ? route.continue() : route.abort());
                await page.goto(url, { waitUntil: 'domcontentloaded' });
                await page.waitForFunction(() => window.StudentShell || window.StaffShell || window.LocalDocumentOCR);
                let result = await Promise.race([page.evaluate(readFileSync(join(__dirname, name), 'utf8')), new Promise((_, reject) => { const timer = setTimeout(() => reject(new Error(name + ' timed out')), 180000); timer.unref(); })]);
                if (name === 'vehicle_pass_ocr.browser.js') {
                    await page.waitForFunction(() => window.vehiclePassOCRTest.status !== 'running', null, { timeout: 180000 });
                    result = await page.evaluate(() => window.vehiclePassOCRTest);
                    if (result.status !== 'passed') throw new Error(JSON.stringify(result));
                }
                if (typeof result === 'string') result = JSON.parse(result);
                console.log(name + ': ' + (result.passed ?? result.checks.length) + ' checks passed');
            } finally { await page.close(); }
        }
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
