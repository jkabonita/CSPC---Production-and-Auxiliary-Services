(function () {
    'use strict';
    const form = document.getElementById('vehicle-pass-form');
    if (!form) return;
    const fileIds = ['or_document', 'cr_document', 'id_document', 'student_id_scan'];
    const fieldMaps = {
        license: { name: 'applicant_name', dob: 'applicant_dob', expiry: 'id_expiry', license_number: 'license_number', address: 'address' },
        cr: { plate_number: 'plate_number', year_model: 'vehicle_year', make: 'vehicle_make', series: 'vehicle_model', color: 'vehicle_color' },
    };
    const jobs = { license: 0, cr: 0 }, revisions = new Map(), previewUrls = new Map(), scanPanels = {};
    let submitting = false;
    const byId = id => document.getElementById(id);
    const el = (tag, className, text) => {
        const node = document.createElement(tag);
        node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    };

    function message(text, error = false) {
        let node = byId('vehicle-pass-feedback');
        if (!node) {
            node = el('div', 'mb-4 p-4 border rounded-lg');
            node.id = 'vehicle-pass-feedback'; node.setAttribute('role', 'alert');
            form.prepend(node);
        }
        node.hidden = !text;
        node.textContent = text;
        node.style.color = error ? '#991b1b' : '#1e40af';
        if (error) node.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function updateSubmitButtonState() {
        const count = fileIds.filter(id => byId(id).files.length).length;
        byId('progressBar').style.width = count * 25 + '%';
        byId('progressText').textContent = count + ' of 4 documents uploaded';
        const statuses = ['or_status', 'cr_status', 'id_status', 'student_id_status'];
        fileIds.forEach((id, index) => {
            const icon = byId(statuses[index])?.querySelector('i');
            if (icon) icon.className = byId(id).files.length ? 'fas fa-check-circle text-green-500 mr-2' : 'fas fa-circle text-gray-300 mr-2';
        });
        const consent = byId('terms_agreement').checked && byId('dpa_agreement').checked;
        const button = byId('submitBtn');
        button.disabled = submitting || count !== 4 || !consent;
        button.classList.toggle('opacity-50', button.disabled);
        button.classList.toggle('cursor-not-allowed', button.disabled);
        button.textContent = submitting ? 'Submitting…' : count < 4 ? 'Upload ' + (4 - count) + ' More Document(s)' : !consent ? 'Accept Terms and Data Privacy Consent' : 'Submit Application';
    }

    function clearSuggestions(type) {
        for (const id of Object.values(fieldMaps[type])) {
            const field = byId(id);
            if (field.dataset.ocrSource === type && field.value === field.dataset.ocrValue) field.value = '';
            delete field.dataset.ocrValue; delete field.dataset.ocrSource;
        }
    }

    function preview(input) {
        const area = byId(input.id + '_preview'), display = input.closest('.file-upload-wrapper').querySelector('.file-upload-display');
        const oldUrl = previewUrls.get(input.id);
        if (oldUrl) { URL.revokeObjectURL(oldUrl); previewUrls.delete(input.id); }
        area.replaceChildren();
        const file = input.files[0];
        area.classList.toggle('show', Boolean(file)); display.classList.toggle('has-file', Boolean(file));
        if (!file) return;
        const row = el('div', 'flex items-center space-x-3');
        if (file.type.startsWith('image/')) {
            const image = el('img', 'w-16 h-16 object-cover rounded border');
            const url = URL.createObjectURL(file); previewUrls.set(input.id, url);
            image.src = url; image.alt = 'Selected document preview'; row.append(image);
        }
        const info = el('div', 'file-details');
        info.append(el('div', 'file-name', file.name), el('div', 'file-size', (file.size / 1048576).toFixed(2) + ' MB'));
        const remove = el('button', 'remove-file', 'Remove');
        remove.type = 'button'; remove.addEventListener('click', () => { input.value = ''; input.dispatchEvent(new Event('change', { bubbles: true })); });
        row.append(info, remove); area.append(row);
    }

    function panel(input, type) {
        const area = el('div', 'mt-3 p-3 bg-blue-50 border border-blue-200 rounded-lg');
        area.id = input.id + '_ocr_panel';
        const status = el('p', 'text-sm text-blue-900', 'Optional local scan. You can enter or edit every field yourself.');
        status.setAttribute('role', 'status'); status.setAttribute('aria-live', 'polite');
        const controls = el('div', 'flex gap-3 mt-2');
        const retry = el('button', 'text-sm font-medium text-primary underline', 'Scan again');
        retry.type = 'button'; retry.hidden = true;
        retry.addEventListener('click', () => { if (input.files[0]) scanFile(input.files[0], type); });
        const cancel = el('button', 'text-sm text-gray-700 underline', 'Stop scan');
        cancel.type = 'button'; cancel.hidden = true;
        cancel.addEventListener('click', () => { jobs[type]++; status.textContent = 'Scan stopped. Enter the details manually or scan again.'; cancel.hidden = true; retry.hidden = false; });
        const details = el('details', 'mt-2 text-xs text-gray-700'); details.hidden = true;
        details.append(el('summary', 'cursor-pointer', 'Review scan suggestions'));
        const output = el('pre', 'mt-2 whitespace-pre-wrap'); details.append(output);
        controls.append(retry, cancel); area.append(status, controls, details);
        input.closest('.file-upload-wrapper').after(area);
        scanPanels[type] = { status, cancel, retry, details, output };
    }

    async function scanFile(file, type) {
        const job = ++jobs[type], ui = scanPanels[type];
        const baseline = Object.fromEntries(Object.values(fieldMaps[type]).map(id => [id, { revision: revisions.get(id) || 0, value: byId(id).value }]));
        const current = () => jobs[type] === job;
        ui.cancel.hidden = false; ui.retry.hidden = true; ui.details.hidden = true;
        ui.status.textContent = 'Queued for local scan. You can keep filling in the form.';
        try {
            const result = await LocalDocumentOCR.scan(file, type, text => { if (current()) ui.status.textContent = text; }, () => !current());
            if (!current()) return;
            let count = 0;
            for (const [key, id] of Object.entries(fieldMaps[type])) {
                const field = byId(id), value = result.fields[key];
                if (!value || (revisions.get(id) || 0) !== baseline[id].revision || field.value !== baseline[id].value) continue;
                // Preserve a user's existing entry. Only replace blank or previous OCR values.
                const profileDefault = field.dataset.profileDefault && field.value === field.dataset.profileDefault && !revisions.get(id);
                if (field.value.trim() && field.value !== field.dataset.ocrValue && !profileDefault) continue;
                field.value = value;
                field.dataset.ocrValue = value; field.dataset.ocrSource = type;
                field.dispatchEvent(new Event('change', { bubbles: true }));
                count++;
            }
            const fields = Object.entries(result.fields);
            ui.output.textContent = fields.length ? fields.map(([key, value]) => key.replace(/_/g, ' ') + ': ' + value).join('\n') : 'No reliable fields detected.';
            ui.details.hidden = false;
            ui.status.textContent = !result.recognized
                ? 'No readable ' + (type === 'cr' ? 'LTO registration' : 'driver’s license') + ' detected. Try a clearer photo or enter the details manually.'
                : count + ' field(s) filled. Review and correct the suggestions; fill any missing details manually.';
            if (result.confidence !== null && result.confidence < 65) ui.status.textContent += ' The photo has low text clarity.';
        } catch (error) {
            if (current()) ui.status.textContent = 'Scan unavailable. Enter the details manually or try a clearer JPG, PNG or PDF.';
        } finally {
            if (current()) { ui.cancel.hidden = true; ui.retry.hidden = false; }
        }
    }

    for (const id of fileIds) {
        const input = byId(id);
        const type = id === 'id_document' ? 'license' : id === 'cr_document' ? 'cr' : null;
        if (type) panel(input, type);
        input.addEventListener('change', () => {
            if (type) { jobs[type]++; clearSuggestions(type); }
            const file = input.files[0];
            if (file) {
                const max = id === 'student_id_scan' ? 3 : 5;
                const extension = '.' + file.name.split('.').pop().toLowerCase();
                if (file.size > max * 1048576 || !input.accept.split(',').includes(extension)) {
                    input.value = ''; message('Choose an accepted document type smaller than ' + max + ' MB.', true);
                }
            }
            preview(input); updateSubmitButtonState();
            if (type) {
                if (input.files[0]) scanFile(input.files[0], type);
                else {
                    const ui = scanPanels[type]; ui.status.textContent = 'Upload a document to scan, or enter the details manually.';
                    ui.cancel.hidden = ui.retry.hidden = ui.details.hidden = true;
                }
            }
        });
    }

    for (const id of [...Object.values(fieldMaps.license), ...Object.values(fieldMaps.cr)]) {
        const field = byId(id);
        field.addEventListener('input', () => { revisions.set(id, (revisions.get(id) || 0) + 1); field.setCustomValidity(''); });
    }
    byId('plate_number').addEventListener('input', event => { event.target.value = event.target.value.toUpperCase().replace(/[^A-Z0-9 ]/g, ''); });
    for (const id of ['terms_agreement', 'dpa_agreement']) byId(id).addEventListener('change', updateSubmitButtonState);
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (submitting || !form.reportValidity()) return;
        const today = new Date(); today.setHours(0, 0, 0, 0);
        if (new Date(byId('id_expiry').value + 'T00:00:00') < today) { message('Your driver’s license has expired. Enter a valid expiration date.', true); byId('id_expiry').focus(); return; }
        if (fileIds.some(id => !byId(id).files.length) || !byId('terms_agreement').checked || !byId('dpa_agreement').checked) return;
        // OCR is optional: submit the student's reviewed entries, even if scanning failed or is running.
        jobs.license++; jobs.cr++;
        submitting = true; updateSubmitButtonState(); message('');
        try {
            const response = await fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' } });
            if (response.redirected) { window.location.assign(response.url); return; }
            const data = await response.json();
            if (response.ok && data.success) { window.location.assign(data.redirect_url || form.dataset.returnUrl); return; }
            const errors = Object.values(data.errors || {});
            message(errors.length ? errors.join(' ') : data.message || 'Could not submit the application. Please review the form and try again.', true);
        } catch (_) { message('Could not submit the application. Check your connection and try again.', true); }
        finally { submitting = false; updateSubmitButtonState(); }
    });
    updateSubmitButtonState();
})();
