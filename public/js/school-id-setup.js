/* School ID onboarding: local extraction, editable input, durable office deferral. */
(() => {
    'use strict';
    const root = document.getElementById('student-id-setup-modal');
    if (!root) return;
    const el = id => document.getElementById(id);
    const input = el('setup-student-id'), status = el('school-id-scan-status'), error = el('school-id-error');
    let photo = null, photoUrl = null, stream = null, generation = 0, inputRevision = 0, saving = false, method = 'manual', ocrPromise;
    function message(text = '') { error.textContent = text; error.classList.toggle('hidden', !text); }
    function stopCamera() {
        stream?.getTracks().forEach(track => track.stop()); stream = null;
        el('school-id-video').srcObject = null; el('school-id-camera').classList.add('hidden');
    }
    function releasePhoto() {
        if (photoUrl) URL.revokeObjectURL(photoUrl);
        photoUrl = null; photo = null; el('school-id-photo').removeAttribute('src');
        el('student-id-upload').value = ''; el('school-id-preview').classList.add('hidden');
    }
    function loadScript(path, ready) {
        if (ready()) return Promise.resolve();
        return new Promise((resolve, reject) => {
            const script = document.createElement('script'); script.src = window.StudentShell.url(path);
            script.onload = resolve; script.onerror = () => { script.remove(); reject(new Error('The local scanner could not load. Enter your student number or choose the office option.')); };
            document.head.appendChild(script);
        });
    }
    function loadOCR() {
        if (!ocrPromise) ocrPromise = (async () => {
            await loadScript('/assets/js/cspc-id-parser.js', () => !!window.CSPCIdParser);
            await loadScript('/assets/js/local-document-ocr.js', () => !!window.LocalDocumentOCR);
        })().catch(cause => { ocrPromise = null; throw cause; });
        return ocrPromise;
    }
    async function scan() {
        if (!photo || saving) return;
        const selected = photo, job = ++generation, revision = inputRevision;
        message(); status.textContent = 'Preparing local school ID scan…';
        try {
            await loadOCR();
            if (job !== generation) return;
            const result = await window.LocalDocumentOCR.scan(selected, 'school_id', text => {
                if (job === generation) status.textContent = text;
            }, () => job !== generation);
            if (job !== generation) return;
            const number = result.fields.student_id_number;
            if (number && revision === inputRevision) {
                input.value = number; method = selected.schoolIdCamera ? 'ocr_camera' : 'ocr_upload';
                status.textContent = 'Student number read from your ID. Review all nine digits and correct any mistakes below.';
            } else if (revision !== inputRevision) {
                status.textContent = 'Scan finished. Your typed student number has been kept; check it against the SN line.';
            } else {
                status.textContent = result.ambiguous ? 'More than one number was found. Enter the nine digits beside SN yourself.' : 'The SN line could not be read clearly. Try a closer photo, enter the number yourself, or provide your ID at the office.';
            }
        } catch (cause) {
            if (job === generation && cause.name !== 'AbortError') status.textContent = cause.message;
        }
    }
    async function selectPhoto(file) {
        if (!file || saving) return;
        if (!['image/jpeg', 'image/png'].includes(file.type) || file.size > 5 * 1024 * 1024) {
            message('Choose a JPG or PNG photo under 5 MB.'); return;
        }
        ++generation; stopCamera(); releasePhoto(); photo = file;
        // A replacement image must never silently submit a number from the previous card.
        input.value = ''; ++inputRevision; method = 'manual'; message();
        photoUrl = URL.createObjectURL(file); el('school-id-photo').src = photoUrl;
        el('school-id-preview').classList.remove('hidden');
        await scan();
    }
    async function camera() {
        if (saving) return;
        const job = ++generation; stopCamera(); message();
        if (!navigator.mediaDevices?.getUserMedia) { message('Camera access is unavailable. Upload a photo, enter your number, or choose the office option.'); return; }
        try {
            const acquired = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } }, audio: false });
            if (job !== generation || root.classList.contains('hidden')) { acquired.getTracks().forEach(track => track.stop()); return; }
            stream = acquired; el('school-id-video').srcObject = stream; el('school-id-camera').classList.remove('hidden');
        } catch (_) { if (job === generation) message('Camera access was not available. Upload a photo, enter your number, or choose the office option.'); }
    }
    async function capture() {
        const video = el('school-id-video');
        if (!video.videoWidth || !stream) { message('Wait for the camera preview, then take a photo.'); return; }
        const job = generation, canvas = document.createElement('canvas'); canvas.width = video.videoWidth; canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0); stopCamera();
        const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.92));
        if (!blob || job !== generation) return;
        const file = new File([blob], 'school-id-camera.jpg', { type: 'image/jpeg' }); file.schoolIdCamera = true;
        await selectPhoto(file);
    }
    function busy(value) {
        saving = value;
        root.querySelectorAll('button, input').forEach(control => { control.disabled = value; });
        root.setAttribute('aria-busy', String(value));
    }
    function complete(result, office) {
        window.studentSetupRequired = (window.studentSetupRequired || []).filter(item => item !== 'student_id');
        window.updateSchoolIdReminder?.(office && result.student_status?.student_id_office_pending !== false);
        window.hideStudentIdSetupModal();
        window.Utils.showToast(office ? 'You can continue. Bring your school ID to the CSPC – Production and Auxiliary Services office.' : 'Student number saved.', 'success');
    }
    async function defer() {
        if (saving) return;
        ++generation; stopCamera(); busy(true); message();
        status.textContent = 'Saving your office submission choice…';
        try { complete(await window.StudentShell.post('/api/profile/defer-student-id', {}), true); }
        catch (cause) { message(cause.message); status.textContent = 'Your choice was not saved. Try again, or enter your student number.'; }
        finally { busy(false); }
    }
    el('student-id-setup-form').addEventListener('submit', async event => {
        event.preventDefault(); if (saving) return;
        const number = input.value.trim();
        if (!/^[0-9]{9}$/.test(number)) { message('Enter the nine-digit number beside SN on your school ID.'); input.focus(); return; }
        ++generation; stopCamera(); busy(true); message();
        try {
            const body = new FormData(); body.set('student_id_number', number); body.set('verification_method', method);
            body.set(window.APP_CONFIG.csrfTokenName, window.APP_CONFIG.csrfToken);
            if (photo) body.set('student_id_image', photo, photo.name);
            const result = await window.StudentShell.request('/api/profile/setup-student-id', { method: 'POST', headers: { 'X-CSRF-TOKEN': window.APP_CONFIG.csrfToken }, body });
            complete(result, false);
        } catch (cause) { message(cause.message); }
        finally { busy(false); }
    });
    input.addEventListener('input', () => { ++inputRevision; method = 'manual'; message(); });
    el('student-id-upload').addEventListener('change', event => selectPhoto(event.target.files[0]));
    const actions = { upload: () => el('student-id-upload').click(), camera, capture, 'stop-camera': () => { ++generation; stopCamera(); }, rescan: scan, remove: () => { ++generation; releasePhoto(); input.value = ''; ++inputRevision; method = 'manual'; status.textContent = 'Enter your student number or choose another photo.'; }, office: defer, close: () => window.hideStudentIdSetupModal() };
    root.addEventListener('click', event => { const action = event.target.closest('[data-school-id]')?.dataset.schoolId; if (action && !saving) actions[action]?.(); });
    function cleanup() { ++generation; stopCamera(); releasePhoto(); input.value = ''; ++inputRevision; method = 'manual'; }
    root.addEventListener('student-dialog-closed', cleanup);
    window.addEventListener('pagehide', cleanup);
    window.showStudentIdSetupModal = () => {
        message(); status.textContent = 'Scanning runs on this device with no API key or scan quota.';
        window.StudentDialogs.open(root);
    };
    window.hideStudentIdSetupModal = () => window.StudentDialogs.close(root);
    // Compatibility for password setup and existing page callers.
    window.showStudentIdHelp = () => { status.textContent = 'Find SN on the front of your CSPC ID, below the ISO certification text. Enter the nine digits after SN, not your birth date or the ISO number.'; };
    window.updateSchoolIdReminder = pending => {
        const reminder = el('school-id-office-reminder');
        reminder?.classList.toggle('hidden', !pending);
    };
    el('school-id-resume')?.addEventListener('click', () => window.showStudentIdSetupModal());
})();
