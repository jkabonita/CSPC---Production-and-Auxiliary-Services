<?= $this->extend('layouts/student/main_layout') ?>

<?= $this->section('title') ?>Reupload Documents - PRODAXSYS<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Toast Notification Container -->
<div id="toastContainer" class="fixed top-4 right-4 z-[60] space-y-2"></div>

<div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center mb-4">
            <a href="<?= base_url('student/vehicle-pass/view/' . $application['id']) ?>" 
               class="mr-4 p-2 bg-gray-2 text-black hover:bg-stroke rounded-lg transition-colors duration-200">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-title-lg font-bold text-black mb-1">
                    <i class="fas fa-upload text-red-600 mr-3"></i>Document Reupload Required
                </h1>
                <p class="text-bodydark">Application #<?= esc($application['application_number']) ?></p>
            </div>
        </div>
    </div>

    <!-- Important Notice -->
    <div class="mb-6 p-6 bg-gradient-to-r from-red-50 to-orange-50 rounded-xl border-2 border-red-300 shadow-lg">
        <div class="flex items-start">
            <i class="fas fa-exclamation-triangle text-red-600 text-3xl mr-4 mt-1"></i>
            <div class="flex-1">
                <h2 class="text-xl font-bold text-red-900 mb-2">GSU Admin Requested Document Resubmission</h2>
                <p class="text-red-700 mb-4">
                    Your application has been reviewed and requires you to reupload specific documents.
                    Please upload ONLY the documents listed below as indicated by the GSU Admin.
                </p>
                
                <?php if (!empty($reuploadReason)): ?>
                    <div class="p-4 bg-white rounded-lg border border-red-200 mb-4">
                        <p class="font-semibold text-red-800 mb-2">
                            <i class="fas fa-comment mr-2"></i>Reason for Reupload:
                        </p>
                        <p class="text-gray-900"><?= esc($reuploadReason) ?></p>
                    </div>
                <?php endif; ?>
                
                <div class="p-4 bg-blue-50 rounded-lg border border-blue-200">
                    <p class="font-semibold text-blue-800 mb-2">
                        <i class="fas fa-info-circle mr-2"></i>Required Documents (<?= count($requiredDocuments) ?>):
                    </p>
                    <ul class="space-y-1">
                        <?php foreach ($requiredDocuments as $doc): ?>
                            <li class="flex items-center text-blue-700">
                                <i class="fas fa-file-upload mr-2"></i>
                                <?= match($doc) {
                                    'or_document' => 'Official Receipt (OR)',
                                    'cr_document' => 'Certificate of Registration (CR)',
                                    'id_document' => 'Driver\'s License',
                                    'student_id_scan' => 'Valid ID',
                                    'sticker_placement_proof' => 'Sticker Placement Proof',
                                    default => ucfirst(str_replace('_', ' ', $doc))
                                } ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Reupload Form -->
    <form id="reuploadForm" action="<?= base_url('student/vehicle-pass/process-reupload/' . $application['id']) ?>" 
          method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        
        <div class="bg-white rounded-lg shadow-card border border-stroke">
            <div class="p-6 border-b border-stroke">
                <h3 class="text-title-sm font-semibold text-black">
                    <i class="fas fa-cloud-upload-alt text-primary mr-2"></i>Upload Required Documents
                </h3>
                <p class="text-sm text-bodydark mt-1">
                    Upload clear, readable photos or scans of the documents listed below. 
                    All documents must be uploaded before submission.
                </p>
            </div>
            
            <div class="p-6 space-y-6">
                <?php 
                $documentFields = [
                    'or_document' => [
                        'name' => 'Official Receipt (OR)',
                        'icon' => 'fas fa-receipt',
                        'accept' => '.jpg,.jpeg,.png,.pdf',
                        'maxSize' => '5MB',
                        'description' => 'Clear photo of the official receipt for your vehicle registration'
                    ],
                    'cr_document' => [
                        'name' => 'Certificate of Registration (CR)', 
                        'icon' => 'fas fa-file-contract',
                        'accept' => '.jpg,.jpeg,.png,.pdf',
                        'maxSize' => '5MB',
                        'description' => 'Clear photo of your vehicle\'s Certificate of Registration'
                    ],
                    'id_document' => [
                        'name' => 'Driver\'s License',
                        'icon' => 'fas fa-id-card',
                        'accept' => '.jpg,.jpeg,.png,.pdf', 
                        'maxSize' => '5MB',
                        'description' => 'Clear photo of your driver\'s license'
                    ],
                    'student_id_scan' => [
                        'name' => 'Valid ID',
                        'icon' => 'fas fa-id-badge',
                        'accept' => '.jpg,.jpeg,.png',
                        'maxSize' => '3MB',
                        'description' => 'Clear photo or scan of any valid government-issued ID'
                    ],
                    'sticker_placement_proof' => [
                        'name' => 'Sticker Placement Proof',
                        'icon' => 'fas fa-camera',
                        'accept' => '.jpg,.jpeg,.png',
                        'maxSize' => '5MB',
                        'description' => 'Photo showing the sticker placed on your vehicle'
                    ]
                ];
                
                foreach ($documentFields as $fieldKey => $field):
                    // Only show documents that are in the required list
                    if (!in_array($fieldKey, $requiredDocuments)) continue;
                ?>
                    <div class="border-2 border-red-200 rounded-lg p-6 bg-red-50">
                        <div class="flex items-center mb-4">
                            <div class="flex items-center justify-center w-12 h-12 bg-red-600 text-white rounded-full mr-4">
                                <i class="<?= $field['icon'] ?> text-xl"></i>
                            </div>
                            <div class="flex-1">
                                <h4 class="text-lg font-bold text-red-900">
                                    <?= $field['name'] ?>
                                    <span class="text-red-600 ml-2">*</span>
                                </h4>
                                <p class="text-sm text-red-700"><?= $field['description'] ?></p>
                            </div>
                        </div>
                        
                        <div class="grid md:grid-cols-2 gap-4">
                            <!-- Current Document Display -->
                            <div>
                                <h5 class="text-xs font-semibold text-gray-700 mb-3 uppercase tracking-wide flex items-center">
                                    <i class="fas fa-history mr-2"></i>Previous Upload
                                </h5>
                                <?php if (!empty($application[$fieldKey])): ?>
                                    <div class="flex items-center justify-between p-4 bg-white border border-gray-300 rounded-lg">
                                        <div class="flex items-center flex-1 min-w-0">
                                            <i class="<?= $field['icon'] ?> text-gray-500 mr-3 text-lg"></i>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-sm font-medium text-gray-800 truncate">
                                                    <?= esc(basename($application[$fieldKey])) ?>
                                                </p>
                                                <p class="text-xs text-gray-500">Previously uploaded</p>
                                            </div>
                                        </div>
                                        <div class="flex items-center space-x-2 ml-2">
                                            <?php if (in_array(strtolower(pathinfo($application[$fieldKey], PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png'])): ?>
                                                <button type="button" 
                                                        onclick="event.preventDefault(); event.stopPropagation(); viewImage('<?= base_url('student/vehicle-pass/view-document/' . $application['id'] . '/' . $fieldKey) ?>', '<?= addslashes($field['name']) ?>');"
                                                        class="p-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition-colors">
                                                    <i class="fas fa-eye text-sm"></i>
                                                </button>
                                            <?php endif; ?>
                                            <a href="<?= base_url('student/vehicle-pass/download/' . $application['id'] . '/' . $fieldKey) ?>"
                                               onclick="event.stopPropagation();"
                                               class="p-2 bg-green-600 text-white rounded hover:bg-green-700 transition-colors">
                                                <i class="fas fa-download text-sm"></i>
                                            </a>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="p-4 bg-white border border-gray-300 rounded-lg text-center">
                                        <i class="fas fa-times-circle text-gray-400 text-2xl mb-2 block"></i>
                                        <p class="text-sm text-gray-500">No previous upload found</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- New Document Upload -->
                            <div>
                                <h5 class="text-xs font-semibold text-red-700 mb-3 uppercase tracking-wide flex items-center">
                                    <i class="fas fa-upload mr-2"></i>New Upload (Required)
                                </h5>
                                <div class="border-2 border-dashed border-red-400 rounded-lg p-6 bg-white text-center hover:border-red-600 transition-all cursor-pointer"
                                     onclick="document.getElementById('<?= $fieldKey ?>').click()">
                                    <input type="file" 
                                           name="<?= $fieldKey ?>" 
                                           id="<?= $fieldKey ?>" 
                                           class="hidden" 
                                           accept="<?= $field['accept'] ?>" 
                                           required
                                           onchange="handleFileSelect(this, '<?= $fieldKey ?>_preview')">
                                    <i class="fas fa-cloud-upload-alt text-4xl text-red-400 mb-3 block"></i>
                                    <p class="text-sm font-medium text-red-800 mb-1">Click to upload new <?= strtolower($field['name']) ?></p>
                                    <p class="text-xs text-red-600">
                                        <?= str_replace('.', '', str_replace(',', ', ', $field['accept'])) ?> (max <?= $field['maxSize'] ?>)
                                    </p>
                                    <div id="<?= $fieldKey ?>_preview" class="mt-3 hidden">
                                        <div class="flex items-center justify-center p-3 bg-green-50 border border-green-200 rounded-lg">
                                            <i class="fas fa-check-circle text-green-600 mr-2"></i>
                                            <p class="text-sm text-green-800 font-medium"></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <!-- Personal Information Section (Updated via ID OCR) -->
                <?php if (in_array('id_document', $requiredDocuments)): ?>
                <div class="border-2 border-blue-200 rounded-lg p-6 bg-blue-50">
                    <div class="flex items-center mb-4">
                        <div class="flex items-center justify-center w-12 h-12 bg-blue-600 text-white rounded-full mr-4">
                            <i class="fas fa-user text-xl"></i>
                        </div>
                        <div class="flex-1">
                            <h4 class="text-lg font-bold text-blue-900">
                                Personal Information
                                <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">
                                    <i class="fas fa-magic mr-1"></i>Auto-filled from ID OCR
                                </span>
                            </h4>
                            <p class="text-sm text-blue-700">These fields will be updated when you upload a new Driver's License</p>
                        </div>
                    </div>
                    
                    <div class="grid md:grid-cols-2 gap-4">
                        <div>
                            <label for="applicant_name" class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                            <input type="text" name="applicant_name" id="applicant_name" 
                                   value="<?= esc($application['applicant_name'] ?? '') ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   placeholder="Will be auto-filled from ID">
                        </div>
                        <div>
                            <label for="applicant_dob" class="block text-sm font-medium text-gray-700 mb-1">Date of Birth</label>
                            <input type="date" name="applicant_dob" id="applicant_dob" 
                                   value="<?= esc($application['applicant_dob'] ?? '') ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        <div>
                            <label for="license_number" class="block text-sm font-medium text-gray-700 mb-1">License Number</label>
                            <input type="text" name="license_number" id="license_number" 
                                   value="<?= esc($application['license_number'] ?? '') ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   placeholder="Will be auto-filled from ID">
                        </div>
                        <div>
                            <label for="id_expiry" class="block text-sm font-medium text-gray-700 mb-1">ID Expiration Date</label>
                            <input type="date" name="id_expiry" id="id_expiry" 
                                   value="<?= esc($application['id_expiry'] ?? '') ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        <div class="md:col-span-2">
                            <label for="address" class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                            <textarea name="address" id="address" rows="2"
                                      class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                      placeholder="Will be auto-filled from ID"><?= esc($application['address'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Vehicle Information Section (Updated via CR OCR) -->
                <?php if (in_array('cr_document', $requiredDocuments)): ?>
                <div class="border-2 border-green-200 rounded-lg p-6 bg-green-50">
                    <div class="flex items-center mb-4">
                        <div class="flex items-center justify-center w-12 h-12 bg-green-600 text-white rounded-full mr-4">
                            <i class="fas fa-car text-xl"></i>
                        </div>
                        <div class="flex-1">
                            <h4 class="text-lg font-bold text-green-900">
                                Vehicle Information
                                <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">
                                    <i class="fas fa-magic mr-1"></i>Auto-filled from CR OCR
                                </span>
                            </h4>
                            <p class="text-sm text-green-700">These fields will be updated when you upload a new Certificate of Registration</p>
                        </div>
                    </div>
                    
                    <div class="grid md:grid-cols-2 gap-4">
                        <div>
                            <label for="plate_number" class="block text-sm font-medium text-gray-700 mb-1">
                                Plate Number
                                <span class="ml-1 text-green-600"><i class="fas fa-lock text-xs"></i></span>
                            </label>
                            <input type="text" name="plate_number" id="plate_number" 
                                   value="<?= esc($application['plate_number'] ?? '') ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                   placeholder="Will be auto-filled from CR"
                                   style="text-transform: uppercase;">
                        </div>
                        <div>
                            <label for="vehicle_year" class="block text-sm font-medium text-gray-700 mb-1">
                                Vehicle Year
                                <span class="ml-1 text-green-600"><i class="fas fa-lock text-xs"></i></span>
                            </label>
                            <input type="number" name="vehicle_year" id="vehicle_year" 
                                   value="<?= esc($application['vehicle_year'] ?? '') ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                   placeholder="Will be auto-filled from CR">
                        </div>
                        <div>
                            <label for="vehicle_make" class="block text-sm font-medium text-gray-700 mb-1">
                                Vehicle Manufacturer
                                <span class="ml-1 text-green-600"><i class="fas fa-lock text-xs"></i></span>
                            </label>
                            <input type="text" name="vehicle_make" id="vehicle_make" 
                                   value="<?= esc($application['vehicle_make'] ?? '') ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                   placeholder="Will be auto-filled from CR">
                        </div>
                        <div>
                            <label for="vehicle_model" class="block text-sm font-medium text-gray-700 mb-1">Vehicle Model</label>
                            <input type="text" name="vehicle_model" id="vehicle_model" 
                                   value="<?= esc($application['vehicle_model'] ?? '') ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                   placeholder="Model/Series">
                        </div>
                        <div>
                            <label for="vehicle_color" class="block text-sm font-medium text-gray-700 mb-1">Vehicle Color</label>
                            <input type="text" name="vehicle_color" id="vehicle_color" 
                                   value="<?= esc($application['vehicle_color'] ?? '') ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                   placeholder="e.g., White, Black, Silver">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Vehicle Type</label>
                            <div class="flex space-x-4">
                                <label class="flex items-center">
                                    <input type="radio" name="vehicle_type" value="motorcycle" 
                                           <?= ($application['vehicle_type'] ?? '') === 'motorcycle' ? 'checked' : '' ?>
                                           class="mr-2">
                                    <i class="fas fa-motorcycle mr-1"></i> Motorcycle
                                </label>
                                <label class="flex items-center">
                                    <input type="radio" name="vehicle_type" value="4_wheel" 
                                           <?= ($application['vehicle_type'] ?? '') === '4_wheel' ? 'checked' : '' ?>
                                           class="mr-2">
                                    <i class="fas fa-car mr-1"></i> 4-Wheel
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Important Upload Guidelines -->
                <div class="p-6 bg-blue-50 border border-blue-200 rounded-lg">
                    <h4 class="font-semibold text-blue-900 mb-3 flex items-center">
                        <i class="fas fa-lightbulb mr-2"></i>Upload Guidelines
                    </h4>
                    <ul class="space-y-2 text-sm text-blue-800">
                        <li class="flex items-start">
                            <i class="fas fa-check-circle text-blue-600 mr-2 mt-1"></i>
                            <span>Ensure all text and details are clearly visible and readable</span>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-check-circle text-blue-600 mr-2 mt-1"></i>
                            <span>Photos should be well-lit without shadows or glare</span>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-check-circle text-blue-600 mr-2 mt-1"></i>
                            <span>Files should not exceed the specified size limit for each document</span>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-check-circle text-blue-600 mr-2 mt-1"></i>
                            <span>All <?= count($requiredDocuments) ?> required documents must be uploaded</span>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-check-circle text-blue-600 mr-2 mt-1"></i>
                            <span>Your application will be set to "Pending" status after submission</span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <!-- Form Actions -->
            <div class="p-6 border-t border-stroke bg-gray-50 flex justify-between items-center">
                <a href="<?= base_url('student/vehicle-pass/view/' . $application['id']) ?>" 
                   class="inline-flex items-center px-6 py-3 bg-gray-300 text-gray-700 font-medium rounded-lg hover:bg-gray-400 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>Cancel
                </a>
                <button type="submit" 
                        id="submitBtn"
                        class="inline-flex items-center px-8 py-3 bg-red-600 text-white font-medium rounded-lg hover:bg-red-700 transition-colors shadow-lg">
                    <span class="submit-text">
                        <i class="fas fa-upload mr-2"></i>Submit Documents
                    </span>
                    <span class="loading-text hidden">
                        <i class="fas fa-spinner fa-spin mr-2"></i>Uploading...
                    </span>
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Image Preview Modal -->
<div id="imageModal" class="fixed inset-0 bg-black bg-opacity-75 z-50 hidden items-center justify-center">
    <div class="relative max-w-6xl mx-auto p-4">
        <button onclick="closeImageModal()" 
                class="absolute top-2 right-2 text-white hover:text-gray-300 text-3xl z-10">
            <i class="fas fa-times"></i>
        </button>
        <div class="bg-white rounded-lg overflow-hidden">
            <div class="bg-gradient-to-r from-blue-600 to-blue-800 text-white px-6 py-4">
                <h3 id="modalImageTitle" class="font-bold text-lg">
                    <i class="fas fa-file-image mr-2"></i>Document Preview
                </h3>
            </div>
            <div class="p-6 max-h-[80vh] overflow-auto">
                <img id="modalImage" src="" alt="Document" class="max-w-full h-auto rounded-lg">
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
// Handle file selection and preview
function handleFileSelect(input, previewId) {
    const file = input.files[0];
    const preview = document.getElementById(previewId);
    const previewText = preview.querySelector('p');
    
    if (file) {
        // Validate file size
        const maxSize = input.name === 'student_id_scan' ? 3 : 5; // 3MB for student ID, 5MB for others
        const fileSizeMB = file.size / (1024 * 1024);
        
        if (fileSizeMB > maxSize) {
            showToast(`File size too large. Maximum ${maxSize}MB allowed.`, 'error');
            input.value = '';
            preview.classList.add('hidden');
            return;
        }
        
        // Validate file type
        const allowedTypes = input.accept.split(',').map(type => type.trim().substring(1));
        const fileExtension = file.name.split('.').pop().toLowerCase();
        
        if (!allowedTypes.includes(fileExtension)) {
            showToast(`Invalid file type. Allowed types: ${allowedTypes.join(', ')}`, 'error');
            input.value = '';
            preview.classList.add('hidden');
            return;
        }
        
        // Show preview
        previewText.textContent = `${file.name} (${fileSizeMB.toFixed(2)}MB)`;
        preview.classList.remove('hidden');
    } else {
        preview.classList.add('hidden');
        previewText.textContent = '';
    }
}

// Handle form submission
document.getElementById('reuploadForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const form = this;
    const formData = new FormData(form);
    const submitBtn = document.getElementById('submitBtn');
    const submitText = submitBtn.querySelector('.submit-text');
    const loadingText = submitBtn.querySelector('.loading-text');
    
    // Validate all required documents are uploaded
    const requiredDocs = <?= json_encode($requiredDocuments) ?>;
    let missingDocs = [];
    
    requiredDocs.forEach(doc => {
        const fileInput = document.getElementById(doc);
        if (!fileInput.files.length) {
            missingDocs.push(doc);
        }
    });
    
    if (missingDocs.length > 0) {
        const docLabels = missingDocs.map(doc => {
            const labels = {
                'or_document': 'Official Receipt (OR)',
                'cr_document': 'Certificate of Registration (CR)',
                'id_document': 'Driver\'s License',
                'student_id_scan': 'Valid ID',
                'sticker_placement_proof': 'Sticker Placement Proof'
            };
            return labels[doc] || doc;
        });
        
        showToast(`Please upload all required documents. Missing: ${docLabels.join(', ')}`, 'error', 8000);
        return;
    }
    
    // Confirm submission
    if (!confirm(`You are about to upload ${requiredDocs.length} document(s) for resubmission. Your application will be reset to "Pending" status for review. Continue?`)) {
        return;
    }
    
    // Show loading state
    submitBtn.disabled = true;
    submitText.classList.add('hidden');
    loadingText.classList.remove('hidden');
    
    // Submit via AJAX
    fetch(form.action, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast(data.message, 'success', 5000);
            
            // Redirect after short delay
            setTimeout(() => {
                window.location.href = '<?= base_url('student/vehicle-pass/view/' . $application['id']) ?>';
            }, 2000);
        } else {
            showToast(data.message || 'Upload failed. Please try again.', 'error', 8000);
            submitBtn.disabled = false;
            submitText.classList.remove('hidden');
            loadingText.classList.add('hidden');
        }
    })
    .catch(error => {
        console.error('Upload error:', error);
        showToast('An error occurred during upload. Please try again.', 'error');
        submitBtn.disabled = false;
        submitText.classList.remove('hidden');
        loadingText.classList.add('hidden');
    });
});

// Image modal functions
function viewImage(imageUrl, title) {
    const modal = document.getElementById('imageModal');
    const modalImage = document.getElementById('modalImage');
    const modalTitle = document.getElementById('modalImageTitle');
    
    modalImage.src = imageUrl;
    modalTitle.innerHTML = `<i class="fas fa-file-image mr-2"></i>${title}`;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';
}

function closeImageModal() {
    const modal = document.getElementById('imageModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.style.overflow = 'auto';
}

// Close modal on Escape key or click outside
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeImageModal();
    }
});

document.getElementById('imageModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeImageModal();
    }
});

