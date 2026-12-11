(function () {
    'use strict';
    const form = document.getElementById('vehicle-pass-form');
    if (!form) return;
    const resubmission = form.dataset.mode === 'reupload';
    const fileIds = ['or_document', 'cr_document', 'id_document', 'student_id_scan'].filter(id => document.getElementById(id));
    const consentIds = resubmission ? ['review_agreement'] : ['terms_agreement', 'dpa_agreement'];
    const hasConsent = () => consentIds.every(id => document.getElementById(id)?.checked);
    const fieldMaps = {
        license: { name: 'applicant_name', dob: 'applicant_dob', expiry: 'id_expiry', license_number: 'license_number', address: 'address' },
        cr: { plate_number: 'plate_number', year_model: 'vehicle_year', make: 'vehicle_make', series: 'vehicle_model', color: 'vehicle_color' },
        or: { plate_number: 'plate_number', year_model: 'vehicle_year', make: 'vehicle_make', series: 'vehicle_model', color: 'vehicle_color' },
    };
    const jobs = { license: 0, cr: 0, or: 0 }, revisions = new Map(), previewUrls = new Map(), scanPanels = {}, scans = {};
    const vehicleRadios = [...form.querySelectorAll('[name="vehicle_type"]')];
    const initialVehicleType = vehicleRadios.find(radio => radio.checked)?.value;
    let suggestedType = null;
    let submitting = false;
    const byId = id => document.getElementById(id);
    if (resubmission) {
        for (const id of [...Object.values(fieldMaps.license), ...Object.values(fieldMaps.cr)]) {
            const field = byId(id);
            if (field) field.dataset.initialValue = field.value;
        }
    }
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
        byId('progressBar').style.width = count / fileIds.length * 100 + '%';
        byId('progressText').textContent = count + ' of ' + fileIds.length + ' documents selected';
        const statuses = { or_document: 'or_status', cr_document: 'cr_status', id_document: 'id_status', student_id_scan: 'student_id_status' };
        fileIds.forEach(id => {
            const icon = byId(statuses[id])?.querySelector('i');
            if (icon) icon.className = byId(id).files.length ? 'fas fa-check-circle text-green-500 mr-2' : 'fas fa-circle text-gray-300 mr-2';
            const state = document.querySelector('[data-upload-state="' + id + '"]');
            if (state) { state.textContent = byId(id).files.length ? 'Replacement selected' : 'Upload required'; state.dataset.ready = String(Boolean(byId(id).files.length)); }
        });
        const consent = hasConsent();
        const button = byId('submitBtn');
        button.disabled = submitting || count !== fileIds.length || !consent;
        button.classList.toggle('opacity-50', button.disabled);
        button.classList.toggle('cursor-not-allowed', button.disabled);
        button.textContent = submitting ? 'Submitting…' : count < fileIds.length ? 'Select ' + (fileIds.length - count) + ' More Document(s)' : !consent ? (resubmission ? 'Confirm Your Review' : 'Accept Terms and Data Privacy Consent') : resubmission ? 'Resubmit for Review' : 'Submit Application';
    }

    function clearSuggestions(type) {
        delete scans[type];
        for (const id of Object.values(fieldMaps[type])) {
            const field = byId(id);
            if (!field) continue;
            if (field.dataset.ocrSource !== type) continue;
            if (field.value === field.dataset.ocrValue) field.value = field.dataset.initialValue ?? '';
            delete field.dataset.ocrValue; delete field.dataset.ocrSource;
        }
        if (suggestedType?.source === type) {
            if (vehicleRadios.find(radio => radio.checked)?.value === suggestedType.value && (revisions.get('vehicle_type') || 0) === suggestedType.revision) {
                vehicleRadios.forEach(radio => { radio.checked = radio.value === initialVehicleType; });
            }
            suggestedType = null;
        }
        if (type !== 'license') applySuggestions(['cr', 'or']);
        compareDocuments();
    }

    const vehicleType = body => /\b(?:MOTORCYCLE|MOTOR\s+CYCLE|TRICYCLE)\b|^CYCLE\s+WITHOUT\s+SIDECAR/i.test(body || '') ? 'motorcycle'
        : /\b(?:SEDAN|SUV|AUV|VAN|PICK.?UP|HATCHBACK|WAGON|COUPE|CAR|BUS|TRUCK|UTILITY\s+VEHICLE)\b/i.test(body || '') ? '4_wheel' : '';
    const comparedFields = { plate_number: 'Plate number', year_model: 'Vehicle year', make: 'Manufacturer', series: 'Model', color: 'Color', body_type: 'Vehicle type' };
    const comparisonValue = (fields, key) => key === 'body_type' ? vehicleType(fields[key]) : fields[key];
    function differences() {
        const cr = scans.cr?.result.fields, receipt = scans.or?.result.fields;
        return cr && receipt ? Object.keys(comparedFields).filter(key => comparisonValue(cr, key) && comparisonValue(receipt, key) && comparisonValue(cr, key) !== comparisonValue(receipt, key)) : [];
    }

    function applySuggestions(sources) {
        let count = 0;
        const conflict = sources[0] === 'cr' && differences().length > 0;
        if (conflict) sources = ['cr'];
        for (const [key, id] of Object.entries(fieldMaps[sources[0]])) {
            if (!byId(id)) continue;
            const source = sources.find(type => scans[type]?.result.fields[key]);
            if (!source) {
                const field = byId(id);
                if (conflict && field.dataset.ocrSource === 'or' && field.value === field.dataset.ocrValue) {
                    field.value = ''; delete field.dataset.ocrSource; delete field.dataset.ocrValue;
                }
                continue;
            }
            const { result, baseline } = scans[source], field = byId(id), value = result.fields[key];
            if ((revisions.get(id) || 0) !== baseline[id].revision) continue;
            const previousSuggestion = field.dataset.ocrValue !== undefined && field.value === field.dataset.ocrValue;
            const profileDefault = field.dataset.profileDefault && field.value === field.dataset.profileDefault && !revisions.get(id);
            const savedValue = resubmission && field.value === field.dataset.initialValue && !revisions.get(id);
            if (field.value.trim() && !previousSuggestion && !profileDefault && !savedValue) continue;
            if (field.value !== value) count++;
            field.value = value; field.dataset.ocrValue = value; field.dataset.ocrSource = source;
            field.dispatchEvent(new Event('change', { bubbles: true }));
        }
        if (sources[0] !== 'license') {
            const source = sources.find(type => vehicleType(scans[type]?.result.fields.body_type));
            if (!source && conflict && suggestedType?.source === 'or' && !revisions.get('vehicle_type')) {
                vehicleRadios.forEach(radio => { radio.checked = radio.value === initialVehicleType; }); suggestedType = null;
            }
            if (source) {
                const baseline = scans[source].baseline.vehicle_type, revision = revisions.get('vehicle_type') || 0;
                if (!revision && revision === baseline.revision) {
                    const value = vehicleType(scans[source].result.fields.body_type);
                    if (vehicleRadios.find(radio => radio.checked)?.value !== value) count++;
                    vehicleRadios.forEach(radio => { radio.checked = radio.value === value; });
                    suggestedType = { source, value, revision };
                }
            }
        }
        return count;
    }

    function compareDocuments() {
        let area = byId('vehicle-document-comparison');
        if (!area) {
            area = el('div', 'mt-3 p-3 border rounded-lg text-sm'); area.id = 'vehicle-document-comparison';
            area.setAttribute('role', 'status'); area.setAttribute('aria-live', 'polite');
            const input = byId('cr_document') || byId('or_document');
            if (!input) return;
            input.closest('.file-upload-wrapper').parentElement.append(area);
        }
        const cr = scans.cr?.result.fields, receipt = scans.or?.result.fields;
        area.hidden = !cr || !receipt; area.replaceChildren();
        if (area.hidden) return;
        const shared = Object.keys(comparedFields).filter(key => comparisonValue(cr, key) && comparisonValue(receipt, key));
        const different = differences();
        area.style.color = different.length ? '#92400e' : '#166534';
        area.append(el('p', 'font-medium', different.length ? 'OR and CR details differ. Review the documents and correct the vehicle details before submitting.'
            : shared.length ? 'OR and CR agree on ' + shared.length + ' shared field(s).' : 'No shared readable fields to compare. Review both documents.'));
        for (const key of different) area.append(el('p', 'mt-1', comparedFields[key] + ': OR ' + receipt[key] + ' · CR ' + cr[key]));
        if (different.length) area.append(el('p', 'mt-1', 'CR suggestions are shown in the form. Your manual corrections are preserved.'));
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
        const baseline = Object.fromEntries(Object.values(fieldMaps[type]).filter(id => byId(id)).map(id => [id, { revision: revisions.get(id) || 0, value: byId(id).value }]));
        baseline.vehicle_type = { revision: revisions.get('vehicle_type') || 0, value: vehicleRadios.find(radio => radio.checked)?.value };
        const current = () => jobs[type] === job;
        ui.cancel.hidden = false; ui.retry.hidden = true; ui.details.hidden = true;
        ui.status.textContent = 'Queued for local scan. You can keep filling in the form.';
        try {
            const result = await LocalDocumentOCR.scan(file, type, text => { if (current()) ui.status.textContent = text; }, () => !current());
            if (!current()) return;
            scans[type] = { result, baseline };
            const count = applySuggestions(type === 'license' ? ['license'] : ['cr', 'or']);
            compareDocuments();
            const fields = Object.entries(result.fields).filter(([key]) => key in fieldMaps[type] || key === 'body_type');
            ui.output.textContent = fields.length ? fields.map(([key, value]) => key.replace(/_/g, ' ') + ': ' + value).join('\n') : 'No reliable fields detected.';
            ui.details.hidden = false;
            ui.status.textContent = !result.recognized
                ? 'No readable ' + (type === 'cr' ? 'LTO registration' : type === 'or' ? 'LTO official receipt' : 'driver’s license') + ' detected. Try a clearer photo or enter the details manually.'
                : fields.length + ' field(s) read; ' + count + ' field(s) filled. Review and correct the suggestions; fill any missing details manually.';
            if (result.confidence !== null && result.confidence < 65) ui.status.textContent += ' The photo has low text clarity.';
        } catch (error) {
            if (current()) ui.status.textContent = 'Scan unavailable. Enter the details manually or try a clearer JPG, PNG or PDF.';
        } finally {
            if (current()) { ui.cancel.hidden = true; ui.retry.hidden = false; }
        }
    }

    for (const id of fileIds) {
        const input = byId(id);
        const type = id === 'id_document' ? 'license' : id === 'cr_document' ? 'cr' : id === 'or_document' ? 'or' : null;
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
        if (!field) continue;
        field.addEventListener('input', () => { revisions.set(id, (revisions.get(id) || 0) + 1); field.setCustomValidity(''); });
    }
    vehicleRadios.forEach(radio => radio.addEventListener('input', () => revisions.set('vehicle_type', (revisions.get('vehicle_type') || 0) + 1)));
    byId('plate_number')?.addEventListener('input', event => { event.target.value = event.target.value.toUpperCase().replace(/[^A-Z0-9 ]/g, ''); });
    for (const id of consentIds) byId(id)?.addEventListener('change', updateSubmitButtonState);
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (submitting || !form.reportValidity()) return;
        const today = new Date(); today.setHours(0, 0, 0, 0);
        if (byId('id_expiry') && new Date(byId('id_expiry').value + 'T00:00:00') < today) { message('Your driver’s license has expired. Enter a valid expiration date.', true); byId('id_expiry').focus(); return; }
        if (fileIds.some(id => !byId(id).files.length) || !hasConsent()) return;
        // OCR is optional: submit the student's reviewed entries, even if scanning failed or is running.
        jobs.license++; jobs.cr++; jobs.or++;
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
