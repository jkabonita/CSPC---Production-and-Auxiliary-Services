// Run on the isolated vehicle_pass_preview.php page with agent-browser eval --stdin.
// Uses fictional documents and intercepts submission; writes no application records.
window.vehiclePassOCRTest = { status: 'running', phase: 'Starting', checks: [] };
(async () => {
    const state = window.vehiclePassOCRTest;
    const check = (condition, label) => { if (!condition) throw new Error(label); state.checks.push(label); };
    const waitFor = async predicate => {
        const deadline = Date.now() + 90000;
        while (!predicate()) { if (Date.now() > deadline) throw new Error('Timed out: ' + state.phase); await new Promise(resolve => setTimeout(resolve, 50)); }
    };
    const choose = (id, file) => {
        const input = document.getElementById(id), transfer = new DataTransfer();
        transfer.items.add(file); input.files = transfer.files; input.dispatchEvent(new Event('change', { bubbles: true }));
    };
    const edit = (id, value) => {
        const field = document.getElementById(id); field.value = value;
        field.dispatchEvent(new Event('input', { bubbles: true }));
    };
    const image = async (lines, name) => {
        const canvas = document.createElement('canvas'); canvas.width = 1800; canvas.height = 1000;
        const ctx = canvas.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, 1800, 1000);
        ctx.fillStyle = '#111'; ctx.font = '32px Arial';
        lines.forEach((line, index) => {
            if (typeof line === 'string') ctx.fillText(line, 60, 80 + index * 74);
            else line.forEach(([x, text]) => ctx.fillText(text, x, 80 + index * 74));
        });
        return new File([await new Promise(resolve => canvas.toBlob(resolve, 'image/png'))], name, { type: 'image/png' });
    };
    const licenseLines = ["REPUBLIC OF THE PHILIPPINES - LAND TRANSPORTATION OFFICE", "DRIVER'S LICENSE",
        'Last Name, First Name, Middle Name', 'SANTOS, MARIA REYES', 'Date of Birth: 1996/12/23',
        'Address: 123 SAMPLE ROAD NABUA CAMARINES SUR', 'License No.: N01-23-456789', 'Expiration Date: 2031/12/23'];
    const crLines = ['LAND TRANSPORTATION OFFICE', 'CERTIFICATE OF REGISTRATION',
        'PLATE NO.: ABC 1234', 'MAKE: HONDA', 'SERIES: CIVIC', 'YEAR MODEL: 2023', 'COLOR: SILVER',
        'ENGINE NO.: ENG123456', 'CHASSIS NO.: CHS987654'];
    const licenseFile = await image(licenseLines, 'fictional-license.png');
    const crFile = await image(crLines, 'fictional-old-cr.png');
    const newCRFile = await image(['CERTIFICATE OF REGISTRATION',
        [[60, 'PLATE NO.'], [620, 'ENGINE NO.'], [1180, 'CHASSIS NO.']],
        [[60, 'NAB 1234'], [620, 'ENG123456'], [1180, 'CHS987654']],
        [[60, 'MAKE'], [620, 'SERIES'], [1180, 'YEAR MODEL']],
        [[60, 'TOYOTA'], [620, 'VIOS'], [1180, '2023']],
        [[60, 'BODY TYPE'], [620, 'COLOR']], [[60, 'SEDAN'], [620, 'WHITE']],
    ], 'fictional-new-cr.png');
    const receiptFile = await image(['LAND TRANSPORTATION OFFICE', 'OFFICIAL RECEIPT',
        'Plate No.: NAB 1234', 'Vehicle Type: SEDAN', 'Color: WHITE', 'Year Model: 2023',
        'File No.: 042023000167583', 'TOTAL AMOUNT PAID: PHP 940.50'], 'fictional-receipt.png');
    const editable = ['applicant_name', 'applicant_dob', 'id_expiry', 'license_number', 'address', 'plate_number'];
    check(editable.every(id => !document.getElementById(id).readOnly && !document.getElementById(id).disabled), 'All OCR fields are editable before any scan');
    state.phase = 'Actual local license OCR';
    const originalScan = LocalDocumentOCR.scan;
    const license = await originalScan(licenseFile, 'license', text => { state.phase = text; });
    state.license = license.fields;
    check(license.fields.name === 'MARIA REYES SANTOS' && license.fields.dob === '1996-12-23' && license.fields.expiry === '2031-12-23' && license.fields.license_number === 'N01-23-456789', 'Real local OCR extracts fictional driver license name, dates and number');
    state.phase = 'Actual local old CR OCR';
    const oldCR = await originalScan(crFile, 'cr', text => { state.phase = text; }); state.oldCR = oldCR.fields;
    check(oldCR.fields.plate_number === 'ABC1234' && oldCR.fields.make === 'HONDA' && oldCR.fields.series === 'CIVIC' && oldCR.fields.year_model === '2023', 'Real local OCR extracts fictional old CR');
    state.phase = 'Actual local new CR OCR';
    const newCR = await originalScan(newCRFile, 'cr', text => { state.phase = text; }); state.newCR = newCR.fields;
    check(newCR.fields.plate_number === 'NAB1234' && newCR.fields.make === 'TOYOTA' && newCR.fields.series === 'VIOS' && newCR.fields.year_model === '2023', 'Real local OCR follows fictional new CR table columns');
    state.phase = 'Actual local OR OCR';
    const receipt = await originalScan(receiptFile, 'or', text => { state.phase = text; }); state.receipt = receipt.fields;
    check(receipt.fields.plate_number === 'NAB1234' && receipt.fields.year_model === '2023' && receipt.fields.color === 'WHITE' && receipt.fields.body_type === 'SEDAN', 'Real local OCR extracts OR vehicle fields without treating payment amounts as vehicle data');

    // A text PDF exercises local PDF.js and positioned text without any API.
    function buildPDF(objects) {
        let pdf = '%PDF-1.4\n'; const offsets = [0];
        objects.forEach((object, index) => { offsets.push(pdf.length); pdf += (index + 1) + ' 0 obj\n' + object + '\nendobj\n'; });
        const xref = pdf.length;
        pdf += 'xref\n0 6\n0000000000 65535 f \n' + offsets.slice(1).map(offset => String(offset).padStart(10, '0') + ' 00000 n \n').join('');
        pdf += 'trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n' + xref + '\n%%EOF';
        return new File([Uint8Array.from(pdf, char => char.charCodeAt(0))], 'fictional-document.pdf', { type: 'application/pdf' });
    }
    function pdfFile(lines) {
        const escape = value => value.replace(/[()\\]/g, '\\$&');
        const content = 'BT /F1 15 Tf 40 780 Td ' + lines.map((line, i) => (i ? '0 -44 Td ' : '') + '(' + escape(line) + ') Tj').join('\n') + ' ET';
        return buildPDF(['<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 900 850] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>', '<< /Length ' + content.length + ' >>\nstream\n' + content + '\nendstream']);
    }
    state.phase = 'Actual local PDF text';
    const pdf = await originalScan(pdfFile(licenseLines), 'license', text => { state.phase = text; }); state.pdf = pdf.fields;
    check(pdf.fields.license_number === 'N01-23-456789' && pdf.fields.dob === '1996-12-23' && pdf.source === 'pdf-text', 'PDF text is read locally with positioned labels');
    state.phase = 'Actual local scanned PDF';
    const bitmap = await createImageBitmap(crFile), canvas = document.createElement('canvas');
    canvas.width = bitmap.width; canvas.height = bitmap.height; canvas.getContext('2d').drawImage(bitmap, 0, 0); bitmap.close();
    const jpeg = atob(canvas.toDataURL('image/jpeg', 0.95).split(',')[1]);
    const draw = 'q 900 0 0 500 0 0 cm /Im0 Do Q';
    const scanned = buildPDF(['<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 900 500] /Resources << /XObject << /Im0 4 0 R >> >> /Contents 5 0 R >>',
        '<< /Type /XObject /Subtype /Image /Width 1800 /Height 1000 /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' + jpeg.length + ' >>\nstream\n' + jpeg + '\nendstream',
        '<< /Length ' + draw.length + ' >>\nstream\n' + draw + '\nendstream']);
    const scannedPDF = await originalScan(scanned, 'cr', text => { state.phase = text; }); state.scannedPDF = scannedPDF.fields;
    check(scannedPDF.fields.plate_number === 'ABC1234' && scannedPDF.fields.make === 'HONDA', 'Image-only PDFs render and OCR locally');
    state.phase = 'Actual local sideways license';
    const licenseBitmap = await createImageBitmap(licenseFile), rotated = document.createElement('canvas');
    rotated.width = licenseBitmap.height; rotated.height = licenseBitmap.width;
    const context = rotated.getContext('2d'); context.translate(rotated.width, 0); context.rotate(Math.PI / 2); context.drawImage(licenseBitmap, 0, 0); licenseBitmap.close();
    const sideways = new File([await new Promise(resolve => rotated.toBlob(resolve, 'image/png'))], 'fictional-sideways-license.png', { type: 'image/png' });
    const rotatedResult = await originalScan(sideways, 'license', text => { state.phase = text; }); state.rotated = rotatedResult.fields; state.rotatedText = rotatedResult.text;
    check(rotatedResult.fields.license_number === 'N01-23-456789' && rotatedResult.fields.dob === '1996-12-23', 'Sideways photos recover without requiring a new upload');

    // Form behavior tests control completion order and failures without invoking a cloud service.
    state.phase = 'Autofill, manual edits and upload races';
    const pending = [];
    LocalDocumentOCR.scan = (...args) => new Promise((resolve, reject) => pending.push({ args, resolve, reject }));
    try {
        document.getElementById('applicant_name').value = 'ACCOUNT DISPLAY NAME';
        document.getElementById('applicant_name').dataset.profileDefault = 'ACCOUNT DISPLAY NAME';
        choose('id_document', licenseFile); pending.shift().resolve(license);
        await waitFor(() => document.getElementById('applicant_name').value === 'MARIA REYES SANTOS');
        check(true, 'An untouched account display name can be replaced by the scanned license name');
        check(document.getElementById('id_expiry').value === '2031-12-23', 'License expiration fills the required date input');
        choose('id_document', licenseFile);
        edit('applicant_name', 'MY CORRECTED NAME');
        pending.shift().resolve(license);
        await waitFor(() => document.getElementById('license_number').value === 'N01-23-456789');
        check(document.getElementById('applicant_name').value === 'MY CORRECTED NAME', 'A correction made while scanning is preserved');
        edit('license_number', 'N02-24-123456');
        await new Promise(resolve => setTimeout(resolve, 2100));
        check(document.getElementById('license_number').value === 'N02-24-123456', 'Autofilled values remain editable without observers reverting them');
        choose('cr_document', crFile); const first = pending.shift();
        choose('cr_document', newCRFile); const latest = pending.shift();
        latest.resolve(newCR); await waitFor(() => document.getElementById('plate_number').value === 'NAB1234');
        first.resolve(oldCR); await new Promise(resolve => setTimeout(resolve, 50));
        check(document.getElementById('plate_number').value === 'NAB1234', 'An old upload cannot overwrite results from its replacement');
        check(document.querySelector('[name="vehicle_type"]:checked').value === '4_wheel', 'CR body type fills the required vehicle type');
        choose('or_document', receiptFile); pending.shift().resolve(receipt);
        await waitFor(() => document.getElementById('vehicle-document-comparison').textContent.includes('agree'));
        check(document.getElementById('plate_number').dataset.ocrSource === 'cr', 'OR scans preserve CR suggestion ownership');
        const noColor = { ...newCR, fields: { ...newCR.fields } }; delete noColor.fields.color;
        choose('cr_document', newCRFile); pending.shift().resolve(noColor);
        await waitFor(() => document.getElementById('vehicle_color').value === 'WHITE');
        const differentReceipt = { ...receipt, fields: { ...receipt.fields, plate_number: 'ABC1234', color: 'RED' } };
        choose('or_document', receiptFile); pending.shift().resolve(differentReceipt);
        await waitFor(() => document.getElementById('vehicle-document-comparison').textContent.includes('differ'));
        check(document.getElementById('plate_number').value === 'NAB1234' && document.getElementById('vehicle_color').value === '', 'Mismatched documents show differences and do not combine another vehicle’s color');
        edit('vehicle_year', '2024');
        choose('or_document', receiptFile); pending.shift().resolve(receipt);
        await waitFor(() => document.getElementById('vehicle-document-comparison').textContent.includes('agree'));
        check(document.getElementById('vehicle_year').value === '2024', 'A manual correction survives OR and CR reconciliation');
        const receiptInput = document.getElementById('or_document'); receiptInput.value = ''; receiptInput.dispatchEvent(new Event('change', { bubbles: true }));
        check(document.getElementById('plate_number').dataset.ocrSource === 'cr' && document.getElementById('vehicle-document-comparison').hidden, 'Removing OR preserves CR suggestions and clears the comparison');
        choose('cr_document', crFile); const cancelled = pending.shift();
        document.querySelector('#cr_document_ocr_panel button:nth-child(2)').click();
        cancelled.resolve(oldCR); await new Promise(resolve => setTimeout(resolve, 50));
        check(!document.getElementById('plate_number').value, 'Cancelled scans do not autofill');
        choose('cr_document', crFile); pending.shift().reject(new Error('Fixture engine failure'));
        await waitFor(() => document.getElementById('cr_document_ocr_panel').textContent.includes('Scan unavailable'));
        check(!document.getElementById('plate_number').readOnly, 'Failed scans leave the form usable');

        // Submission sends the corrected values even after a failed scan.
        choose('or_document', crFile); choose('student_id_scan', licenseFile);
        edit('applicant_dob', '1996-12-23'); edit('id_expiry', '2031-12-23'); edit('address', '123 CORRECTED STREET NABUA');
        edit('vehicle_make', 'HONDA'); edit('vehicle_model', 'CIVIC'); edit('vehicle_year', '2023'); edit('vehicle_color', 'SILVER'); edit('plate_number', 'ABC1234');
        for (const id of ['terms_agreement', 'dpa_agreement']) { document.getElementById(id).checked = true; document.getElementById(id).dispatchEvent(new Event('change')); }
        check(!document.getElementById('submitBtn').disabled, 'A successful scan is not required to submit reviewed details');
        let submitted;
        const realFetch = window.fetch;
        window.fetch = async (url, options) => {
            submitted = options.body;
            return new Response(JSON.stringify({ success: false, message: 'Fixture submission intercepted.' }), { status: 422, headers: { 'Content-Type': 'application/json' } });
        };
        try {
            document.getElementById('vehicle-pass-form').requestSubmit();
            await waitFor(() => submitted);
            check(submitted.get('applicant_name') === 'MY CORRECTED NAME' && submitted.get('license_number') === 'N02-24-123456' && submitted.get('plate_number') === 'ABC1234', 'Submission uses the student’s corrections, not original OCR values');
            await waitFor(() => !document.getElementById('submitBtn').disabled);
        } finally { window.fetch = realFetch; }
        check(editable.every(id => !document.getElementById(id).readOnly), 'Fields remain editable after all scans and submission validation');
    } finally { LocalDocumentOCR.scan = originalScan; }
    state.status = 'passed'; state.phase = 'Complete';
})().catch(error => { window.vehiclePassOCRTest.status = 'failed'; window.vehiclePassOCRTest.error = error.message; });
'OCR tests started; inspect window.vehiclePassOCRTest for progress.';
