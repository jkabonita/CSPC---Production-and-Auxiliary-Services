// Run with NODE_PATH pointing to Playwright; the isolated preview server uses port 8099.
const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const { resolve } = require('node:path');
const { tmpdir } = require('node:os');
const root = resolve(__dirname, '../..');
(async () => {
    const browser = await chromium.launch({ channel: 'chrome', headless: true });
    try {
        const page = await browser.newPage({ viewport: { width: 1440, height: 1100 } });
        const errors = [], cloudOCR = [];
        page.on('pageerror', error => errors.push(error.message));
        page.on('request', request => { if (/process-(?:id|cr|or)-ocr/.test(request.url())) cloudOCR.push(request.url()); });
        await page.route('**/*', route => new URL(route.request().url()).hostname === '127.0.0.1' ? route.continue() : route.abort());
        await page.goto('http://127.0.0.1:8099/?page=reupload&mock=1', { waitUntil: 'domcontentloaded' });
        await page.waitForFunction(() => window.LocalDocumentOCR && document.getElementById('id_document_ocr_panel'));
        assert.equal(await page.locator('button:has-text("Scan with Camera")').count(), 1);
        assert.equal(await page.locator('.cr-camera-btn').count(), 1);
        assert.equal(await page.locator('.resubmit-file-actions button').count(), 2, 'Missing originals must not offer broken preview actions');
        const result = await page.evaluate(async () => {
            const checks = [];
            const check = (value, label) => { if (!value) throw new Error(label); checks.push(label); };
            const wait = async fn => { const start = Date.now(); while (!fn()) { if (Date.now() - start > 30000) throw new Error('Timed out waiting for scan'); await new Promise(r => setTimeout(r, 25)); } };
            const choose = (id, file) => { const data = new DataTransfer(); data.items.add(file); const input = document.getElementById(id); input.files = data.files; input.dispatchEvent(new Event('change', { bubbles: true })); };
            const edit = (id, value) => { const input = document.getElementById(id); input.value = value; input.dispatchEvent(new Event('input', { bubbles: true })); };
            const image = async (lines, name) => {
                const canvas = document.createElement('canvas'); canvas.width = 1800; canvas.height = 1000;
                const ctx = canvas.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, 1800, 1000); ctx.fillStyle = '#111'; ctx.font = '32px Arial';
                lines.forEach((line, i) => ctx.fillText(line, 60, 80 + i * 74));
                return new File([await new Promise(resolve => canvas.toBlob(resolve, 'image/png'))], name, { type: 'image/png' });
            };
            const licenseFile = await image(["REPUBLIC OF THE PHILIPPINES - LAND TRANSPORTATION OFFICE", "DRIVER'S LICENSE", 'Last Name, First Name, Middle Name', 'SANTOS, MARIA REYES', 'Date of Birth: 1996/12/23', 'Address: 123 SAMPLE ROAD NABUA CAMARINES SUR', 'License No.: N01-23-456789', 'Expiration Date: 2031/12/23'], 'fictional-license.png');
            const crFile = await image(['LAND TRANSPORTATION OFFICE', 'CERTIFICATE OF REGISTRATION', 'PLATE NO.: ABC 1234', 'MAKE: HONDA', 'SERIES: CIVIC', 'YEAR MODEL: 2023', 'COLOR: SILVER', 'BODY TYPE: SEDAN'], 'fictional-cr.png');
            const originalScan = LocalDocumentOCR.scan;
            const license = await originalScan(licenseFile, 'license');
            const cr = await originalScan(crFile, 'cr');
            check(license.fields.name === 'MARIA REYES SANTOS' && cr.fields.plate_number === 'ABC1234', 'Real local OCR reads replacement license and CR images');
            const stream = 'BT /F1 15 Tf 40 780 Td (CERTIFICATE OF REGISTRATION) Tj 0 -44 Td (PLATE NO.: PDF1234) Tj 0 -44 Td (MAKE: TOYOTA) Tj 0 -44 Td (YEAR MODEL: 2024) Tj 0 -44 Td (SERIES: VIOS) Tj 0 -44 Td (COLOR: WHITE) Tj 0 -44 Td (BODY TYPE: SEDAN) Tj ET';
            const objects = ['<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>', '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 900 850] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>', '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>', '<< /Length ' + stream.length + ' >>\nstream\n' + stream + '\nendstream'];
            let pdf = '%PDF-1.4\n'; const offsets = [0];
            objects.forEach((object, i) => { offsets.push(pdf.length); pdf += (i + 1) + ' 0 obj\n' + object + '\nendobj\n'; });
            const xref = pdf.length;
            pdf += 'xref\n0 6\n0000000000 65535 f \n' + offsets.slice(1).map(offset => String(offset).padStart(10, '0') + ' 00000 n \n').join('') + 'trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n' + xref + '\n%%EOF';
            const pdfResult = await originalScan(new File([pdf], 'replacement.pdf', { type: 'application/pdf' }), 'cr');
            check(pdfResult.source === 'pdf-text' && pdfResult.fields.plate_number === 'PDF1234', 'PDF replacements use the same local text extraction');
            const pending = [];
            LocalDocumentOCR.scan = (...args) => new Promise((resolve, reject) => pending.push({ args, resolve, reject }));
            try {
                choose('id_document', licenseFile); pending.shift().resolve(license);
                await wait(() => document.getElementById('applicant_name').value === 'MARIA REYES SANTOS');
                check(document.getElementById('id_expiry').value === '2031-12-23', 'New scans replace untouched saved personal details');
                choose('cr_document', crFile); pending.shift().resolve(cr);
                await wait(() => document.getElementById('plate_number').value === 'ABC1234');
                check(document.getElementById('vehicle_color').value === 'SILVER' && document.querySelector('[name=vehicle_type]:checked').value === '4_wheel', 'New CR updates saved vehicle details and type');
                choose('id_document', licenseFile); edit('applicant_name', 'MY REVIEWED NAME'); pending.shift().resolve(license);
                await wait(() => document.querySelector('#id_document_ocr_panel details').hidden === false);
                check(document.getElementById('applicant_name').value === 'MY REVIEWED NAME', 'Manual corrections made during a replacement scan are preserved');
                choose('cr_document', crFile); pending.shift().reject(new Error('Fixture OCR failure'));
                await wait(() => document.getElementById('cr_document_ocr_panel').textContent.includes('Scan unavailable'));
                check(!document.getElementById('plate_number').readOnly && !document.querySelector('#ocrResultModal'), 'Scan failure stays inline and leaves details editable');
                choose('or_document', crFile); pending.shift().resolve({ ...cr, fields: { ...cr.fields, plate_number: 'XYZ5678' } });
                await wait(() => document.getElementById('or_document_ocr_panel').textContent.includes('field(s)'));
                edit('plate_number', 'ABC1234'); edit('vehicle_year', '2023'); edit('vehicle_color', 'SILVER');
                choose('student_id_scan', licenseFile);
                check(document.getElementById('submitBtn').disabled, 'A complete file selection still requires review confirmation');
                document.getElementById('review_agreement').checked = true;
                document.getElementById('review_agreement').dispatchEvent(new Event('change'));
                check(!document.getElementById('submitBtn').disabled && document.getElementById('progressText').textContent === '4 of 4 documents selected', 'Only the requested replacement count controls completion');
                const realFetch = window.fetch; let submitted, calls = 0, release;
                window.fetch = async (_, options) => { calls++; submitted = options.body; await new Promise(resolve => { release = resolve; }); return new Response(JSON.stringify({ success: false, errors: { plate_number: 'Please review the plate number.' } }), { status: 422 }); };
                try {
                    const form = document.getElementById('vehicle-pass-form'); form.requestSubmit(); form.dispatchEvent(new Event('submit', { cancelable: true }));
                    await wait(() => submitted);
                    check(calls === 1 && submitted.get('applicant_name') === 'MY REVIEWED NAME' && submitted.get('plate_number') === 'ABC1234', 'Resubmission sends corrected details and prevents duplicate requests');
                    release(); await wait(() => !document.getElementById('submitBtn').disabled);
                    check(document.getElementById('vehicle-pass-feedback').textContent.includes('review the plate'), 'Server validation errors preserve selected files and allow retry');
                } finally { window.fetch = realFetch; }
                check(document.querySelectorAll('input[readonly]').length === 0, 'All scanned fields remain editable');
            } finally { LocalDocumentOCR.scan = originalScan; }
            return checks;
        });
        console.log(JSON.stringify({ passed: result.length, checks: result }));
        await page.screenshot({ path: resolve(tmpdir(), 'resubmit-desktop.png'), fullPage: true });
        await page.setViewportSize({ width: 440, height: 956 });
        assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true, 'Mobile form must not overflow');
        await page.screenshot({ path: resolve(tmpdir(), 'resubmit-mobile.png'), fullPage: true });
        for (const documents of ['id', 'license', 'cr', 'or']) {
            await page.goto('http://127.0.0.1:8099/?page=reupload&mock=1&documents=' + documents, { waitUntil: 'domcontentloaded' });
            await page.waitForFunction(() => document.getElementById('progressText')?.textContent === '0 of 1 documents selected');
            assert.equal(await page.locator('#vehicle-pass-form input[type=file]').count(), 1);
            assert.equal(await page.locator('#plate_number').count(), ['cr', 'or'].includes(documents) ? 1 : 0);
            assert.equal(await page.locator('#applicant_name').count(), documents === 'license' ? 1 : 0);
            await page.evaluate(() => {
                LocalDocumentOCR.scan = async () => ({ fields: {}, recognized: false, confidence: 0 });
                const input = document.querySelector('#vehicle-pass-form input[type=file]'); const data = new DataTransfer(); data.items.add(new File(['fixture'], 'replacement.png', { type: 'image/png' })); input.files = data.files; input.dispatchEvent(new Event('change'));
                document.getElementById('review_agreement').checked = true; document.getElementById('review_agreement').dispatchEvent(new Event('change'));
            });
            assert.equal(await page.locator('#submitBtn').isDisabled(), false, 'A single requested replacement must not require all four uploads');
        }
        assert.deepEqual(errors, []); assert.deepEqual(cloudOCR, []);
        console.log('PASS: Requested subsets, mobile layout, camera controls, and no server OCR calls');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
