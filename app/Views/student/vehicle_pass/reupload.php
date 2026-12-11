<?= $this->extend('layouts/student/main_layout') ?>
<?= $this->section('title') ?>Resubmit Documents - PAXS<?= $this->endSection() ?>
<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/vehicle-pass-resubmit.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/vehicle-pass-resubmit.css') ?>">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$documentFields = [
    'or_document' => ['Official Receipt (OR)', 'fas fa-receipt', 'Include the plate number and vehicle details.', '5 MB', '.jpg,.jpeg,.png,.pdf'],
    'cr_document' => ['Certificate of Registration (CR)', 'fas fa-file-contract', 'Capture the whole document with all vehicle details visible.', '5 MB', '.jpg,.jpeg,.png,.pdf'],
    'id_document' => ["Driver’s License", 'fas fa-id-card', 'Make sure your name, license number and dates are readable.', '5 MB', '.jpg,.jpeg,.png,.pdf'],
    'student_id_scan' => ['Valid ID', 'fas fa-id-badge', 'Upload a clear photo of your valid identification.', '3 MB', '.jpg,.jpeg,.png'],
];
$documents = array_intersect_key($documentFields, array_flip($requiredDocuments));
$viewUrl = base_url('student/vehicle-pass/view/' . (int) $application['id']);
$personal = isset($documents['id_document']);
$vehicle = isset($documents['cr_document']) || isset($documents['or_document']);
$personalFields = [
    'applicant_name' => ['Full name', 'text', 'required maxlength="255" autocomplete="name"'],
    'license_number' => ['License number', 'text', 'required maxlength="50"'],
    'applicant_dob' => ['Date of birth', 'date', 'required max="' . date('Y-m-d') . '"'],
    'id_expiry' => ['License expiration date', 'date', 'required min="' . date('Y-m-d') . '"'],
];
$vehicleFields = [
    'plate_number' => ['Plate number', 'text', 'required minlength="6" maxlength="15"'],
    'vehicle_year' => ['Year model', 'number', 'required min="1900" max="' . (date('Y') + 1) . '"'],
    'vehicle_make' => ['Manufacturer', 'text', 'required minlength="2" maxlength="50"'],
    'vehicle_model' => ['Model / series', 'text', 'required minlength="2" maxlength="50"'],
    'vehicle_color' => ['Color', 'text', 'required minlength="3" maxlength="30"'],
];
?>
<div class="resubmit-page">
    <a class="resubmit-back" href="<?= esc($viewUrl) ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back to application</a>
    <header class="resubmit-header">
        <div><p class="resubmit-eyebrow">VEHICLE PASS · <?= esc($application['application_number']) ?></p><h1>Let’s update your documents</h1><p>Replace the documents requested by GSU, review your details, and send your application back for review.</p></div>
        <span class="resubmit-status"><i class="fas fa-rotate" aria-hidden="true"></i> Changes requested</span>
    </header>
    <ol class="resubmit-steps" aria-label="Resubmission steps"><li><span>1</span> Replace documents</li><li><span>2</span> Review scanned details</li><li><span>3</span> Resubmit for review</li></ol>
    <section class="resubmit-notice" aria-labelledby="reviewer-note"><i class="fas fa-comment-dots" aria-hidden="true"></i><div><h2 id="reviewer-note">A note from GSU</h2><p><?= esc($reuploadReason ?: 'Please provide clearer, complete copies of the documents listed below.') ?></p></div></section>
    <form id="vehicle-pass-form" data-mode="reupload" data-return-url="<?= esc($viewUrl) ?>" action="<?= base_url('student/vehicle-pass/process-reupload/' . (int) $application['id']) ?>" method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="resubmit-layout">
            <div class="resubmit-main">
                <div class="resubmit-section-heading"><h2>Requested documents</h2><p><?= count($documents) ?> replacement<?= count($documents) === 1 ? '' : 's' ?> needed. Other documents stay on your application.</p></div>
                <?php foreach ($documents as $fieldKey => [$label, $icon, $description, $size, $accept]): ?>
                <article class="resubmit-card">
                    <header class="resubmit-card-heading"><span class="resubmit-document-icon"><i class="<?= $icon ?>" aria-hidden="true"></i></span><div><h3><?= esc($label) ?></h3><p><?= esc($description) ?></p></div><span class="resubmit-document-state" data-upload-state="<?= $fieldKey ?>">Upload required</span></header>
                    <div class="resubmit-previous">
                        <div><span class="resubmit-small-label">PREVIOUS UPLOAD</span><p><?= !empty($documentAvailability[$fieldKey]) ? esc(basename($application[$fieldKey])) : 'Previous file unavailable. Please upload a replacement.' ?></p></div>
                        <?php if (!empty($documentAvailability[$fieldKey])): ?>
                        <div class="resubmit-file-actions"><button type="button" data-url="<?= base_url('student/vehicle-pass/view-document/' . (int) $application['id'] . '/' . $fieldKey) ?>" onclick="viewDocument(this.dataset.url)" aria-label="View previous <?= esc($label) ?>">View</button><a href="<?= base_url('student/vehicle-pass/download/' . (int) $application['id'] . '/' . $fieldKey) ?>" aria-label="Download previous <?= esc($label) ?>">Download</a></div>
                        <?php endif; ?>
                    </div>
                    <div class="resubmit-replacement">
                        <label class="resubmit-small-label" for="<?= $fieldKey ?>">NEW <?= esc(strtoupper($label)) ?> <span aria-hidden="true">*</span></label>
                        <div class="file-upload-wrapper">
                            <input class="file-input" type="file" name="<?= $fieldKey ?>" id="<?= $fieldKey ?>" accept="<?= $accept ?>" required aria-describedby="<?= $fieldKey ?>_hint">
                            <label class="file-upload-display" for="<?= $fieldKey ?>"><i class="fas fa-arrow-up-from-bracket" aria-hidden="true"></i><strong>Choose a replacement</strong><span id="<?= $fieldKey ?>_hint"><?= $fieldKey === 'student_id_scan' ? 'JPG or PNG' : 'JPG, PNG or PDF' ?> · up to <?= $size ?></span></label>
                            <div id="<?= $fieldKey ?>_preview" class="file-preview" aria-live="polite"></div>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
                <?php if ($personal || $vehicle): ?>
                <section class="resubmit-scan-note"><i class="fas fa-wand-magic-sparkles" aria-hidden="true"></i><div><h2>Scan, then check</h2><p>Your new OR, CR and license are read on this device, just like the initial application. Review the suggestions below. Every field stays editable, even if a scan cannot read your document.</p></div></section>
                <?php endif; ?>
                <?php foreach ([[$personal, 'personal', 'Personal details', 'Check these against your replacement driver’s license.', $personalFields], [$vehicle, 'vehicle', 'Vehicle details', 'Check the plate and vehicle information against your new OR or CR.', $vehicleFields]] as [$visible, $section, $heading, $description, $fields]): if (!$visible) continue; ?>
                <section class="resubmit-card resubmit-details" aria-labelledby="<?= $section ?>-heading">
                    <header><h2 id="<?= $section ?>-heading"><?= $heading ?></h2><p><?= $description ?></p></header>
                    <div class="resubmit-field-grid">
                        <?php foreach ($fields as $name => [$label, $type, $attributes]): ?>
                        <div><label for="<?= $name ?>"><?= $label ?></label><input type="<?= $type ?>" id="<?= $name ?>" name="<?= $name ?>" value="<?= esc($application[$name] ?? '') ?>" <?= $attributes ?>></div>
                        <?php endforeach; ?>
                        <?php if ($section === 'personal'): ?>
                        <div class="resubmit-field-wide"><label for="address">Address</label><textarea id="address" name="address" rows="3" required minlength="10" maxlength="500" autocomplete="street-address"><?= esc($application['address'] ?? '') ?></textarea></div>
                        <?php else: ?>
                        <fieldset><legend>Vehicle type</legend><div class="resubmit-radio-options"><label><input type="radio" name="vehicle_type" value="motorcycle" required <?= ($application['vehicle_type'] ?? '') === 'motorcycle' ? 'checked' : '' ?>> Motorcycle</label><label><input type="radio" name="vehicle_type" value="4_wheel" required <?= ($application['vehicle_type'] ?? '') === '4_wheel' ? 'checked' : '' ?>> 4-wheel</label></div></fieldset>
                        <?php endif; ?>
                    </div>
                </section>
                <?php endforeach; ?>
            </div>
            <aside class="resubmit-summary" aria-labelledby="resubmit-summary-title">
                <h2 id="resubmit-summary-title">Ready for another look?</h2><p>Complete the requested replacements and check your details before sending.</p>
                <p id="progressText" class="resubmit-progress-label">0 of <?= count($documents) ?> documents selected</p><div class="resubmit-progress"><div id="progressBar" style="width:0%"></div></div>
                <ul><?php foreach ($documents as [$label]): ?><li><i class="fas fa-file" aria-hidden="true"></i><?= esc($label) ?></li><?php endforeach; ?></ul>
                <label class="resubmit-confirm"><input type="checkbox" id="review_agreement" required><span>I have checked the replacement documents and confirm that the details are correct.</span></label>
                <button type="submit" id="submitBtn" disabled>Select your documents</button>
                <a class="resubmit-cancel" href="<?= esc($viewUrl) ?>">Back to application</a>
                <p class="resubmit-summary-footnote">Your application returns to Pending after a successful submission.</p>
            </aside>
        </div>
    </form>
