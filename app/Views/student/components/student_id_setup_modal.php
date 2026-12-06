<!-- Optional school ID submission; the office route is available throughout. -->
<div id="student-id-setup-modal" class="school-id-overlay hidden">
    <section class="school-id-dialog" role="dialog" aria-modal="true" aria-labelledby="school-id-title" aria-describedby="school-id-description">
        <header class="school-id-header">
            <div><p class="school-id-eyebrow">CSPC STUDENT ACCOUNT</p><h2 id="school-id-title">Add your school ID</h2></div>
            <button type="button" class="school-id-close" data-school-id="close" aria-label="Close school ID submission">×</button>
        </header>
        <div class="school-id-body">
            <p id="school-id-description">Scan your CSPC ID to fill in your student number, or enter it yourself. You can also skip this step and present your ID at the office.</p>
            <div class="school-id-actions">
                <button type="button" class="school-id-upload" data-school-id="upload"><i class="fas fa-image" aria-hidden="true"></i> Upload ID photo</button>
                <button type="button" class="school-id-secondary" data-school-id="camera"><i class="fas fa-camera" aria-hidden="true"></i> Use camera</button>
            </div>
            <input id="student-id-upload" aria-label="School ID photo" type="file" accept="image/jpeg,image/png" class="hidden">
            <p class="school-id-hint">JPG or PNG · up to 5 MB. Include the whole card, especially the <strong>SN:</strong> line. Avoid glare.</p>
            <div id="school-id-camera" class="hidden">
                <video id="school-id-video" autoplay playsinline muted aria-label="School ID camera preview"></video>
                <div class="school-id-actions"><button type="button" class="school-id-primary" data-school-id="capture">Take photo</button><button type="button" class="school-id-secondary" data-school-id="stop-camera">Stop camera</button></div>
            </div>
            <div id="school-id-preview" class="school-id-preview hidden"><img id="school-id-photo" alt="Selected school ID photo"><button type="button" class="school-id-secondary" data-school-id="rescan">Scan again</button><button type="button" class="school-id-secondary" data-school-id="remove">Remove photo</button></div>
            <p id="school-id-scan-status" role="status" aria-live="polite" class="school-id-scan-status">Scanning runs on this device with no API key or scan quota.</p>
            <form id="student-id-setup-form">
                <label for="setup-student-id" class="school-id-label">Student number <span>9 digits beside SN on your card</span></label>
                <input type="text" id="setup-student-id" name="student_id_number" inputmode="numeric" autocomplete="off" maxlength="9" pattern="[0-9]{9}" placeholder="Enter your student number" aria-describedby="school-id-review" required>
                <p id="school-id-review" class="school-id-hint">Review and correct the number before saving. A scan reads text; it does not verify your identity or enrollment.</p>
                <p id="school-id-error" role="alert" class="school-id-error hidden"></p>
                <button id="student-id-setup-btn" class="school-id-primary" type="submit">Save student number</button>
            </form>
        </div>
        <footer class="school-id-footer">
            <div><strong>Prefer to provide it in person?</strong><p>Bring your school ID to the CSPC – Production and Auxiliary Services office.</p></div>
            <button id="school-id-office-btn" type="button" class="school-id-secondary" data-school-id="office">Skip — provide ID at the office</button>
        </footer>
    </section>
</div>
<link rel="stylesheet" href="<?= base_url('assets/css/school-id-setup.css') ?>?v=1">
<script src="<?= base_url('js/school-id-setup.js') ?>?v=1" defer></script>