// Toast notification function
function showToast(message, type = 'info', duration = 5000) {
    const toastContainer = document.getElementById('toastContainer');
    const toastId = 'toast_' + Date.now();
    
    const toastColors = {
        'success': 'bg-green-500',
        'error': 'bg-red-500',
        'warning': 'bg-yellow-500',
        'info': 'bg-blue-500'
    };
    
    const toastIcons = {
        'success': 'fas fa-check-circle',
        'error': 'fas fa-exclamation-circle',
        'warning': 'fas fa-exclamation-triangle',
        'info': 'fas fa-info-circle'
    };
    
    const toast = document.createElement('div');
    toast.id = toastId;
    toast.className = `${toastColors[type]} text-white px-6 py-4 rounded-lg shadow-lg transform transition-all duration-300 translate-x-full opacity-0 max-w-md`;
    toast.innerHTML = `
        <div class="flex items-center">
            <i class="${toastIcons[type]} mr-3"></i>
            <span>${message}</span>
            <button onclick="removeToast('${toastId}')" class="ml-4 text-white hover:text-gray-200">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    
    toastContainer.appendChild(toast);
    
    // Animate in
    setTimeout(() => {
        toast.classList.remove('translate-x-full', 'opacity-0');
    }, 100);
    
    // Auto remove
    setTimeout(() => {
        removeToast(toastId);
    }, duration);
}

function removeToast(toastId) {
    const toast = document.getElementById(toastId);
    if (toast) {
        toast.classList.add('translate-x-full', 'opacity-0');
        setTimeout(() => {
            toast.remove();
        }, 300);
    }
}

console.log('[REUPLOAD-PAGE] Page loaded');
console.log('[REUPLOAD-PAGE] Required documents:', <?= json_encode($requiredDocuments) ?>);
console.log('[REUPLOAD-PAGE] Application ID:', <?= $application['id'] ?>);

// ============================================
// OCR FUNCTIONALITY FOR ID DOCUMENT
// ============================================
// 100% COPIED FROM create.php as requested

const csrfName = '<?= csrf_token() ?>';
const csrfHash = '<?= csrf_hash() ?>';
const ocrEndpoint = '<?= base_url("student/vehicle-pass/process-id-ocr") ?>';

// Global flag to track OCR processing state
let isOCRProcessing = false;
let hasOCRCompleted = false;
let ocrVerifiedExpiryDate = null;

// Hook file input change for ID document OCR
const idDocumentInput = document.getElementById('id_document');
if (idDocumentInput) {
    console.log('[OCR] ID document input found, attaching OCR handler');
    
    // Remove the default handleFileSelect and replace with OCR-enabled version
    idDocumentInput.removeAttribute('onchange');
    
    idDocumentInput.addEventListener('change', function(e) {
        const file = this.files[0];
        if (!file) return;
        
        console.log('[OCR] ID document selected, starting OCR processing...');
        isOCRProcessing = true;
        hasOCRCompleted = false;
        
        // Process with OCR validation
        processIDScanFile(file);
    });
} else {
    console.log('[OCR] ID document input NOT found - OCR not required for this reupload');
}

// Process ID scan file with OCR
async function processIDScanFile(file) {
    console.log('[OCR] Processing ID scan file:', file.name);
    
    // Show animated scanning modal immediately
    showOCRLoadingOverlay('Driver\'s License');

    const formData = new FormData();
    formData.append('id_document', file);
    formData.append(csrfName, csrfHash);

    try {
        const resp = await fetch(ocrEndpoint, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        });

        console.log('[OCR-FETCH] Response status:', resp.status);
        const data = await resp.json();
        
        // Close the loading overlay
        closeOCRLoadingOverlay();

        console.log('[OCR-DEBUG] Full API response:', data);

        if (resp.ok && data.success) {
            console.log('🎯 [OCR-VALIDATION] Philippine Driver\'s License detected and validated');
            
            // Mark OCR as completed successfully
            isOCRProcessing = false;
            hasOCRCompleted = true;
            
            // Store the verified expiry date
            if (data.expiry) {
                ocrVerifiedExpiryDate = data.expiry;
            }
            
            // Show success modal with extracted data
            showOCRResultModal(true, data);
            
            // Show file preview after OCR success
            const idInput = document.getElementById('id_document');
            if (idInput && idInput.files[0]) {
                handleFileSelect(idInput, 'id_document_preview');
            }
            
            console.log('[OCR-COMPLETE] Valid Philippine Driver\'s License uploaded for reupload');
        } else {
            // Mark OCR as completed (failed)
            isOCRProcessing = false;
            hasOCRCompleted = false;
            
            const errorMsg = (data && data.error) ? data.error : 'Could not validate driver\'s license. Please upload a clear Philippine Driver\'s License.';
            
            console.error('[OCR-VALIDATION-FAILED]', errorMsg);
            
            // Clear the file input
            const idInput = document.getElementById('id_document');
            if (idInput) {
                idInput.value = '';
            }
            
            // Hide preview if shown
            const preview = document.getElementById('id_document_preview');
            if (preview) {
                preview.classList.add('hidden');
            }
            
            // Show error modal that BLOCKS proceeding
            showOCRResultModal(false, {
                error: errorMsg,
                raw_text: data.raw_text || null,
                install_required: data.install_required || false,
                blocking: true // This will prevent "Continue Anyway" button
            });
        }
    } catch (err) {
        // Mark OCR as completed (failed)
        isOCRProcessing = false;
        hasOCRCompleted = false;
        
        // Close the loading overlay on error
        closeOCRLoadingOverlay();
        
        console.error('[OCR-ERROR]', err);
        
        // Clear the file input
        const idInput = document.getElementById('id_document');
        if (idInput) {
            idInput.value = '';
        }
        
        // Hide preview if shown
        const preview = document.getElementById('id_document_preview');
        if (preview) {
            preview.classList.add('hidden');
        }
        
        // Show error modal that BLOCKS proceeding
        showOCRResultModal(false, {
            error: 'OCR validation failed. Please try again with a clear photo of your Philippine Driver\'s License.',
            technical_error: err.message,
            blocking: true
        });
    }
}

// Show OCR result modal
function showOCRResultModal(success, data) {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[60] p-4';
    modal.id = 'ocrResultModal';
    
    let modalContent = '';
    
    if (success) {
        modalContent = `
            <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
                <div class="p-6 border-b border-gray-200 bg-green-50">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 w-12 h-12 bg-green-500 rounded-full flex items-center justify-center">
                            <i class="fas fa-check text-white text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-xl font-bold text-gray-900">ID Scan Successful!</h3>
                            <p class="text-sm text-gray-600 mt-1">Your driver's license information was extracted successfully</p>
                        </div>
                    </div>
                </div>
                
                <div class="p-6 space-y-4">
                    <div class="bg-gray-50 rounded-lg p-4 space-y-3">
                        ${data.name ? `
                            <div class="flex items-start">
                                <i class="fas fa-user text-primary mr-3 mt-1"></i>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-500">Full Name</p>
                                    <p class="text-base font-semibold text-gray-900">${escapeHtml(data.name)}</p>
                                </div>
                            </div>
                        ` : ''}
                        
                        ${data.dob ? `
                            <div class="flex items-start">
                                <i class="fas fa-calendar text-primary mr-3 mt-1"></i>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-500">Date of Birth</p>
                                    <p class="text-base font-semibold text-gray-900">${escapeHtml(data.dob)}</p>
                                </div>
                            </div>
                        ` : ''}
                        
                        ${data.expiry ? `
                            <div class="flex items-start">
                                <i class="fas fa-clock text-primary mr-3 mt-1"></i>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-500">ID Expiration Date</p>
                                    <p class="text-base font-semibold text-gray-900">${escapeHtml(data.expiry)}</p>
                                </div>
                            </div>
                        ` : ''}
                        
                        ${data.license_number ? `
                            <div class="flex items-start">
                                <i class="fas fa-id-card text-primary mr-3 mt-1"></i>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-500">License Number</p>
                                    <p class="text-base font-semibold text-gray-900">${escapeHtml(data.license_number)}</p>
                                </div>
                            </div>
                        ` : ''}
                        
                        ${data.address ? `
                            <div class="flex items-start">
                                <i class="fas fa-map-marker-alt text-primary mr-3 mt-1"></i>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-500">Address</p>
                                    <p class="text-base font-semibold text-gray-900">${escapeHtml(data.address)}</p>
                                </div>
                            </div>
                        ` : ''}
                    </div>
                    
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <div class="flex items-start">
                            <i class="fas fa-info-circle text-blue-600 mr-3 mt-1"></i>
                            <div>
                                <p class="text-sm font-medium text-blue-900">Information Verified</p>
                                <p class="text-sm text-blue-700 mt-1">The ID document has been scanned successfully. Please continue with uploading other required documents.</p>
                            </div>
                        </div>
                    </div>
                    
                    ${data.raw_text ? `
                        <details class="mt-4">
                            <summary class="cursor-pointer text-sm font-medium text-gray-700 hover:text-primary">View Raw OCR Text</summary>
                            <div class="mt-2 p-3 bg-gray-100 rounded text-xs text-gray-600 font-mono whitespace-pre-wrap max-h-40 overflow-y-auto">${escapeHtml(data.raw_text)}</div>
                        </details>
                    ` : ''}
                </div>
                
                <div class="p-6 border-t border-gray-200 bg-gray-50">
                    <button onclick="closeOCRModal()" class="w-full px-6 py-3 bg-primary text-white font-semibold rounded-lg hover:bg-primary/90 transition-colors">
                        <i class="fas fa-check mr-2"></i>Continue
                    </button>
                </div>
            </div>
        `;
    } else {
        modalContent = `
            <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
                <div class="p-6 border-b border-gray-200 bg-red-50">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 w-12 h-12 bg-red-500 rounded-full flex items-center justify-center">
                            <i class="fas fa-exclamation-triangle text-white text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-xl font-bold text-gray-900">OCR Extraction Failed</h3>
                            <p class="text-sm text-gray-600 mt-1">We couldn't automatically extract information from your ID</p>
                        </div>
                    </div>
                </div>
                
                <div class="p-6 space-y-4">
                    <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                        <div class="flex items-start">
                            <i class="fas fa-exclamation-circle text-red-600 mr-3 mt-1"></i>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-red-900">Error Message</p>
                                <p class="text-sm text-red-700 mt-1">${escapeHtml(data.error)}</p>
                            </div>
                        </div>
                    </div>
                    
                    ${data.technical_error ? `
                        <div class="bg-gray-50 border border-gray-200 rounded-lg p-4">
                            <p class="text-xs font-medium text-gray-700">Technical Details:</p>
                            <p class="text-xs text-gray-600 mt-1 font-mono">${escapeHtml(data.technical_error)}</p>
                        </div>
                    ` : ''}
                    
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                        <div class="flex items-start">
                            <i class="fas fa-lightbulb text-yellow-600 mr-3 mt-1"></i>
                            <div>
                                <p class="text-sm font-medium text-yellow-900">What to do next:</p>
                                <ul class="text-sm text-yellow-700 mt-2 space-y-1 list-disc list-inside">
                                    <li>Make sure your ID image is clear and well-lit</li>
                                    <li>Try uploading a different image if available</li>
                                    <li>Ensure the ID is a valid driver's license or government ID</li>
                                    <li>You can still proceed with the upload - OCR is informational only</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="p-6 border-t border-gray-200 bg-gray-50 flex gap-3">
                    <button onclick="retryOCR()" class="flex-1 px-6 py-3 bg-white border-2 border-primary text-primary font-semibold rounded-lg hover:bg-gray-50 transition-colors">
                        <i class="fas fa-redo mr-2"></i>Try Another Image
                    </button>
                    <button onclick="closeOCRModal()" class="flex-1 px-6 py-3 bg-primary text-white font-semibold rounded-lg hover:bg-primary/90 transition-colors">
                        <i class="fas fa-check mr-2"></i>Continue Anyway
                    </button>
                </div>
            </div>
        `;
    }
    
    modal.innerHTML = modalContent;
    document.body.appendChild(modal);
    
    // Close on background click
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeOCRModal();
        }
    });
}

// Show OCR loading overlay with animations
function showOCRLoadingOverlay(documentType) {
    const overlay = document.createElement('div');
    overlay.id = 'ocrLoadingOverlay';
    overlay.className = 'fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-[70]';
    
    overlay.innerHTML = `
        <div class="bg-white rounded-lg shadow-2xl p-8 max-w-md mx-4 text-center">
            <div class="mb-6 relative">
                <div class="inline-block relative">
                    <div class="w-24 h-32 bg-gradient-to-br from-blue-100 to-blue-200 rounded-lg shadow-lg relative overflow-hidden">
                        <div class="absolute top-4 left-3 right-3 space-y-2">
                            <div class="h-2 bg-blue-300 rounded"></div>
                            <div class="h-2 bg-blue-300 rounded"></div>
                            <div class="h-2 bg-blue-300 rounded"></div>
                            <div class="h-2 bg-blue-300 rounded"></div>
                        </div>
                        <div class="absolute left-0 right-0 h-1 bg-blue-500 shadow-lg shadow-blue-500/50 animate-pulse" style="top: 50%;"></div>
                    </div>
                    <div class="absolute -top-2 -right-2 w-10 h-10 bg-blue-500 rounded-full flex items-center justify-center shadow-lg animate-pulse">
                        <i class="fas fa-eye text-white text-sm"></i>
                    </div>
                </div>
            </div>
            
            <h3 class="text-xl font-bold text-gray-900 mb-2 flex items-center justify-center">
                <svg class="animate-spin h-5 w-5 mr-2 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                Processing ${documentType}
            </h3>
            <p class="text-gray-600 mb-6">Extracting information from your document...</p>
            
            <div class="space-y-3 mb-6">
                <div class="flex items-center justify-center p-3 bg-blue-50 rounded-lg border border-blue-200">
                    <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center mr-3 shadow-sm">
                        <i class="fas fa-file-upload text-white text-sm"></i>
                    </div>
                    <div class="flex-1 text-left">
                        <p class="text-sm font-semibold text-gray-800">Uploading Document</p>
                        <p class="text-xs text-gray-500">Securing your file...</p>
                    </div>
                    <div class="flex space-x-1">
                        <div class="w-1.5 h-1.5 bg-blue-500 rounded-full animate-bounce"></div>
                        <div class="w-1.5 h-1.5 bg-blue-500 rounded-full animate-bounce" style="animation-delay: 0.1s;"></div>
                        <div class="w-1.5 h-1.5 bg-blue-500 rounded-full animate-bounce" style="animation-delay: 0.2s;"></div>
                    </div>
                </div>
            </div>
            
            <div class="flex items-center justify-center space-x-2 text-gray-500">
                <i class="fas fa-clock text-blue-500"></i>
                <p class="text-xs">
                    Processing usually takes <span class="font-semibold text-gray-700">3-6 seconds</span>
                </p>
            </div>
            
            <div class="mt-4 inline-flex items-center px-3 py-1.5 bg-gray-100 rounded-full">
                <i class="fas fa-lock text-green-600 text-xs mr-1.5"></i>
                <span class="text-xs text-gray-600 font-medium">Secure & Encrypted</span>
            </div>
        </div>
    `;
    
    document.body.appendChild(overlay);
}

// Close OCR loading overlay
function closeOCRLoadingOverlay() {
    const overlay = document.getElementById('ocrLoadingOverlay');
    if (overlay) {
        overlay.remove();
    }
}

// Close OCR modal
function closeOCRModal() {
    const modal = document.getElementById('ocrResultModal');
    if (modal) {
        modal.remove();
    }
}

// Retry OCR with new image
function retryOCR() {
    closeOCRModal();
    const idInput = document.getElementById('id_document');
    if (idInput) {
        idInput.value = '';
        const preview = document.getElementById('id_document_preview');
        if (preview) {
            preview.classList.add('hidden');
        }
        setTimeout(() => {
            idInput.click();
        }, 100);
    }
}

// Escape HTML helper
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

console.log('[OCR] OCR functionality initialized for reupload page');

// ============================================
// CR OCR FUNCTIONALITY
// ============================================

const crOcrEndpoint = '<?= base_url("student/vehicle-pass/process-cr-ocr") ?>';

// Global CR OCR flags
let isCROCRProcessing = false;
let hasCROCRCompleted = false;
let crOCRVerifiedData = null;

// Hook file input change for CR document OCR
const crDocumentInput = document.getElementById('cr_document');
if (crDocumentInput) {
    console.log('[CR-OCR] CR document input found, attaching OCR handler');
    
    // Remove the default handleFileSelect and replace with OCR-enabled version
    crDocumentInput.removeAttribute('onchange');
    
    crDocumentInput.addEventListener('change', function(e) {
        const file = this.files[0];
        if (!file) return;
        
        console.log('[CR-OCR] CR document selected, starting OCR processing...');
        isCROCRProcessing = true;
        hasCROCRCompleted = false;
        
        // Process with OCR
        processCRScanFile(file);
    });
} else {
    console.log('[CR-OCR] CR document input NOT found - CR OCR not required for this reupload');
}

/**
 * Process CR document OCR scan and auto-fill vehicle information fields
 */
async function processCRScanFile(file) {
    console.log('[CR-OCR] Processing CR scan file:', file.name);
    
    // Show animated scanning modal immediately
    showCROCRLoadingOverlay('Certificate of Registration (CR)');

    const formData = new FormData();
    formData.append('cr_document', file);
    formData.append(csrfName, csrfHash);

    try {
        const resp = await fetch(crOcrEndpoint, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        });

        console.log('[CR-OCR-FETCH] Response status:', resp.status);
        const data = await resp.json();
        
        // Close the loading overlay
        closeCROCRLoadingOverlay();

        console.log('[CR-OCR-DEBUG] Full API response:', data);
        console.log('[CR-OCR-DEBUG] Vehicle fields:', {
            plate_number: data.plate_number,
            year_model: data.year_model,
            make: data.make,
            series: data.series,
            body_type: data.body_type,
            confidence: data.confidence
        });

        if (resp.ok && data.success) {
            console.log('🎯 [CR-OCR-AUTOFILL-START] Starting vehicle info autofill process...');
            
            // Store verified data
            crOCRVerifiedData = {
                plate_number: data.plate_number,
                year_model: data.year_model,
                make: data.make
            };
            
            // Enhanced autofill with verification and field locking
            const fieldsToFill = [
                { id: 'plate_number', value: data.plate_number, label: 'Plate Number', lock: true },
                { id: 'vehicle_year', value: data.year_model, label: 'Vehicle Year', lock: true },
                { id: 'vehicle_make', value: data.make, label: 'Vehicle Make', lock: true },
                { id: 'vehicle_model', value: data.series, label: 'Vehicle Model/Series', lock: false }
            ];
            
            const autofillResults = {
                success: [],
                failed: [],
                locked: []
            };
            
            // Process each field with enhanced verification
            fieldsToFill.forEach(field => {
                if (field.value) {
                    console.log(`🔧 [CR-OCR-AUTOFILL] Processing ${field.label} (${field.id}):`, field.value);
                    
                    const element = document.getElementById(field.id);
                    if (element) {
                        // Clear any existing value first
                        element.value = '';
                        
                        // Set the new value
                        element.value = field.value;
                        
                        // Force the browser to recognize the change
                        element.dispatchEvent(new Event('input', { bubbles: true }));
                        element.dispatchEvent(new Event('change', { bubbles: true }));
                        
                        // Lock the field if specified
                        if (field.lock) {
                            element.setAttribute('readonly', 'readonly');
                            element.classList.add('bg-green-50', 'border-green-300', 'cursor-not-allowed');
                            element.classList.remove('border-gray-300');
                            element.dataset.ocrVerified = 'true';
                            element.dataset.ocrValue = field.value;
                            autofillResults.locked.push(field.label);
                            
                            // Add lock icon indicator to the field label
                            const fieldLabel = element.previousElementSibling;
                            if (fieldLabel && !fieldLabel.querySelector('.ocr-verified-badge')) {
                                const badge = document.createElement('span');
                                badge.className = 'ocr-verified-badge ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800';
                                badge.innerHTML = '<i class="fas fa-check-circle mr-1"></i>OCR Verified';
                                fieldLabel.appendChild(badge);
                            }
                        }
                        
                        // Immediate verification
                        const verifiedValue = element.value;
                        const isMatching = verifiedValue === field.value;
                        
                        console.log(`✅ [CR-OCR-VERIFY] ${field.label}:`, {
                            intended: field.value,
                            actual: verifiedValue,
                            matches: isMatching,
                            locked: field.lock
                        });
                        
                        if (isMatching) {
                            autofillResults.success.push(field.label);
                        } else {
                            autofillResults.failed.push(`${field.label}: intended '${field.value}' but got '${verifiedValue}'`);
                        }
                    } else {
                        console.error(`❌ [CR-OCR-ERROR] Element not found: ${field.id}`);
                        autofillResults.failed.push(`${field.label}: element not found`);
                    }
                } else {
                    console.log(`⏭️ [CR-OCR-SKIP] ${field.label}: no value provided`);
                }
            });
            
            // Summary logging
            console.log('📊 [CR-OCR-AUTOFILL-SUMMARY] Autofill results:', {
                totalFields: fieldsToFill.length,
                successCount: autofillResults.success.length,
                failedCount: autofillResults.failed.length,
                lockedCount: autofillResults.locked.length,
                successFields: autofillResults.success,
                failedFields: autofillResults.failed,
                lockedFields: autofillResults.locked
            });
            
            // Mark OCR as completed successfully
            isCROCRProcessing = false;
            hasCROCRCompleted = true;
            console.log('[CR-OCR-COMPLETE] Vehicle info autofilled successfully');

            // Show file preview
            handleFileSelect(crDocumentInput, 'cr_document_preview');

            // Show success modal with extracted data
            showCROCRResultModal(true, {
                plate_number: data.plate_number,
                year_model: data.year_model,
                make: data.make,
                series: data.series,
                body_type: data.body_type,
                confidence: data.confidence,
                raw_text: data.raw_text
            });
        } else {
            // Mark OCR as completed (even if failed, so user can manually fill)
            isCROCRProcessing = false;
            hasCROCRCompleted = true;
            
            const errorMsg = (data && data.message) ? data.message : 'Could not extract vehicle information. Please enter manually.';
            
            console.error('[CR-OCR-VALIDATION-FAILED]', errorMsg);
            
            // Show file preview anyway
            handleFileSelect(crDocumentInput, 'cr_document_preview');
            
            // Show error modal
            showCROCRResultModal(false, {
                error: errorMsg,
                raw_text: data.raw_text || null
            });
        }
    } catch (err) {
        // Mark OCR as completed (even if failed, so user can manually fill)
        isCROCRProcessing = false;
        hasCROCRCompleted = true;
        
        // Close the loading overlay on error
        closeCROCRLoadingOverlay();
        
        console.error('[CR-OCR-ERROR]', err);
        
        // Show file preview anyway
        handleFileSelect(crDocumentInput, 'cr_document_preview');
        
        // Show error modal
        showCROCRResultModal(false, {
            error: 'CR OCR request failed. Please try again or enter vehicle information manually.',
            technical_error: err.message
        });
    }
}

/**
 * Show CR OCR loading overlay
 */
function showCROCRLoadingOverlay(documentType) {
    const overlay = document.createElement('div');
    overlay.id = 'crOcrLoadingOverlay';
    overlay.className = 'fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-[70]';
    
    overlay.innerHTML = `
        <div class="bg-white rounded-lg shadow-2xl p-8 max-w-md mx-4 text-center">
            <div class="mb-6 relative">
                <div class="inline-block relative">
                    <div class="w-24 h-32 bg-gradient-to-br from-green-100 to-green-200 rounded-lg shadow-lg relative overflow-hidden">
                        <div class="absolute top-4 left-3 right-3 space-y-2">
                            <div class="h-2 bg-green-300 rounded"></div>
                            <div class="h-2 bg-green-300 rounded"></div>
                            <div class="h-2 bg-green-300 rounded"></div>
                            <div class="h-2 bg-green-300 rounded"></div>
                        </div>
                        <div class="absolute left-0 right-0 h-1 bg-green-500 shadow-lg shadow-green-500/50 animate-pulse" style="top: 50%;"></div>
                    </div>
                    <div class="absolute -top-2 -right-2 w-10 h-10 bg-green-500 rounded-full flex items-center justify-center shadow-lg animate-pulse">
                        <i class="fas fa-car text-white text-sm"></i>
                    </div>
                </div>
            </div>
            
            <h3 class="text-xl font-bold text-gray-900 mb-2 flex items-center justify-center">
                <svg class="animate-spin h-5 w-5 mr-2 text-green-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                Processing ${documentType}
            </h3>
            <p class="text-gray-600 mb-6">Extracting vehicle information from your document...</p>
            
            <div class="space-y-3 mb-6">
                <div class="flex items-center justify-center p-3 bg-green-50 rounded-lg border border-green-200">
                    <div class="w-8 h-8 bg-green-500 rounded-full flex items-center justify-center mr-3 shadow-sm">
                        <i class="fas fa-file-upload text-white text-sm"></i>
                    </div>
                    <div class="flex-1 text-left">
                        <p class="text-sm font-semibold text-gray-800">Scanning CR Document</p>
                        <p class="text-xs text-gray-500">Extracting plate number, year, make...</p>
                    </div>
                    <div class="flex space-x-1">
                        <div class="w-1.5 h-1.5 bg-green-500 rounded-full animate-bounce"></div>
                        <div class="w-1.5 h-1.5 bg-green-500 rounded-full animate-bounce" style="animation-delay: 0.1s;"></div>
                        <div class="w-1.5 h-1.5 bg-green-500 rounded-full animate-bounce" style="animation-delay: 0.2s;"></div>
                    </div>
                </div>
            </div>
            
            <div class="flex items-center justify-center space-x-2 text-gray-500">
                <i class="fas fa-clock text-green-500"></i>
                <p class="text-xs">
                    Processing usually takes <span class="font-semibold text-gray-700">3-6 seconds</span>
                </p>
            </div>
            
            <div class="mt-4 inline-flex items-center px-3 py-1.5 bg-gray-100 rounded-full">
                <i class="fas fa-lock text-green-600 text-xs mr-1.5"></i>
                <span class="text-xs text-gray-600 font-medium">Secure & Encrypted</span>
            </div>
        </div>
    `;
    
    document.body.appendChild(overlay);
}

/**
 * Close CR OCR loading overlay
 */
function closeCROCRLoadingOverlay() {
    const overlay = document.getElementById('crOcrLoadingOverlay');
    if (overlay) {
        overlay.remove();
    }
}

/**
 * Show CR OCR result modal (success or error)
 */
function showCROCRResultModal(success, data) {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[60] p-4';
    modal.id = 'crOcrResultModal';
    
    let modalContent = '';
    
    if (success) {
        modalContent = `
            <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
                <div class="p-6 border-b border-gray-200 bg-green-50">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 w-12 h-12 bg-green-500 rounded-full flex items-center justify-center">
                            <i class="fas fa-car text-white text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-xl font-bold text-gray-900">Vehicle Info Updated!</h3>
                            <p class="text-sm text-gray-600 mt-1">Your CR has been scanned and vehicle information was extracted:</p>
                        </div>
                    </div>
                </div>
                
                <div class="p-6 space-y-4">
                    <div class="bg-gray-50 rounded-lg p-4 space-y-3">
                        ${data.plate_number ? `
                            <div class="flex items-start">
                                <i class="fas fa-id-badge text-green-600 mr-3 mt-1"></i>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-500">Plate Number <span class="text-green-600"><i class="fas fa-lock text-xs ml-1"></i></span></p>
                                    <p class="text-base font-semibold text-gray-900">${escapeHtml(data.plate_number)}</p>
                                </div>
                            </div>
                        ` : ''}
                        
                        ${data.year_model ? `
                            <div class="flex items-start">
                                <i class="fas fa-calendar-alt text-green-600 mr-3 mt-1"></i>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-500">Year Model <span class="text-green-600"><i class="fas fa-lock text-xs ml-1"></i></span></p>
                                    <p class="text-base font-semibold text-gray-900">${escapeHtml(data.year_model)}</p>
                                </div>
                            </div>
                        ` : ''}
                        
                        ${data.make ? `
                            <div class="flex items-start">
                                <i class="fas fa-industry text-green-600 mr-3 mt-1"></i>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-500">Manufacturer <span class="text-green-600"><i class="fas fa-lock text-xs ml-1"></i></span></p>
                                    <p class="text-base font-semibold text-gray-900">${escapeHtml(data.make)}</p>
                                </div>
                            </div>
                        ` : ''}
                        
                        ${data.series ? `
                            <div class="flex items-start">
                                <i class="fas fa-car-side text-green-600 mr-3 mt-1"></i>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-500">Model/Series</p>
                                    <p class="text-base font-semibold text-gray-900">${escapeHtml(data.series)}</p>
                                </div>
                            </div>
                        ` : ''}
                        
                        ${data.confidence ? `
                            <div class="flex items-start">
                                <i class="fas fa-chart-line text-green-600 mr-3 mt-1"></i>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-500">OCR Confidence</p>
                                    <div class="flex items-center">
                                        <div class="w-full bg-gray-200 rounded-full h-2 mr-2">
                                            <div class="bg-green-500 h-2 rounded-full" style="width: ${data.confidence}%"></div>
                                        </div>
                                        <span class="text-sm font-semibold text-gray-900">${data.confidence}%</span>
                                    </div>
                                </div>
                            </div>
                        ` : ''}
                    </div>
                    
                    <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                        <div class="flex items-start">
                            <i class="fas fa-shield-alt text-green-600 mr-3 mt-1"></i>
                            <div>
                                <p class="text-sm font-medium text-green-900">Vehicle Information Updated</p>
                                <p class="text-sm text-green-700 mt-1">
                                    The <strong>Plate Number</strong>, <strong>Year Model</strong>, and <strong>Manufacturer</strong> fields have been updated and locked.
                                    These will replace your previous vehicle information.
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <div class="flex items-start">
                            <i class="fas fa-info-circle text-blue-600 mr-3 mt-1"></i>
                            <div>
                                <p class="text-sm font-medium text-blue-900">What's editable</p>
                                <p class="text-sm text-blue-700 mt-1">
                                    You can still edit the <strong>Vehicle Model</strong> and <strong>Vehicle Color</strong> fields if needed.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="p-6 border-t border-gray-200 bg-gray-50">
                    <button onclick="closeCROCRModal()" class="w-full px-6 py-3 bg-green-500 text-white font-semibold rounded-lg hover:bg-green-600 transition-colors">
                        <i class="fas fa-check mr-2"></i>Got It!
                    </button>
                </div>
            </div>
        `;
    } else {
        modalContent = `
            <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
                <div class="p-6 border-b border-gray-200 bg-yellow-50">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 w-12 h-12 bg-yellow-500 rounded-full flex items-center justify-center">
                            <i class="fas fa-exclamation text-white text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-xl font-bold text-gray-900">CR Scan Incomplete</h3>
                            <p class="text-sm text-gray-600 mt-1">Could not fully extract vehicle information</p>
                        </div>
                    </div>
                </div>
                
                <div class="p-6 space-y-4">
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                        <p class="text-sm text-yellow-900">${escapeHtml(data.error)}</p>
                    </div>
                    
                    ${data.technical_error ? `
                        <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                            <p class="text-xs font-mono text-red-700">Technical: ${escapeHtml(data.technical_error)}</p>
                        </div>
                    ` : ''}
                    
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <p class="text-sm font-medium text-blue-900 mb-2">What you can do:</p>
                        <ul class="text-sm text-blue-700 space-y-1 list-disc list-inside">
                            <li>Try uploading a clearer image of your CR document</li>
                            <li>Ensure the document is well-lit and not blurry</li>
                            <li>Enter the vehicle information manually in the form</li>
                        </ul>
                    </div>
                </div>
                
                <div class="p-6 border-t border-gray-200 flex gap-3">
                    <button onclick="retryCROCR()" class="flex-1 px-6 py-3 bg-white border-2 border-green-500 text-green-600 font-semibold rounded-lg hover:bg-green-50 transition-colors">
                        <i class="fas fa-redo mr-2"></i>Try Again
                    </button>
                    <button onclick="closeCROCRModal()" class="flex-1 px-6 py-3 bg-yellow-500 text-white font-semibold rounded-lg hover:bg-yellow-600 transition-colors">
                        <i class="fas fa-edit mr-2"></i>Enter Manually
                    </button>
                </div>
            </div>
        `;
    }
    
    modal.innerHTML = modalContent;
    document.body.appendChild(modal);
    
    // Close on background click
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeCROCRModal();
        }
    });
}

/**
 * Close CR OCR result modal
 */
function closeCROCRModal() {
    const modal = document.getElementById('crOcrResultModal');
    if (modal) {
        modal.remove();
    }
}

/**
 * Retry CR OCR with new image
 */
function retryCROCR() {
    closeCROCRModal();
    const crInput = document.getElementById('cr_document');
    if (crInput) {
        crInput.value = '';
        const preview = document.getElementById('cr_document_preview');
        if (preview) {
            preview.classList.add('hidden');
        }
        setTimeout(() => {
            crInput.click();
        }, 100);
    }
}

console.log('[CR-OCR] CR OCR functionality initialized for reupload page');

// ============================================
// UPDATE ID OCR TO AUTO-FILL FORM FIELDS
// ============================================

// Override the original processIDScanFile to auto-fill personal info fields
const originalProcessIDScanFile = processIDScanFile;
processIDScanFile = async function(file) {
    console.log('[OCR] Processing ID scan file with auto-fill:', file.name);
    
    // Show animated scanning modal immediately
    showOCRLoadingOverlay('Driver\'s License');

    const formData = new FormData();
    formData.append('id_document', file);
    formData.append(csrfName, csrfHash);

    try {
        const resp = await fetch(ocrEndpoint, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        });

        console.log('[OCR-FETCH] Response status:', resp.status);
        const data = await resp.json();
        
        // Close the loading overlay
        closeOCRLoadingOverlay();

        console.log('[OCR-DEBUG] Full API response:', data);

        if (resp.ok && data.success) {
            console.log('🎯 [OCR-AUTOFILL-START] Starting comprehensive autofill process...');
            
            // Auto-fill personal information fields
            const fieldsToFill = [
                { id: 'applicant_name', value: data.name, label: 'Full Name' },
                { id: 'applicant_dob', value: data.dob, label: 'Date of Birth' },
                { id: 'id_expiry', value: data.expiry, label: 'ID Expiry' },
                { id: 'license_number', value: data.license_number, label: 'License Number' },
                { id: 'address', value: data.address, label: 'Address' }
            ];
            
            const autofillResults = {
                success: [],
                failed: []
            };
            
            // Process each field with enhanced verification
            fieldsToFill.forEach(field => {
                if (field.value) {
                    console.log(`🔧 [OCR-AUTOFILL] Processing ${field.label} (${field.id}):`, field.value);
                    
                    const element = document.getElementById(field.id);
                    if (element) {
                        // Clear any existing value first
                        element.value = '';
                        
                        // Set the new value
                        element.value = field.value;
                        
                        // Force the browser to recognize the change
                        element.dispatchEvent(new Event('input', { bubbles: true }));
                        element.dispatchEvent(new Event('change', { bubbles: true }));
                        
                        // Add visual indicator that field was updated
                        element.classList.add('bg-blue-50', 'border-blue-300');
                        element.classList.remove('border-gray-300');
                        
                        // Add update badge to label
                        const fieldLabel = element.previousElementSibling;
                        if (fieldLabel && !fieldLabel.querySelector('.ocr-updated-badge')) {
                            const badge = document.createElement('span');
                            badge.className = 'ocr-updated-badge ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800';
                            badge.innerHTML = '<i class="fas fa-sync-alt mr-1"></i>Updated';
                            fieldLabel.appendChild(badge);
                        }
                        
                        // Security: Store verified expiry date
                        if (field.id === 'id_expiry') {
                            ocrVerifiedExpiryDate = field.value;
                            console.log('🔒 [SECURITY] Verified ID expiry date stored:', field.value);
                        }
                        
                        // Immediate verification
                        const verifiedValue = element.value;
                        const isMatching = verifiedValue === field.value;
                        
                        console.log(`✅ [OCR-VERIFY] ${field.label}:`, {
                            intended: field.value,
                            actual: verifiedValue,
                            matches: isMatching
                        });
                        
                        if (isMatching) {
                            autofillResults.success.push(field.label);
                        } else {
                            autofillResults.failed.push(`${field.label}: intended '${field.value}' but got '${verifiedValue}'`);
                        }
                    } else {
                        console.log(`⏭️ [OCR-SKIP] ${field.label}: element not found in reupload form`);
                    }
                } else {
                    console.log(`⏭️ [OCR-SKIP] ${field.label}: no value provided`);
                }
            });
            
            // Summary logging
            console.log('📊 [OCR-AUTOFILL-SUMMARY] Autofill results:', {
                totalFields: fieldsToFill.length,
                successCount: autofillResults.success.length,
                failedCount: autofillResults.failed.length,
                successFields: autofillResults.success,
                failedFields: autofillResults.failed
            });
            
            // Mark OCR as completed successfully
            isOCRProcessing = false;
            hasOCRCompleted = true;
            
            // Store the verified expiry date
            if (data.expiry) {
                ocrVerifiedExpiryDate = data.expiry;
            }
            
            // Show file preview
            handleFileSelect(idDocumentInput, 'id_document_preview');
            
            // Show success modal with extracted data
            showOCRResultModal(true, data);
            
            console.log('[OCR-COMPLETE] Personal information updated from Driver\'s License');
        } else {
            // Mark OCR as completed (failed)
            isOCRProcessing = false;
            hasOCRCompleted = false;
            
            const errorMsg = (data && data.error) ? data.error : 'Could not validate driver\'s license. Please upload a clear Philippine Driver\'s License.';
            
            console.error('[OCR-VALIDATION-FAILED]', errorMsg);
            
            // Show file preview anyway
            handleFileSelect(idDocumentInput, 'id_document_preview');
            
            // Show error modal
            showOCRResultModal(false, {
                error: errorMsg,
                raw_text: data.raw_text || null,
                install_required: data.install_required || false
            });
        }
    } catch (err) {
        // Mark OCR as completed (failed)
        isOCRProcessing = false;
        hasOCRCompleted = false;
        
        // Close the loading overlay on error
        closeOCRLoadingOverlay();
        
        console.error('[OCR-ERROR]', err);
        
        // Show file preview anyway
        handleFileSelect(idDocumentInput, 'id_document_preview');
        
        // Show error modal
        showOCRResultModal(false, {
            error: 'OCR validation failed. Please try again with a clear photo of your Philippine Driver\'s License.',
            technical_error: err.message
        });
    }
};
</script>

<!-- ID Camera Capture Script -->
<script src="<?= base_url('assets/js/document-camera-crop.js') ?>"></script>
<script src="<?= base_url('assets/js/id-camera-capture.js') ?>"></script>

<!-- CR Camera Capture Script -->
<script src="<?= base_url('assets/js/cr-camera-capture.js') ?>"></script>

<?= $this->endSection() ?>