</div>
<div id="documentViewModal" class="resubmit-preview-modal hidden" role="dialog" aria-modal="true" aria-labelledby="document-preview-title">
    <section><header><h2 id="document-preview-title">Previous document</h2><button type="button" onclick="closeDocumentModal()" aria-label="Close document preview">×</button></header><p id="documentPreviewStatus" role="status"></p><img id="documentImage" class="hidden" alt="Previous document"><iframe id="documentPdf" class="hidden" title="Previous document PDF"></iframe><a id="documentPreviewDownload" class="hidden" download>Download document</a></section>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?php $version = static fn(string $path): string => base_url($path) . '?v=' . filemtime(FCPATH . $path); ?>
<script src="<?= $version('assets/js/lto-document-parser.js') ?>"></script>
<script src="<?= $version('assets/js/local-document-ocr.js') ?>"></script>
<script src="<?= $version('assets/js/vehicle-pass-form.js') ?>"></script>
<script src="<?= $version('assets/js/document-camera-crop.js') ?>"></script>
<script src="<?= $version('assets/js/id-camera-capture.js') ?>"></script>
<script src="<?= $version('assets/js/cr-camera-capture.js') ?>"></script>
<script src="<?= $version('js/vehicle-document-preview.js') ?>"></script>
<?= $this->endSection() ?>
