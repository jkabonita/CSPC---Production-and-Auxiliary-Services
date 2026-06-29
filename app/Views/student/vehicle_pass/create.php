<?= $this->extend('layouts/student/main_layout') ?>

<?= $this->section('title') ?>Apply for Vehicle Pass - PRODAXSYS<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center mb-4">
            <a href="<?= base_url('student/vehicle-pass') ?>" 
               class="mr-4 p-2 bg-gray-2 text-black hover:bg-stroke rounded-lg transition-colors duration-200">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-title-lg font-bold text-black mb-1">
                    <i class="fas fa-plus-circle text-primary mr-3"></i>Apply for Vehicle Pass
                </h1>
                <p class="text-bodydark">Submit your vehicle pass application for CSPC campus access.</p>
            </div>
        </div>
    </div>

    <!-- Alert Messages -->
    <?php if (session()->getFlashdata('error')): ?>
        <div class="mb-6 p-4 bg-meta-1 text-white rounded-lg shadow-card">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle mr-3"></i>
                <span><?= esc(session()->getFlashdata('error')) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('errors')): ?>
        <div class="mb-6 p-4 bg-meta-1 text-white rounded-lg shadow-card">
            <div class="flex items-start">
                <i class="fas fa-exclamation-triangle mr-3 mt-1"></i>
                <div>
                    <p class="font-semibold mb-2">Please correct the following errors:</p>
                    <ul class="list-disc list-inside space-y-1">
                        <?php foreach (session()->getFlashdata('errors') as $error): ?>
                            <li><?= esc($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Application Form -->
    <form id="vehicle-pass-form" action="<?= base_url('student/vehicle-pass/store') ?>" method="POST" enctype="multipart/form-data" class="space-y-6">
        <?= csrf_field() ?>
        
        <!-- Document Upload -->
        <div class="bg-white rounded-lg shadow-card border border-stroke">
            <div class="p-6 border-b border-stroke">
                <h2 class="text-title-sm font-semibold text-black">
                    <i class="fas fa-upload text-primary mr-2"></i>Document Upload
                </h2>
                <p class="text-sm text-bodydark mt-1">Upload clear, readable copies of the required documents.</p>
                <div class="mt-3 p-3 bg-yellow-50 border border-yellow-200 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-triangle text-yellow-600 mr-2"></i>
                        <p class="text-sm font-medium text-yellow-800">All 4 documents are required before you can submit your application.</p>
                    </div>
                </div>
            </div>
            <div class="p-6">
                <div class="grid md:grid-cols-2 gap-6">
                    <!-- OR Document -->
                    <div>
                        <label for="or_document" class="block text-sm font-medium text-black mb-2">
                            Official Receipt (OR) <span class="text-meta-1">*</span>
                        </label>
                        <div class="file-upload-wrapper">
                            <input type="file" name="or_document" id="or_document" required 
                                   accept=".jpg,.jpeg,.png,.pdf"
                                   class="file-input">
                            <div class="file-upload-display" onclick="document.getElementById('or_document').click()">
                                <i class="fas fa-cloud-upload-alt text-2xl text-bodydark2 mb-2"></i>
                                <p class="text-sm font-medium text-black">Click to upload OR</p>
                                <p class="text-xs text-bodydark">JPG, PNG, PDF <br>(Max 5MB)</p>
                            </div>
                            <div class="file-preview" id="or_document_preview"></div>
                        </div>
                    </div>

                    <!-- CR Document -->
                    <div>
                        <label for="cr_document" class="block text-sm font-medium text-black mb-2">
                            Certificate of Registration (CR) <span class="text-meta-1">*</span>
                        </label>
                        <div class="file-upload-wrapper">
                            <input type="file" name="cr_document" id="cr_document" required 
                                   accept=".jpg,.jpeg,.png,.pdf"
                                   class="file-input">
                            <div class="file-upload-display" onclick="document.getElementById('cr_document').click()">
                                <i class="fas fa-cloud-upload-alt text-2xl text-bodydark2 mb-2"></i>
                                <p class="text-sm font-medium text-black">Click to upload CR</p>
                                <p class="text-xs text-bodydark">JPG, PNG, PDF (Max 5MB)</p>
                            </div>
                            <div class="file-preview" id="cr_document_preview"></div>
                        </div>
                    </div>

                    <!-- ID Document -->
                    <div>
                        <label for="id_document" class="block text-sm font-medium text-black mb-2">
                            Driver's License <span class="text-meta-1">*</span>
                        </label>
                        <div class="file-upload-wrapper">
                            <input type="file" name="id_document" id="id_document" required 
                                   accept=".jpg,.jpeg,.png,.pdf"
                                   class="file-input">
                            <div class="file-upload-display" onclick="document.getElementById('id_document').click()">
                                <i class="fas fa-cloud-upload-alt text-2xl text-bodydark2 mb-2"></i>
                                <p class="text-sm font-medium text-black">Click to upload Driver's License</p>
                                <p class="text-xs text-bodydark">JPG, PNG, PDF (Max 5MB)</p>
                            </div>
                            <div class="file-preview" id="id_document_preview"></div>
                        </div>
                    </div>

                    <!-- Student ID Scan -->
                    <div>
                        <label for="student_id_scan" class="block text-sm font-medium text-black mb-2">
                            Valid ID <span class="text-meta-1">*</span>
                        </label>
                        <div class="file-upload-wrapper">
                            <input type="file" name="student_id_scan" id="student_id_scan" required 
                                   accept=".jpg,.jpeg,.png"
                                   class="file-input">
                            <div class="file-upload-display" onclick="document.getElementById('student_id_scan').click()">
                                <i class="fas fa-id-card text-2xl text-bodydark2 mb-2"></i>
                                <p class="text-sm font-medium text-black">Click to upload Valid ID</p>
                                <p class="text-xs text-bodydark">JPG, PNG only (Max 3MB)</p>
                            </div>
                            <div class="file-preview" id="student_id_scan_preview"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Personal Information -->
        <div class="bg-white rounded-lg shadow-card border border-stroke">
            <div class="p-6 border-b border-stroke">
                <div class="flex items-center justify-between">
                    <h2 class="text-title-sm font-semibold text-black">
                        <i class="fas fa-user text-primary mr-2"></i>Personal Information
                    </h2>
                    <button type="button" id="editPersonalInfoBtn" onclick="showEditWarningModal('personal')" 
                            class="px-2.5 py-1.5 bg-red-500 text-white text-xs font-medium rounded hover:bg-red-600 transition-colors flex items-center">
                        <i class="fas fa-edit mr-1"></i>Edit
                    </button>
                </div>
                <div class="mt-3 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                        <p class="text-sm font-medium text-blue-800">All personal information fields are required. OCR will auto-fill when you upload your ID.</p>
                    </div>
                </div>
                <div id="editWarningBanner" class="hidden mt-3 p-3 bg-yellow-50 border-2 border-yellow-400 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-triangle text-yellow-600 mr-2"></i>
                        <p class="text-sm font-medium text-yellow-800">⚠️ Manual editing mode is active. Changes may result in inaccurate information.</p>
                    </div>
                </div>
            </div>
            <div class="p-6">
                <div class="grid md:grid-cols-2 gap-6">
                    <div>
                        <label for="applicant_type" class="block text-sm font-medium text-black mb-2">
                            Applicant Type <span class="text-meta-1">*</span>
                        </label>
                        
                        <?php 
                        $applicantType = $applicantType ?? 'student'; // Default fallback
                        $displayValue = ucfirst(str_replace('-', ' ', $applicantType)); // Convert hyphenated to readable
                        ?>
                        
                        <!-- Auto-determined applicant type display -->
                        <div class="w-full px-4 py-3 border border-stroke rounded-lg bg-gray-2">
                            <div class="flex items-center justify-between">
                                <div>
                                    <span class="font-medium text-black"><?= $displayValue ?></span>
                                    <p class="text-xs text-bodydark mt-1">
                                        Auto-determined from your email: <?= esc($studentEmail ?? 'Unknown') ?>
                                    </p>
                                </div>
                                <div class="text-green-600">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Hidden input for form submission -->
                        <input type="hidden" name="applicant_type" value="<?= esc($applicantType) ?>">

                        <!-- Autofillable fields populated via OCR -->
                        <div class="mt-4">
                            <label for="applicant_name" class="block text-sm font-medium text-black mb-2">
                                Full Name <span class="text-meta-1">*</span>
                                <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">
                                    <i class="fas fa-lock mr-1 text-xs"></i>Auto-filled from ID
                                </span>
                            </label>
                            <div class="relative">
                                <input type="text" name="applicant_name" id="applicant_name" required readonly
                                       value="<?= esc(old('applicant_name', session()->get('student_name') ?? '')) ?>" 
                                       placeholder="Full name (will be auto-filled from your ID)"
                                       class="w-full px-4 py-3 border-2 border-blue-300 rounded-lg bg-blue-50 cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent"
                                       title="This field is automatically filled from your ID scan and cannot be edited manually"
                                       data-original-value=""
                                       data-secure-field="true"
                                       onfocus="this.blur();"
                                       onkeydown="return false;"
                                       onpaste="return false;"
                                       oncopy="return false;"
                                       oncut="return false;"
                                       ondrop="return false;">
                                <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                    <i class="fas fa-lock text-blue-500"></i>
                                </div>
                                <!-- Hidden field to store the OCR-verified name -->
                                <input type="hidden" name="applicant_name_verified" id="applicant_name_verified" value="">
                            </div>
                        </div>
                        <div class="mt-4">
                            <label for="applicant_dob" class="block text-sm font-medium text-black mb-2">
                                Date of Birth <span class="text-meta-1">*</span>
                                <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">
                                    <i class="fas fa-lock mr-1 text-xs"></i>Auto-filled from ID
                                </span>
                            </label>
                            <div class="relative">
                                <input type="date" name="applicant_dob" id="applicant_dob" required readonly
                                       value="<?= esc(old('applicant_dob', '')) ?>"
                                       class="w-full px-4 py-3 border-2 border-blue-300 rounded-lg bg-blue-50 cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent"
                                       title="This field is automatically filled from your ID scan and cannot be edited manually"
                                       data-original-value=""
                                       data-secure-field="true"
                                       onfocus="this.blur();"
                                       onkeydown="return false;"
                                       onpaste="return false;"
                                       oncopy="return false;"
                                       oncut="return false;"
                                       ondrop="return false;">
                                <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                    <i class="fas fa-lock text-blue-500"></i>
                                </div>
                                <!-- Hidden field to store the OCR-verified DOB -->
                                <input type="hidden" name="applicant_dob_verified" id="applicant_dob_verified" value="">
                            </div>
                        </div>
                        <div class="mt-4">
                            <label for="id_expiry" class="block text-sm font-medium text-black mb-2">
                                ID Expiration Date <span class="text-meta-1">*</span>
                                <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">
                                    <i class="fas fa-lock mr-1 text-xs"></i>Auto-filled from ID
                                </span>
                            </label>
                            <div class="relative">
                                <input type="date" name="id_expiry" id="id_expiry" required readonly
                                       value="<?= esc(old('id_expiry', '')) ?>"
                                       class="w-full px-4 py-3 border-2 border-blue-300 rounded-lg bg-blue-50 cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent"
                                       title="This field is automatically filled from your ID scan and cannot be edited manually"
                                       data-original-value=""
                                       onfocus="this.blur();"
                                       onkeydown="return false;"
                                       onpaste="return false;"
                                       oncopy="return false;"
                                       oncut="return false;"
                                       ondrop="return false;">
                                <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                    <i class="fas fa-lock text-blue-500"></i>
                                </div>
                                <!-- Hidden field to store the OCR-verified expiry date -->
                                <input type="hidden" name="id_expiry_verified" id="id_expiry_verified" value="">
                            </div>
                            <p class="mt-1 text-xs text-blue-700 bg-blue-50 px-3 py-2 rounded border border-blue-200">
                                <i class="fas fa-info-circle mr-1"></i>
                                <strong>Locked Field:</strong> This expiration date is automatically extracted from your ID document via OCR. 
                                This is used to verify your driver's license validity. If incorrect, please re-upload your ID document.
                            </p>
                        </div>
                        <div class="mt-4">
                            <label for="license_number" class="block text-sm font-medium text-black mb-2">
                                License / ID Number <span class="text-meta-1">*</span>
                                <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">
                                    <i class="fas fa-lock mr-1 text-xs"></i>Auto-filled from ID
                                </span>
                            </label>
                            <div class="relative">
                                <input type="text" name="license_number" id="license_number" required readonly
                                       value="<?= esc(old('license_number', '')) ?>"
                                       placeholder="e.g., DL12345678"
                                       class="w-full px-4 py-3 border-2 border-blue-300 rounded-lg bg-blue-50 cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent"
                                       title="This field is automatically filled from your ID scan and cannot be edited manually"
                                       data-original-value=""
                                       data-secure-field="true"
                                       onfocus="this.blur();"
                                       onkeydown="return false;"
                                       onpaste="return false;"
                                       oncopy="return false;"
                                       oncut="return false;"
                                       ondrop="return false;">
                                <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                    <i class="fas fa-lock text-blue-500"></i>
                                </div>
                                <!-- Hidden field to store the OCR-verified license number -->
                                <input type="hidden" name="license_number_verified" id="license_number_verified" value="">
                            </div>
                        </div>
                    </div>
                    
                    <div>
                        <label for="address" class="block text-sm font-medium text-black mb-2">
                            Address <span class="text-meta-1">*</span>
                            <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">
                                <i class="fas fa-lock mr-1 text-xs"></i>Auto-filled from ID
                            </span>
                        </label>
                        <div class="relative">
                            <textarea name="address" id="address" rows="3" required readonly
                                      placeholder="Full address (will be auto-filled from your driver's license)"
                                      class="w-full px-4 py-3 border-2 border-blue-300 rounded-lg bg-blue-50 cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent"
                                      title="This field is automatically filled from your ID scan and cannot be edited manually"
                                      data-original-value=""
                                      data-secure-field="true"
                                      onfocus="this.blur();"
                                      onkeydown="return false;"
                                      onpaste="return false;"
                                      oncopy="return false;"
                                      oncut="return false;"
                                      ondrop="return false;"><?= esc(old('address', '')) ?></textarea>
                            <div class="absolute top-3 right-0 flex items-center pr-3 pointer-events-none">
                                <i class="fas fa-lock text-blue-500"></i>
                            </div>
                            <!-- Hidden field to store the OCR-verified address -->
                            <input type="hidden" name="address_verified" id="address_verified" value="">
                        </div>
                        <p class="mt-1 text-xs text-blue-700 bg-blue-50 px-3 py-2 rounded border border-blue-200">
                            <i class="fas fa-info-circle mr-1"></i>
                            <strong>Locked Field:</strong> This address is automatically extracted from your ID document via OCR. 
                            If incorrect, please re-upload your ID document.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Vehicle Information -->
        <div class="bg-white rounded-lg shadow-card border border-stroke">
            <div class="p-6 border-b border-stroke">
                <h2 class="text-title-sm font-semibold text-black">
                    <i class="fas fa-car text-primary mr-2"></i>Vehicle Information
                </h2>
            </div>
            <div class="p-6">
                <div class="grid md:grid-cols-2 gap-6">
                    <!-- Vehicle Type Selection -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-black mb-3">
                            Vehicle Type <span class="text-meta-1">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-4">
                            <!-- Motorcycle Option -->
                            <label class="relative cursor-pointer">
                                <input type="radio" name="vehicle_type" value="motorcycle" required
                                       class="peer sr-only" <?= old('vehicle_type', 'motorcycle') === 'motorcycle' ? 'checked' : '' ?>>
                                <div class="flex items-center justify-center p-4 border-2 border-stroke rounded-lg peer-checked:border-primary peer-checked:bg-primary/5 hover:border-primary/50 transition-all duration-200">
                                    <div class="text-center">
                                        <i class="fas fa-motorcycle text-3xl mb-2 peer-checked:text-primary text-bodydark2"></i>
                                        <p class="font-medium text-black">Motorcycle</p>
                                        <p class="text-xs text-bodydark mt-1">2-wheel vehicle</p>
                                    </div>
                                </div>
                                <div class="absolute top-2 right-2 hidden peer-checked:block">
                                    <i class="fas fa-check-circle text-primary"></i>
                                </div>
                            </label>
                            
                            <!-- 4-Wheel Vehicle Option -->
                            <label class="relative cursor-pointer">
                                <input type="radio" name="vehicle_type" value="4_wheel" required
                                       class="peer sr-only" <?= old('vehicle_type') === '4_wheel' ? 'checked' : '' ?>>
                                <div class="flex items-center justify-center p-4 border-2 border-stroke rounded-lg peer-checked:border-primary peer-checked:bg-primary/5 hover:border-primary/50 transition-all duration-200">
                                    <div class="text-center">
                                        <i class="fas fa-car text-3xl mb-2 peer-checked:text-primary text-bodydark2"></i>
                                        <p class="font-medium text-black">4-Wheel Vehicle</p>
                                        <p class="text-xs text-bodydark mt-1">Car, SUV, Van, etc.</p>
                                    </div>
                                </div>
                                <div class="absolute top-2 right-2 hidden peer-checked:block">
                                    <i class="fas fa-check-circle text-primary"></i>
                                </div>
                            </label>
                        </div>
                    </div>
                    
                    <div>
                        <label for="vehicle_make" class="block text-sm font-medium text-black mb-2">
                            Vehicle Manufacturer <span class="text-meta-1">*</span>
                        </label>
                        <input type="text" name="vehicle_make" id="vehicle_make" required 
                               value="<?= esc(old('vehicle_make')) ?>"
                               placeholder="e.g., Toyota, Honda, Mitsubishi"
                               class="w-full px-4 py-3 border border-stroke rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                    </div>
                    
                    <div>
                        <label for="vehicle_model" class="block text-sm font-medium text-black mb-2">
                            Vehicle Model <span class="text-meta-1">*</span>
                        </label>
                        <input type="text" name="vehicle_model" id="vehicle_model" required 
                               value="<?= esc(old('vehicle_model')) ?>"
                               placeholder="e.g., Vios, Civic, Mirage"
                               class="w-full px-4 py-3 border border-stroke rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                    </div>
                    
                    <div>
                        <label for="vehicle_year" class="block text-sm font-medium text-black mb-2">
                            Vehicle Year <span class="text-meta-1">*</span>
                        </label>
                        <input type="number" name="vehicle_year" id="vehicle_year" required 
                               value="<?= esc(old('vehicle_year')) ?>"
                               min="1900" max="<?= date('Y') + 1 ?>"
                               placeholder="e.g., 2020"
                               class="w-full px-4 py-3 border border-stroke rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                    </div>
                    
                    <div>
                        <label for="vehicle_color" class="block text-sm font-medium text-black mb-2">
                            Vehicle Color <span class="text-meta-1">*</span>
                        </label>
                        <input type="text" name="vehicle_color" id="vehicle_color" required 
                               value="<?= esc(old('vehicle_color')) ?>"
                               placeholder="e.g., White, Black, Silver"
                               class="w-full px-4 py-3 border border-stroke rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                    </div>
                    
                    <div class="md:col-span-2">
                        <div class="flex items-center justify-between mb-2">
                            <label for="plate_number" class="block text-sm font-medium text-black">
                                Plate Number <span class="text-meta-1">*</span>
                                <span id="plateNumberLockBadge" class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">
                                    <i class="fas fa-lock mr-1 text-xs"></i>Auto-filled from CR
                                </span>
                            </label>
                            <button type="button" id="editPlateNumberBtn" onclick="showEditWarningModal('plate')" 
                                    class="px-2 py-1 bg-red-500 text-white text-xs font-medium rounded hover:bg-red-600 transition-colors flex items-center">
                                <i class="fas fa-edit mr-1"></i>Edit
                            </button>
                        </div>
                        <div class="relative">
                            <input type="text" name="plate_number" id="plate_number" required readonly
                                   value="<?= esc(old('plate_number')) ?>"
                                   placeholder="Will be auto-filled from CR document"
                                 
                                   class="w-full px-4 py-3 border-2 border-green-300 rounded-lg bg-green-50 cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-transparent"
                                   title="This field is automatically filled from your CR document via OCR and cannot be edited manually"
                                   data-original-value=""
                                   data-secure-field="true"
                                   onfocus="this.blur();"
                                   onkeydown="return false;"
                                   onpaste="return false;"
                                   oncopy="return false;"
                                   oncut="return false;"
                                   ondrop="return false;">
                            <div id="plateNumberLockIcon" class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                <i class="fas fa-lock text-green-500"></i>
                            </div>
                            <!-- Hidden field to store the OCR-verified plate number -->
                            <input type="hidden" name="plate_number_verified" id="plate_number_verified" value="">
                        </div>
                        <p id="plateNumberLockedInfo" class="mt-1 text-xs text-green-700 bg-green-50 px-3 py-2 rounded border border-green-200">
                            <i class="fas fa-info-circle mr-1"></i>
                            <strong>Locked Field:</strong> This plate number is automatically extracted from your Certificate of Registration (CR) document via OCR. 
                            If incorrect, please re-upload your CR document.
                        </p>
                        <p id="plateNumberUnlockedWarning" class="hidden mt-1 text-xs text-yellow-700 bg-yellow-50 px-3 py-2 rounded border border-yellow-400">
                            <i class="fas fa-exclamation-triangle mr-1"></i>
                            <strong>Warning:</strong> Manual editing is enabled. Changes may result in plate number mismatch with your CR document.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Terms and Conditions -->
        <div class="bg-white rounded-lg shadow-card border border-stroke">
            <div class="p-6">
                <div class="flex items-start">
                    <input type="checkbox" id="terms_agreement" required 
                           class="mt-1 mr-3 h-4 w-4 text-primary focus:ring-primary border-stroke rounded">
                    <div>
                        <label for="terms_agreement" class="text-sm font-medium text-black">
                            I agree to the terms and conditions <span class="text-meta-1">*</span>
                        </label>
                        <div class="mt-2 p-4 bg-meta-2 rounded-lg text-sm text-bodydark">
                            <p class="mb-2"><strong>By submitting this application, I acknowledge that:</strong></p>
                            <ul class="list-disc list-inside space-y-1">
                                <li>All information provided is accurate and complete</li>
                                <li>I will comply with all CSPC traffic rules and regulations</li>
                                <li>The vehicle pass is non-transferable and for personal use only</li>
                                <li>I will report any loss or damage of the vehicle pass immediately</li>
                                <li>CSPC reserves the right to revoke the vehicle pass for violations</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Data Privacy Act Consent (RA 10173) -->
        <div class="bg-white rounded-lg shadow-card border border-stroke">
            <div class="p-6">
                <div class="flex items-start">
                    <input type="checkbox" id="dpa_agreement" name="dpa_agreement" required 
                           class="mt-1 mr-3 h-4 w-4 text-primary focus:ring-primary border-stroke rounded">
                    <div>
                        <label for="dpa_agreement" class="text-sm font-medium text-black">
                            Data Privacy Act Consent <span class="text-meta-1">*</span>
                        </label>
                        <div class="mt-2 p-4 bg-blue-50 border border-blue-200 rounded-lg text-sm text-bodydark">
                            <p class="mb-3 font-semibold text-blue-900">
                                <i class="fas fa-shield-alt mr-2"></i>Republic Act No. 10173 - Data Privacy Act of 2012
                            </p>
                            <p class="mb-3 text-blue-800">
                                By checking this box, I hereby consent and authorize CSPC (Camarines Sur Polytechnic Colleges) to collect, process, store, and use my personal information provided in this application in accordance with the Data Privacy Act of 2012 (RA 10173) and its Implementing Rules and Regulations.
                            </p>
                            <p class="mb-2 text-blue-800"><strong>I understand and agree that:</strong></p>
                            <ul class="list-disc list-inside space-y-1 text-blue-700">
                                <li>My personal data (name, address, date of birth, license number, vehicle information) will be collected and processed for the purpose of processing my vehicle pass application</li>
                                <li>My data will be stored securely and will only be accessed by authorized CSPC personnel</li>
                                <li>My personal information will not be shared with third parties without my consent, except as required by law</li>
                                <li>I have the right to access, correct, and request erasure of my personal data</li>
                                <li>I may withdraw my consent at any time by contacting the General Services Unit (GSU)</li>
                                <li>CSPC implements reasonable security measures to protect my personal information</li>
                            </ul>

                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Price Information -->
        <div class="bg-gradient-to-r from-purple-50 to-indigo-50 rounded-lg shadow-card border-2 border-purple-300 p-6 mb-6">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-bold text-purple-900 mb-2">
                        <i class="fas fa-money-bill-wave mr-2"></i>Vehicle Pass Fee
                    </h3>
                    <p class="text-sm text-purple-700">
                        This amount will be payable after GSU approval via QR code scanning
                    </p>
                </div>
                <div class="text-right">
                    <div class="text-sm text-purple-700 mb-1">Total Amount</div>
                    <div id="priceDisplay" class="text-4xl font-bold text-purple-900">
                        <?php 
                        $price = 0;
                        if (isset($applicantType)) {
                            $price = ($applicantType === 'student') ? 50.00 : 100.00;
                        }
                        ?>
                        ₱<?= number_format($price, 2) ?>
                    </div>
                    <div class="text-xs text-purple-600 mt-1">
                        <?= ucfirst($applicantType ?? 'student') ?> Rate
                    </div>
                </div>
            </div>
            <div class="mt-4 p-3 bg-white rounded-lg border border-purple-200">
                <div class="flex items-start">
                    <i class="fas fa-info-circle text-blue-500 mt-1 mr-3"></i>
                    <p class="text-sm text-gray-700">
                        <strong>Payment Process:</strong> After your application is approved by GSU, 
                        you will receive a QR code. Scan this QR code at the cashier to pay the ₱<?= number_format($price, 2) ?> fee. 
                        Once paid, you can upload your sticker placement proof for final approval.
                    </p>
                </div>
            </div>
        </div>

        <!-- Submit Button -->
        <div class="bg-white rounded-lg shadow-card border border-stroke p-6">
            <!-- Document Upload Progress -->
            <div id="uploadProgress" class="mb-4 p-4 bg-gray-50 rounded-lg border">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-sm font-semibold text-gray-900">Document Upload Progress</h3>
                    <span id="progressText" class="text-sm text-gray-600">0 of 4 documents uploaded</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div id="progressBar" class="bg-primary h-2 rounded-full transition-all duration-300" style="width: 0%"></div>
                </div>
                <div class="grid grid-cols-2 gap-2 mt-3 text-xs text-gray-600">
                    <div id="or_status" class="flex items-center">
                        <i class="fas fa-circle text-gray-300 mr-2"></i>
                        <span>Official Receipt (OR)</span>
                    </div>
                    <div id="cr_status" class="flex items-center">
                        <i class="fas fa-circle text-gray-300 mr-2"></i>
                        <span>Certificate of Registration (CR)</span>
                    </div>
                    <div id="id_status" class="flex items-center">
                        <i class="fas fa-circle text-gray-300 mr-2"></i>
                        <span>Valid ID</span>
                    </div>
                    <div id="student_id_status" class="flex items-center">
                        <i class="fas fa-circle text-gray-300 mr-2"></i>
                        <span>Valid ID Scan</span>
                    </div>
                </div>
            </div>
            
            <div class="flex flex-col sm:flex-row gap-4 justify-end">
                <a href="<?= base_url('student/vehicle-pass') ?>" 
                   class="px-6 py-3 bg-gray-2 text-black hover:bg-stroke rounded-lg transition-colors duration-200 text-center">
                    Cancel
                </a>
                <button type="submit" id="submitBtn"
                        class="px-8 py-3 bg-primary text-white font-medium rounded-lg hover:bg-primary/90 transition-colors duration-200 flex items-center justify-center opacity-50 cursor-not-allowed" disabled>
                    <i class="fas fa-upload mr-2"></i>
                    Upload All Required Documents
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Custom Styles -->
<style>
.file-upload-wrapper {
    position: relative;
}

.file-input {
    position: absolute;
    opacity: 0;
    width: 0;
    height: 0;
}

.file-upload-display {
    border: 2px dashed #E2E8F0;
    border-radius: 8px;
    padding: 2rem;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s ease;
    background-color: #F8FAFC;
}

.file-upload-display:hover {
    border-color: #3C50E0;
    background-color: #F0F4FF;
}

.file-upload-display.has-file {
    border-color: #10B981;
    background-color: #F0FDF4;
}

.file-preview {
    margin-top: 0.5rem;
    display: none;
    padding: 0.75rem;
    background-color: #F8FAFC;
    border-radius: 6px;
    border: 1px solid #E2E8F0;
}

.file-preview.show {
    display: block;
}

.file-preview img {
    max-width: 100px;
    max-height: 100px;
    object-fit: cover;
    border-radius: 4px;
}

.file-info {
    display: flex;
    items-center;
    justify-content: space-between;
}

.file-details {
    flex: 1;
}

.file-name {
    font-weight: 600;
    color: #1C2434;
    font-size: 0.875rem;
}

.file-size {
    color: #64748B;
    font-size: 0.75rem;
}

.remove-file {
    padding: 0.25rem;
    color: #DC3545;
    cursor: pointer;
    border-radius: 4px;
    transition: background-color 0.2s ease;
}

.remove-file:hover {
    background-color: #FEE2E2;
}
</style>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // File upload handling
    const fileInputs = ['or_document', 'cr_document', 'id_document', 'student_id_scan'];
    
    fileInputs.forEach(inputId => {
        const input = document.getElementById(inputId);
        const preview = document.getElementById(inputId + '_preview');
        const display = input.closest('.file-upload-wrapper').querySelector('.file-upload-display');
        
        input.addEventListener('change', function(e) {
            handleFileUpload(e, preview, display);
        });
    });
    
    // Plate number uppercase
    const plateInput = document.getElementById('plate_number');
    plateInput.addEventListener('input', function(e) {
        e.target.value = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
    });
    
    // Initialize security monitoring for ID expiry field
    monitorSecureFields();
    console.log('%c🔒 SECURITY INITIALIZED', 'background: #22c55e; color: white; padding: 4px 8px; border-radius: 4px; font-weight: bold;');
    console.log('%c Protected Fields: Full Name, Date of Birth, ID Expiration, License Number, Address', 'color: #3b82f6; font-weight: bold;');
    console.log('%c ⚠️ Console manipulation of these fields will be detected and blocked!', 'color: #ef4444; font-weight: bold;');
    
    // Form submission handling with comprehensive validation and logging
    const form = document.getElementById('vehicle-pass-form');
    const submitBtn = document.getElementById('submitBtn');
    
    form.addEventListener('submit', function(e) {
        e.preventDefault(); // PREVENT DEFAULT FORM SUBMISSION
        
        // COMPREHENSIVE FORM SUBMISSION LOGGING
        console.log('🚀 [VEHICLE-PASS-SUBMIT] Form submission started at:', new Date().toISOString());
        console.log('🚀 [VEHICLE-PASS-SUBMIT] Event details:', {
            type: e.type,
            target: e.target.action,
            method: e.target.method,
            timestamp: Date.now()
        });
        
        // PERSONAL INFORMATION VALIDATION WITH DETAILED LOGGING
        console.log('🔍 [PERSONAL-INFO-VALIDATION] Starting comprehensive personal information validation...');
        
        const personalInfoFields = {
            applicant_name: document.getElementById('applicant_name'),
            applicant_dob: document.getElementById('applicant_dob'),
            id_expiry: document.getElementById('id_expiry'),
            license_number: document.getElementById('license_number'),
            address: document.getElementById('address')
        };
        
        const personalInfoValues = {};
        const personalInfoValidation = {
            hasErrors: false,
            errors: [],
            warnings: []
        };
        
        // Validate each personal information field
        for (const [fieldName, fieldElement] of Object.entries(personalInfoFields)) {
            if (!fieldElement) {
                console.error('❌ [PERSONAL-INFO-VALIDATION] Field element not found:', fieldName);
                personalInfoValidation.hasErrors = true;
                personalInfoValidation.errors.push(`Field element ${fieldName} not found in DOM`);
                continue;
            }
            
            const value = fieldElement.value;
            personalInfoValues[fieldName] = value;
            
            console.log(`🔍 [PERSONAL-INFO-VALIDATION] ${fieldName}:`, {
                value: value || 'EMPTY/NULL',
                length: value ? value.length : 0,
                isEmpty: !value || value.trim() === '',
                element: fieldElement.tagName
            });
            
            // Check for null, undefined, or empty values
            if (!value || value.trim() === '') {
                console.error(`❌ [PERSONAL-INFO-VALIDATION] ${fieldName} is NULL/EMPTY!`);
                personalInfoValidation.hasErrors = true;
                personalInfoValidation.errors.push(`${fieldName} is required but is null/empty`);
            } else if (value.trim().length < 2) {
                console.warn(`⚠️ [PERSONAL-INFO-VALIDATION] ${fieldName} seems too short:`, value);
                personalInfoValidation.warnings.push(`${fieldName} value seems suspiciously short: '${value}'`);
            }
        }
        
        // Log validation summary
        console.log('📊 [PERSONAL-INFO-VALIDATION] Validation summary:', {
            hasErrors: personalInfoValidation.hasErrors,
            errorCount: personalInfoValidation.errors.length,
            warningCount: personalInfoValidation.warnings.length,
            allValues: personalInfoValues
        });
        
        if (personalInfoValidation.hasErrors) {
            console.error('🛑 [PERSONAL-INFO-VALIDATION] CRITICAL: Personal information validation failed!');
            console.error('🛑 [PERSONAL-INFO-VALIDATION] Errors:', personalInfoValidation.errors);
            
            // Show detailed error modal
            const errorModal = document.createElement('div');
            errorModal.className = 'fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50 p-4';
            errorModal.innerHTML = `
                <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
                    <div class="p-6 border-b border-gray-200 bg-red-50">
                        <h3 class="text-xl font-bold text-gray-900">❌ Personal Information Missing</h3>
                        <p class="text-sm text-gray-600 mt-1">Critical validation errors detected</p>
                    </div>
                    <div class="p-6">
                        <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-4">
                            <p class="text-sm font-medium text-red-900 mb-2">The following fields are missing or invalid:</p>
                            <ul class="text-sm text-red-700 list-disc list-inside space-y-1">
                                ${personalInfoValidation.errors.map(error => `<li>${error}</li>`).join('')}
                            </ul>
                        </div>
                        ${personalInfoValidation.warnings.length > 0 ? `
                            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-4">
                                <p class="text-sm font-medium text-yellow-900 mb-2">Warnings:</p>
                                <ul class="text-sm text-yellow-700 list-disc list-inside space-y-1">
                                    ${personalInfoValidation.warnings.map(warning => `<li>${warning}</li>`).join('')}
                                </ul>
                            </div>
                        ` : ''}
                        <p class="text-sm text-gray-700">Please fill in all required personal information fields before submitting.</p>
                    </div>
                    <div class="p-6 border-t border-gray-200">
                        <button onclick="this.closest('.fixed').remove()" class="w-full px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors">
                            I'll Fix These Issues
                        </button>
                    </div>
                </div>
            `;
            document.body.appendChild(errorModal);
            return false;
        }
        
        if (personalInfoValidation.warnings.length > 0) {
            console.warn('⚠️ [PERSONAL-INFO-VALIDATION] Warnings detected:', personalInfoValidation.warnings);
        }
        
        console.log('✅ [PERSONAL-INFO-VALIDATION] All personal information fields validated successfully');
        
        // Check if all required documents are uploaded
        console.log('📄 [DOCUMENT-VALIDATION] Checking required documents...');
        if (!validateRequiredDocuments()) {
            console.error('❌ [DOCUMENT-VALIDATION] Required documents validation failed');
            return false;
        }
        console.log('✅ [DOCUMENT-VALIDATION] All required documents validated');
        
        // CHECK IF OCR IS STILL PROCESSING
        if (isOCRProcessing) {
            console.warn('⏳ [OCR-WAIT] OCR processing still in progress');
            
            // Show wait modal
            const waitModal = document.createElement('div');
            waitModal.className = 'fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50 p-4';
            waitModal.innerHTML = `
                <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
                    <div class="p-6 border-b border-gray-200 bg-blue-50">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 w-12 h-12 bg-blue-500 rounded-full flex items-center justify-center">
                                <i class="fas fa-spinner fa-spin text-white text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-xl font-bold text-gray-900">⏳ OCR Processing...</h3>
                                <p class="text-sm text-gray-600 mt-1">Please wait for document processing to complete</p>
                            </div>
                        </div>
                    </div>
                    <div class="p-6">
                        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                            <p class="text-sm font-medium text-blue-900">Your ID document is being processed</p>
                            <p class="text-sm text-blue-700 mt-2">We're extracting your personal information from the uploaded driver's license. This usually takes 3-6 seconds.</p>
                            <p class="text-sm text-blue-700 mt-2 font-semibold">Please wait for the OCR scan to complete before submitting.</p>
                        </div>
                    </div>
                    <div class="p-6 border-t border-gray-200">
                        <button onclick="this.closest('.fixed').remove()" class="w-full px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors">
                            <i class="fas fa-clock mr-2"></i>I'll Wait
                        </button>
                    </div>
                </div>
            `;
            document.body.appendChild(waitModal);
            return false;
        }
        
        // Validate driver's license expiration
        console.log('📅 [EXPIRY-VALIDATION] Checking ID expiration date...');
        const expiryInput = document.getElementById('id_expiry');
        if (expiryInput && expiryInput.value) {
            const expiryDate = new Date(expiryInput.value);
            const currentDate = new Date();
            currentDate.setHours(0, 0, 0, 0); // Reset time to compare dates only
            
            console.log('📅 [EXPIRY-VALIDATION] Date comparison:', {
                expiryDate: expiryDate.toISOString(),
                currentDate: currentDate.toISOString(),
                isExpired: expiryDate < currentDate
            });
            
            if (expiryDate < currentDate) {
                console.error('❌ [EXPIRY-VALIDATION] License is expired!');
                // License is expired - show error and block submission
                showExpiredLicenseError();
                return false;
            }
        }
        console.log('✅ [EXPIRY-VALIDATION] ID expiration date is valid');
        
        // LOG ALL FORM DATA BEFORE SUBMISSION
        console.log('📋 [FORM-DATA] Collecting all form data for AJAX submission...');
        const formData = new FormData(form);
        const formDataObject = {};
        const fileDataSummary = {};
        
        // ENHANCED FORMDATA LOGGING WITH DETAILED ANALYSIS
        console.log('🔍 [FORM-DATA-ANALYSIS] Starting detailed FormData analysis...');
        let personalInfoInFormData = {};
        let totalFormDataEntries = 0;
        
        for (const [key, value] of formData.entries()) {
            totalFormDataEntries++;
            if (value instanceof File) {
                fileDataSummary[key] = {
                    name: value.name,
                    size: value.size,
                    type: value.type,
                    lastModified: value.lastModified
                };
                formDataObject[key] = `[FILE: ${value.name} (${value.size} bytes)]`;
            } else {
                formDataObject[key] = value;
                
                // Track personal info specifically
                if (['applicant_name', 'applicant_dob', 'id_expiry', 'license_number', 'address'].includes(key)) {
                    personalInfoInFormData[key] = {
                        value: value || 'NULL/EMPTY',
                        length: value ? value.length : 0,
                        isEmpty: !value || value.trim() === ''
                    };
                }
            }
        }
        
        console.log('📋 [FORM-DATA] Complete form data summary:', {
            timestamp: new Date().toISOString(),
            action: form.action,
            method: form.method,
            enctype: form.enctype,
            personalInfo: personalInfoValues,
            allFormData: formDataObject,
            filesSummary: fileDataSummary,
            totalFields: Object.keys(formDataObject).length,
            totalFiles: Object.keys(fileDataSummary).length,
            totalFormDataEntries: totalFormDataEntries
        });
        
        // CRITICAL ANALYSIS: Personal info in FormData vs expected values
        console.log('🔍 [FORM-DATA-PERSONAL-INFO] Personal information in FormData:', personalInfoInFormData);
        
        const formDataDiscrepancies = [];
        ['applicant_name', 'applicant_dob', 'id_expiry', 'license_number', 'address'].forEach(field => {
            const expectedValue = personalInfoValues[field] || 'NULL';
            const formDataValue = personalInfoInFormData[field]?.value || 'NOT_IN_FORMDATA';
            
            if (expectedValue !== formDataValue) {
                formDataDiscrepancies.push({
                    field: field,
                    expected: expectedValue,
                    inFormData: formDataValue,
                    issue: formDataValue === 'NOT_IN_FORMDATA' ? 'MISSING_FROM_FORMDATA' : 'VALUE_MISMATCH'
                });
            }
        });
        
        if (formDataDiscrepancies.length > 0) {
            console.error('🚨 [FORM-DATA-DISCREPANCY] CRITICAL: Personal info not properly included in FormData!', formDataDiscrepancies);
            
            // Show error modal for FormData issues
            const formDataErrorModal = document.createElement('div');
            formDataErrorModal.className = 'fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50 p-4';
            formDataErrorModal.innerHTML = `
                <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
                    <div class="p-6 border-b border-gray-200 bg-red-50">
                        <h3 class="text-xl font-bold text-gray-900">🚨 Form Data Issue</h3>
                        <p class="text-sm text-gray-600 mt-1">Personal information not properly captured</p>
                    </div>
                    <div class="p-6">
                        <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-4">
                            <p class="text-sm font-medium text-red-900 mb-2">The following fields have issues:</p>
                            <ul class="text-sm text-red-700 list-disc list-inside space-y-1">
                                ${formDataDiscrepancies.map(d => `<li>${d.field}: ${d.issue}</li>`).join('')}
                            </ul>
                        </div>
                        <p class="text-sm text-gray-700">This might be caused by form validation or autofill issues. Please check the console for detailed logs.</p>
                    </div>
                    <div class="p-6 border-t border-gray-200">
                        <button onclick="this.closest('.fixed').remove()" class="w-full px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors">
                            I'll Check The Console
                        </button>
                    </div>
                </div>
            `;
            document.body.appendChild(formDataErrorModal);
            
            // Reset submit button
            submitBtn.disabled = false;
            updateSubmitButtonState();
            return false;
        } else {
            console.log('✅ [FORM-DATA-CONSISTENCY] All personal information properly included in FormData');
        }
        
        // ENHANCED FINAL VERIFICATION: Re-check all field values just before submission
        console.log('🔬 [PRE-SUBMISSION-RECHECK] Re-checking all form field values at submission time...');
        const finalFieldCheck = {};
        const criticalFields = ['applicant_name', 'applicant_dob', 'id_expiry', 'license_number', 'address'];
        
        criticalFields.forEach(fieldId => {
            const element = document.getElementById(fieldId);
            if (element) {
                const currentValue = element.value;
                finalFieldCheck[fieldId] = {
                    value: currentValue || 'NULL/EMPTY',
                    length: currentValue ? currentValue.length : 0,
                    isEmpty: !currentValue || currentValue.trim() === '',
                    element: element.tagName,
                    type: element.type || 'N/A'
                };
            } else {
                finalFieldCheck[fieldId] = { error: 'ELEMENT_NOT_FOUND' };
            }
        });
        
        console.log('🔬 [PRE-SUBMISSION-RECHECK] Field values at submission time:', finalFieldCheck);
        
        // Specifically log personal information one more time
        console.log('👤 [PERSONAL-INFO-FINAL] Final personal information check before AJAX submission:', {
            applicant_name: personalInfoValues.applicant_name || 'NULL',
            applicant_dob: personalInfoValues.applicant_dob || 'NULL',
            id_expiry: personalInfoValues.id_expiry || 'NULL',
            license_number: personalInfoValues.license_number || 'NULL',
            address: personalInfoValues.address || 'NULL'
        });
        
        // CRITICAL: Compare validation values vs current field values
        const discrepancies = [];
        criticalFields.forEach(fieldId => {
            const validationValue = personalInfoValues[fieldId] || 'NULL';
            const currentValue = finalFieldCheck[fieldId]?.value || 'NULL';
            if (validationValue !== currentValue) {
                discrepancies.push({
                    field: fieldId,
                    validation: validationValue,
                    current: currentValue
                });
            }
        });
        
        if (discrepancies.length > 0) {
            console.error('🚨 [VALUE-DISCREPANCY] CRITICAL: Field values changed between validation and submission!', discrepancies);
        } else {
            console.log('✅ [VALUE-CONSISTENCY] All field values consistent between validation and submission');
        }
        
        // All validation passed - submit via AJAX to stay on same page
        console.log('🚀 [AJAX-SUBMISSION] All validations passed, submitting via AJAX...');
        
        // Stop security monitoring before submission to prevent false tampering alerts
        stopSecurityMonitoring();
        
        // Update button state
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Submitting application...';
        
        // Show loading overlay
        showLoadingOverlay();
        
        // Submit via fetch API
        fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            console.log('📡 [AJAX-RESPONSE] Response received:', {
                status: response.status,
                statusText: response.statusText,
                ok: response.ok,
                headers: Object.fromEntries(response.headers.entries())
            });
            
            return response.text();
        })
        .then(responseText => {
            console.log('📄 [AJAX-RESPONSE-TEXT] Raw response text:', responseText);
            
            // Hide loading overlay
            const loadingOverlay = document.getElementById('submissionLoadingOverlay');
            if (loadingOverlay) {
                loadingOverlay.remove();
            }
            
            // Try to parse as JSON first
            try {
                const jsonResponse = JSON.parse(responseText);
                console.log('✅ [AJAX-JSON] Parsed JSON response:', jsonResponse);
                
                if (jsonResponse.success) {
                    console.log('🎉 [AJAX-SUCCESS] Application submitted successfully!');
                    
                    // Show success modal
                    const successModal = document.createElement('div');
                    successModal.className = 'fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50 p-4';
                    successModal.innerHTML = `
                        <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
                            <div class="p-6 border-b border-gray-200 bg-green-50">
                                <h3 class="text-xl font-bold text-gray-900">✅ Application Submitted!</h3>
                                <p class="text-sm text-gray-600 mt-1">Your vehicle pass application has been submitted successfully</p>
                            </div>
                            <div class="p-6">
                                <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                                    <p class="text-sm font-medium text-green-900">What happens next:</p>
                                    <ul class="text-sm text-green-700 mt-2 list-disc list-inside space-y-1">
                                        <li>Your application will be reviewed by GSU admin</li>
                                        <li>You'll receive notifications about status updates</li>
                                        <li>Check your application status in the vehicle pass section</li>
                                    </ul>
                                </div>
                            </div>
                            <div class="p-6 border-t border-gray-200">
                                <button onclick="window.location.href='/student/vehicle-pass'" class="w-full px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors">
                                    View My Applications
                                </button>
                            </div>
                        </div>
                    `;
                    document.body.appendChild(successModal);
                    
                    // Clear the form
                    form.reset();
                    updateSubmitButtonState();
                    
                } else {
                    console.error('❌ [AJAX-ERROR] Server returned error:', jsonResponse);
                    alert('Error: ' + (jsonResponse.message || 'Unknown error occurred'));
                }
            } catch (parseError) {
                console.log('📄 [AJAX-HTML] Response is not JSON, likely HTML redirect:', parseError);
                
                // Check if it's a successful HTML response (indicates success with redirect)
                if (responseText.includes('<html') || responseText.includes('<!DOCTYPE')) {
                    console.log('🎉 [AJAX-SUCCESS] HTML response received (likely success page)');
                    
                    // Show success modal
                    const successModal = document.createElement('div');
                    successModal.className = 'fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50 p-4';
                    successModal.innerHTML = `
                        <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
                            <div class="p-6 border-b border-gray-200 bg-green-50">
                                <h3 class="text-xl font-bold text-gray-900">✅ Application Submitted!</h3>
                                <p class="text-sm text-gray-600 mt-1">Your vehicle pass application has been submitted successfully</p>
                            </div>
                            <div class="p-6">
                                <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                                    <p class="text-sm font-medium text-green-900">What happens next:</p>
                                    <ul class="text-sm text-green-700 mt-2 list-disc list-inside space-y-1">
                                        <li>Your application will be reviewed by GSU admin</li>
                                        <li>You'll receive notifications about status updates</li>
                                        <li>Check your application status in the vehicle pass section</li>
                                    </ul>
                                </div>
                            </div>
                            <div class="p-6 border-t border-gray-200 flex gap-3">
                                <button onclick="window.location.href='/student/vehicle-pass'" class="flex-1 px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors">
                                    View Applications
                                </button>
                                <button onclick="this.closest('.fixed').remove()" class="flex-1 px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition-colors">
                                    Stay Here
                                </button>
                            </div>
                        </div>
                    `;
                    document.body.appendChild(successModal);
                    
                    // Clear the form
                    form.reset();
                    updateSubmitButtonState();
                    
                } else {
                    console.error('❌ [AJAX-UNEXPECTED] Unexpected response format:', responseText);
                    alert('Unexpected response format. Please check console for details.');
                }
            }
        })
        .catch(error => {
            console.error('💥 [AJAX-ERROR] Network or request error:', error);
            
            // Hide loading overlay
            const loadingOverlay = document.getElementById('submissionLoadingOverlay');
            if (loadingOverlay) {
                loadingOverlay.remove();
            }
            
            alert('Error submitting application. Please check your connection and try again.');
        })
        .finally(() => {
            // Reset submit button
            submitBtn.disabled = false;
            updateSubmitButtonState();
            
            console.log('🔄 [AJAX-COMPLETE] AJAX submission process completed');
        });
    });
    
    // Real-time validation feedback
    fileInputs.forEach(inputId => {
        const input = document.getElementById(inputId);
        input.addEventListener('change', function() {
            updateSubmitButtonState();
        });
    });
    
    // Terms checkbox listener
    const termsCheckbox = document.getElementById('terms_agreement');
    termsCheckbox.addEventListener('change', function() {
        updateSubmitButtonState();
    });
    
    // DPA checkbox listener
    const dpaCheckbox = document.getElementById('dpa_agreement');
    if (dpaCheckbox) {
        dpaCheckbox.addEventListener('change', function() {
            updateSubmitButtonState();
        });
    }
    
    // Initial button state check
    updateSubmitButtonState();
});

function handleFileUpload(event, preview, display) {
    const file = event.target.files[0];
    const maxSize = event.target.id === 'student_id_scan' ? 3 * 1024 * 1024 : 5 * 1024 * 1024; // 3MB for student ID, 5MB for others
    
    if (!file) {
        preview.classList.remove('show');
        display.classList.remove('has-file');
        return;
    }
    
    // Validate file size
    if (file.size > maxSize) {
        const maxSizeMB = maxSize / (1024 * 1024);
        alert(`File size must be less than ${maxSizeMB}MB`);
        event.target.value = '';
        return;
    }
    
    // Validate file type
    const allowedTypes = event.target.accept.split(',').map(type => type.trim());
    const fileExtension = '.' + file.name.split('.').pop().toLowerCase();
    
    if (!allowedTypes.includes(fileExtension)) {
        alert('Invalid file type. Please select a valid file.');
        event.target.value = '';
        return;
    }
    
    // Update display
    display.classList.add('has-file');
    
    // Show preview
    const fileSize = (file.size / 1024 / 1024).toFixed(2);
    const isImage = file.type.startsWith('image/');
    
    let previewHTML = `
        <div class="file-info">
            <div class="file-details">
                <div class="file-name">${file.name}</div>
                <div class="file-size">${fileSize} MB</div>
            </div>
            <button type="button" class="remove-file" onclick="removeFile('${event.target.id}')">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    
    if (isImage) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.innerHTML = `
                <div class="flex items-center space-x-3">
                    <img src="${e.target.result}" alt="Preview" class="w-16 h-16 object-cover rounded border">
                    <div class="file-details">
                        <div class="file-name">${file.name}</div>
                        <div class="file-size">${fileSize} MB</div>
                    </div>
                    <button type="button" class="remove-file" onclick="removeFile('${event.target.id}')">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
        };
        reader.readAsDataURL(file);
    } else {
        preview.innerHTML = previewHTML;
    }
    
    preview.classList.add('show');
}

function removeFile(inputId) {
    const input = document.getElementById(inputId);
    const preview = document.getElementById(inputId + '_preview');
    const display = input.closest('.file-upload-wrapper').querySelector('.file-upload-display');
    
    input.value = '';
    preview.classList.remove('show');
    display.classList.remove('has-file');
    
    // Update submit button state after removing file
    updateSubmitButtonState();
}

// Validate all required documents are uploaded
function validateRequiredDocuments() {
    const requiredFiles = ['or_document', 'cr_document', 'id_document', 'student_id_scan'];
    const missingFiles = [];
    
    requiredFiles.forEach(fileId => {
        const input = document.getElementById(fileId);
        if (!input.files || !input.files[0]) {
            missingFiles.push(getDocumentName(fileId));
        }
    });
    
    if (missingFiles.length > 0) {
        showValidationError('Please upload the following required documents:', missingFiles);
        return false;
    }
    
    return true;
}

// Update submit button state based on document uploads
function updateSubmitButtonState() {
    const submitBtn = document.getElementById('submitBtn');
    const requiredFiles = ['or_document', 'cr_document', 'id_document', 'student_id_scan'];
    const termsCheckbox = document.getElementById('terms_agreement');
    const dpaCheckbox = document.getElementById('dpa_agreement');
    
    let allFilesUploaded = true;
    let uploadedCount = 0;
    
    // Update individual file status indicators
    const fileStatusMap = {
        'or_document': 'or_status',
        'cr_document': 'cr_status',
        'id_document': 'id_status',
        'student_id_scan': 'student_id_status'
    };
    
    requiredFiles.forEach(fileId => {
        const input = document.getElementById(fileId);
        const statusElement = document.getElementById(fileStatusMap[fileId]);
        const icon = statusElement.querySelector('i');
        
        if (input.files && input.files[0]) {
            uploadedCount++;
            icon.className = 'fas fa-check-circle text-green-500 mr-2';
            statusElement.classList.remove('text-gray-600');
            statusElement.classList.add('text-green-600');
        } else {
            allFilesUploaded = false;
            icon.className = 'fas fa-circle text-gray-300 mr-2';
            statusElement.classList.remove('text-green-600');
            statusElement.classList.add('text-gray-600');
        }
    });
    
    // Update progress bar
    const progressBar = document.getElementById('progressBar');
    const progressText = document.getElementById('progressText');
    const progressPercentage = (uploadedCount / 4) * 100;
    
    progressBar.style.width = `${progressPercentage}%`;
    progressText.textContent = `${uploadedCount} of 4 documents uploaded`;
    
    // Change progress bar color based on completion
    if (uploadedCount === 4) {
        progressBar.classList.remove('bg-primary');
        progressBar.classList.add('bg-green-500');
    } else {
        progressBar.classList.remove('bg-green-500');
        progressBar.classList.add('bg-primary');
    }
    
    const termsAccepted = termsCheckbox.checked;
    const dpaAccepted = dpaCheckbox && dpaCheckbox.checked;
    const canSubmit = allFilesUploaded && termsAccepted && dpaAccepted;
    
    if (canSubmit) {
        submitBtn.disabled = false;
        submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
        submitBtn.innerHTML = '<i class="fas fa-paper-plane mr-2"></i>Submit Application';
    } else {
        submitBtn.disabled = true;
        submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
        
        if (uploadedCount === 0) {
            submitBtn.innerHTML = '<i class="fas fa-upload mr-2"></i>Upload All Required Documents';
        } else if (uploadedCount < 4) {
            submitBtn.innerHTML = `<i class="fas fa-upload mr-2"></i>Upload ${4 - uploadedCount} More Document${4 - uploadedCount > 1 ? 's' : ''}`;
        } else if (!termsAccepted) {
            submitBtn.innerHTML = '<i class="fas fa-check mr-2"></i>Accept Terms to Continue';
        } else if (!dpaAccepted) {
            submitBtn.innerHTML = '<i class="fas fa-shield-alt mr-2"></i>Accept Data Privacy Consent';
        }
    }
}

// Get user-friendly document name
function getDocumentName(fileId) {
    const names = {
        'or_document': 'Official Receipt (OR)',
        'cr_document': 'Certificate of Registration (CR)',
        'id_document': 'Valid ID (Driver\'s License/Government ID)',
        'student_id_scan': 'Scanned ID'
    };
    return names[fileId] || fileId;
}

// Show validation error modal/alert
function showValidationError(message, missingFiles) {
    const errorList = missingFiles.map(file => `• ${file}`).join('\n');
    const fullMessage = `${message}\n\n${errorList}`;
    
    // Create a custom alert modal
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50';
    modal.innerHTML = `
        <div class="bg-white rounded-lg p-6 max-w-md mx-4 shadow-xl">
            <div class="flex items-center mb-4">
                <i class="fas fa-exclamation-triangle text-red-500 text-2xl mr-3"></i>
                <h3 class="text-lg font-semibold text-gray-900">Missing Required Documents</h3>
            </div>
            <p class="text-gray-700 mb-4">${message}</p>
            <ul class="list-disc list-inside text-gray-700 mb-6 space-y-1">
                ${missingFiles.map(file => `<li>${file}</li>`).join('')}
            </ul>
            <button onclick="this.closest('.fixed').remove()" 
                    class="w-full px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors">
                I Understand
            </button>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    // Auto-remove after 10 seconds
    setTimeout(() => {
        if (modal.parentNode) {
            modal.remove();
        }
    }, 10000);
}

// OCR: process student ID scan and autofill fields
const csrfName = '<?= csrf_token() ?>';
const csrfHash = '<?= csrf_hash() ?>';
const ocrEndpoint = '<?= base_url("student/vehicle-pass/process-id-ocr") ?>';

// Fast AI address verification using text only (no image processing)
async function verifyAddressWithAI(address, originalData) {
    console.log('[AI-VERIFY] Starting fast text-only verification for:', address);
    
    try {
        const response = await fetch('<?= base_url("api/address/verify") ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                address: address,
                context: 'Philippines'
            })
        });

        const result = await response.json();
        console.log('[AI-VERIFY] OpenAI response:', result);

        if (result.success && result.data) {
            const aiData = result.data;
            
            // Update address field with AI-corrected version
            if (aiData.corrected_address) {
                console.log('[AI-VERIFY] Updating address field from:', address, 'to:', aiData.corrected_address);
                document.getElementById('address').value = aiData.corrected_address;
            }

            // Return merged data with AI verification
            return {
                ...originalData,
                address: aiData.corrected_address || address,
                address_original: aiData.was_corrected ? address : null,
                address_verified: true,
                address_confidence: aiData.confidence || 'high',
                address_changes: aiData.changes || []
            };
        } else {
            console.log('[AI-VERIFY] AI verification failed or not needed:', result.message);
            // Return original data unchanged
            return originalData;
        }
    } catch (error) {
        console.error('[AI-VERIFY] Fetch error:', error);
        throw error;
    }
}

async function processIDScanFile(file) {
    // Show animated scanning modal immediately
    showOCRLoadingOverlay('Driver\'s License');
    
    const statusEl = document.getElementById('id_status');
    const icon = statusEl ? statusEl.querySelector('i') : null;
    if (icon) {
        icon.className = 'fas fa-spinner fa-spin text-blue-500 mr-2';
        statusEl.classList.remove('text-gray-600');
        statusEl.classList.add('text-blue-600');
    }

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
        console.log('[OCR-FETCH] Response headers:', resp.headers);
        console.log('[OCR-FETCH] Response OK?', resp.ok);

        const data = await resp.json();
        
        // Close the loading overlay
        closeOCRLoadingOverlay();

        console.log('[OCR-DEBUG] Full API response:', data);
        console.log('[OCR-DEBUG] Address fields:', {
            address: data.address,
            address_original: data.address_original,
            address_verified: data.address_verified,
            address_confidence: data.address_confidence,
            address_changes: data.address_changes
        });

        if (resp.ok && data.success) {
            console.log('🎯 [OCR-AUTOFILL-START] Starting comprehensive autofill process...');
            
            // Enhanced autofill with verification and persistence
            const fieldsToFill = [
                { id: 'applicant_name', verifiedId: 'applicant_name_verified', value: data.name, label: 'Full Name' },
                { id: 'applicant_dob', verifiedId: 'applicant_dob_verified', value: data.dob, label: 'Date of Birth' },
                { id: 'id_expiry', verifiedId: 'id_expiry_verified', value: data.expiry, label: 'ID Expiry' },
                { id: 'license_number', verifiedId: 'license_number_verified', value: data.license_number, label: 'License Number' },
                { id: 'address', verifiedId: 'address_verified', value: data.address, label: 'Address' }
            ];
            
            const autofillResults = {
                success: [],
                failed: [],
                verified: [],
                notVerified: []
            };
            
            // Process each field with enhanced verification and security
            fieldsToFill.forEach(field => {
                if (field.value) {
                    console.log(`🔧 [OCR-AUTOFILL] Processing ${field.label} (${field.id}):`, field.value);
                    
                    const element = document.getElementById(field.id);
                    const verifiedElement = document.getElementById(field.verifiedId);
                    
                    if (element) {
                        // Clear any existing value first
                        element.value = '';
                        
                        // Set the new value
                        element.value = field.value;
                        
                        // Store verified value in hidden field for security monitoring
                        if (verifiedElement) {
                            verifiedElement.value = field.value;
                            console.log(`🔒 [SECURITY] Stored verified value for ${field.label}`);
                        }
                        
                        // Store in global OCR verified data
                        ocrVerifiedData[field.id] = field.value;
                        
                        // Force the browser to recognize the change
                        element.dispatchEvent(new Event('input', { bubbles: true }));
                        element.dispatchEvent(new Event('change', { bubbles: true }));
                        
                        // Store original value in data attribute
                        element.dataset.originalValue = field.value;
                        
                        // Immediate verification
                        const verifiedValue = element.value;
                        const isMatching = verifiedValue === field.value;
                        
                        console.log(`✅ [OCR-VERIFY] ${field.label}:`, {
                            intended: field.value,
                            actual: verifiedValue,
                            matches: isMatching,
                            elementFound: !!element,
                            elementType: element.tagName,
                            securedValue: verifiedElement ? verifiedElement.value : 'N/A'
                        });
                        
                        if (isMatching) {
                            autofillResults.success.push(field.label);
                            autofillResults.verified.push(field.label);
                        } else {
                            autofillResults.failed.push(`${field.label}: intended '${field.value}' but got '${verifiedValue}'`);
                            autofillResults.notVerified.push(field.label);
                        }
                    } else {
                        console.error(`❌ [OCR-ERROR] Element not found: ${field.id}`);
                        autofillResults.failed.push(`${field.label}: element not found`);
                    }
                } else {
                    console.log(`⏭️ [OCR-SKIP] ${field.label}: no value provided`);
                }
            });
            
            // Activate security monitoring for ID expiry field
            setTimeout(() => {
                monitorSecureFields();
            }, 100);
            
            // Summary logging
            console.log('📊 [OCR-AUTOFILL-SUMMARY] Autofill results:', {
                totalFields: fieldsToFill.length,
                successCount: autofillResults.success.length,
                failedCount: autofillResults.failed.length,
                verifiedCount: autofillResults.verified.length,
                successFields: autofillResults.success,
                failedFields: autofillResults.failed,
                verifiedFields: autofillResults.verified,
                notVerifiedFields: autofillResults.notVerified
            });
            
            // Additional verification after a delay to check persistence
            setTimeout(() => {
                console.log('🔍 [OCR-PERSISTENCE-CHECK] Checking field persistence after 500ms...');
                fieldsToFill.forEach(field => {
                    if (field.value) {
                        const element = document.getElementById(field.id);
                        if (element) {
                            const currentValue = element.value;
                            const stillMatches = currentValue === field.value;
                            console.log(`🔍 [OCR-PERSISTENCE] ${field.label}:`, {
                                original: field.value,
                                current: currentValue,
                                persisted: stillMatches
                            });
                            
                            if (!stillMatches && field.value) {
                                console.warn(`⚠️ [OCR-PERSISTENCE-ISSUE] ${field.label} value changed! Re-setting...`);
                                element.value = field.value;
                                element.dispatchEvent(new Event('input', { bubbles: true }));
                                element.dispatchEvent(new Event('change', { bubbles: true }));
                            }
                        }
                    }
                });
            }, 500);
            
            // Mark OCR as completed successfully
            isOCRProcessing = false;
            hasOCRCompleted = true;
            console.log('[OCR-COMPLETE] All fields autofilled successfully');

            if (icon) {
                icon.className = 'fas fa-check-circle text-green-500 mr-2';
                statusEl.classList.remove('text-blue-600');
                statusEl.classList.add('text-green-600');
            }

            // Show success modal with extracted data
            showOCRResultModal(true, {
                name: data.name,
                dob: data.dob,
                expiry: data.expiry,
                license_number: data.license_number,
                address: data.address,
                raw_text: data.raw_text
            });
        } else {
            // Mark OCR as completed (even if failed, so user can manually fill)
            isOCRProcessing = false;
            hasOCRCompleted = true;
            
            if (icon) {
                icon.className = 'fas fa-exclamation-circle text-yellow-500 mr-2';
                statusEl.classList.remove('text-blue-600');
                statusEl.classList.add('text-yellow-600');
            }

            const errorMsg = (data && data.error) ? data.error : 'Could not extract information. Please enter manually.';
            
            // Show error modal
            showOCRResultModal(false, {
                error: errorMsg,
                raw_text: data.raw_text || null,
                install_required: data.install_required || false
            });
        }
    } catch (err) {
        // Mark OCR as completed (even if failed, so user can manually fill)
        isOCRProcessing = false;
        hasOCRCompleted = true;
        
        // Close the loading overlay on error
        closeOCRLoadingOverlay();
        
        if (icon) {
            icon.className = 'fas fa-exclamation-circle text-red-500 mr-2';
            statusEl.classList.remove('text-blue-600');
            statusEl.classList.add('text-red-600');
        }

        // Show error modal
        showOCRResultModal(false, {
            error: 'OCR request failed. Please try again or enter information manually.',
            technical_error: err.message
        });
        console.error('OCR error', err);
    }
}

// Show OCR result modal
function showOCRResultModal(success, data) {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4';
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
                            <h3 class="text-xl font-bold text-gray-900">Information Auto-Filled Successfully!</h3>
                            <p class="text-sm text-gray-600 mt-1">Your driver's license has been scanned and the following information was extracted:</p>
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
                                    <p class="text-sm font-medium text-gray-500 flex items-center">
                                        Address
                                        ${data.address_verified ? '<span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800"><i class="fas fa-check-circle mr-1"></i>AI Verified</span>' : ''}
                                    </p>
                                    <p class="text-base font-semibold text-gray-900">${escapeHtml(data.address)}</p>
                                    ${data.address_verified && data.address_original && data.address_original !== data.address ? `
                                        <p class="text-xs text-gray-500 mt-1">
                                            <i class="fas fa-magic mr-1"></i>AI corrected from: <span class="line-through">${escapeHtml(data.address_original)}</span>
                                        </p>
                                    ` : ''}
                                </div>
                            </div>
                        ` : ''}
                    </div>
                    
                    ${data.address_verified && data.address_changes && data.address_changes.length > 0 ? `
                        <div class="bg-gradient-to-r from-indigo-50 to-purple-50 border border-indigo-200 rounded-lg p-4">
                            <div class="flex items-start">
                                <div class="flex-shrink-0 w-10 h-10 bg-indigo-500 rounded-full flex items-center justify-center mr-3">
                                    <i class="fas fa-magic text-white"></i>
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-semibold text-indigo-900 flex items-center">
                                        AI Address Verification
                                        <span class="ml-2 inline-flex items-center px-2 py-1 rounded-full text-xs font-bold bg-green-500 text-white">
                                            <i class="fas fa-check mr-1"></i>Corrected
                                        </span>
                                    </p>
                                    <p class="text-sm text-indigo-700 mt-1">
                                        OpenAI detected and corrected OCR errors in your address for accuracy.
                                    </p>
                                </div>
                            </div>
                        </div>
                    ` : ''}
                    
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <div class="flex items-start">
                            <i class="fas fa-info-circle text-blue-600 mr-3 mt-1"></i>
                            <div>
                                <p class="text-sm font-medium text-blue-900">Please verify the information</p>
                                <p class="text-sm text-blue-700 mt-1">Make sure all extracted information is correct. You can edit any field before submitting your application.</p>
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
                        <i class="fas fa-check mr-2"></i>Continue with Application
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
                    
                    ${data.install_required ? `
                        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                            <div class="flex items-start">
                                <i class="fas fa-download text-blue-600 mr-3 mt-1"></i>
                                <div>
                                    <p class="text-sm font-medium text-blue-900">Installation Required</p>
                                    <p class="text-sm text-blue-700 mt-2">Tesseract OCR needs to be installed on this server:</p>
                                    <ol class="text-sm text-blue-700 mt-2 space-y-1 list-decimal list-inside">
                                        <li>Download from: <a href="https://github.com/UB-Mannheim/tesseract/wiki" target="_blank" class="underline font-medium">Tesseract Installer</a></li>
                                        <li>Run the installer and note the installation path</li>
                                        <li>Add Tesseract to system PATH environment variable</li>
                                        <li>Restart your web server</li>
                                    </ol>
                                    <p class="text-xs text-blue-600 mt-2 italic">Or use Chocolatey: <code class="bg-blue-100 px-1 rounded">choco install tesseract -y</code></p>
                                </div>
                            </div>
                        </div>
                    ` : ''}
                    
                    ${data.raw_text ? `
                        <details class="mt-4">
                            <summary class="cursor-pointer text-sm font-medium text-gray-700 hover:text-primary">View Raw OCR Text</summary>
                            <div class="mt-2 p-3 bg-gray-100 rounded text-xs text-gray-600 font-mono whitespace-pre-wrap max-h-40 overflow-y-auto">${escapeHtml(data.raw_text)}</div>
                        </details>
                    ` : ''}
                    
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                        <div class="flex items-start">
                            <i class="fas fa-lightbulb text-yellow-600 mr-3 mt-1"></i>
                            <div>
                                <p class="text-sm font-medium text-yellow-900">What to do next:</p>
                                <ul class="text-sm text-yellow-700 mt-2 space-y-1 list-disc list-inside">
                                    <li>Manually enter your information in the form fields below</li>
                                    <li>Make sure your ID image is clear and well-lit</li>
                                    <li>Try uploading a different image if available</li>
                                    <li>Ensure the ID is a valid driver's license or government ID</li>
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
            closeOCRModal();
        }
    });
}

// Show OCR loading overlay with enhanced animations
function showOCRLoadingOverlay(documentType) {
    const overlay = document.createElement('div');
    overlay.id = 'ocrLoadingOverlay';
    overlay.className = 'fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-[60]';
    
    // Add custom styles for animations
    const style = document.createElement('style');
    style.textContent = `
        @keyframes scanLine {
            0% { top: 0%; }
            100% { top: 100%; }
        }
        
        @keyframes documentPulse {
            0%, 100% { transform: scale(1); opacity: 0.8; }
            50% { transform: scale(1.05); opacity: 1; }
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes shimmer {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }
        
        .scan-line {
            animation: scanLine 2s ease-in-out infinite;
        }
        
        .document-pulse {
            animation: documentPulse 2s ease-in-out infinite;
        }
        
        .fade-in-up {
            animation: fadeInUp 0.6s ease-out forwards;
        }
        
        .shimmer-effect {
            background: linear-gradient(
                90deg,
                transparent 0%,
                rgba(59, 130, 246, 0.3) 50%,
                transparent 100%
            );
            background-size: 200% 100%;
            animation: shimmer 2s infinite;
        }
        
        .progress-step {
            opacity: 0;
        }
        
        .progress-step.active {
            animation: fadeInUp 0.4s ease-out forwards;
        }
    `;
    document.head.appendChild(style);
    
    overlay.innerHTML = `
        <div class="bg-white rounded-lg shadow-2xl p-8 max-w-md mx-4 text-center">
            <!-- Animated Document Icon with Scanning Effect -->
            <div class="mb-6 relative">
                <div class="inline-block relative document-pulse">
                    <!-- Document Background -->
                    <div class="w-24 h-32 bg-gradient-to-br from-blue-100 to-blue-200 rounded-lg shadow-lg relative overflow-hidden">
                        <!-- Document Lines -->
                        <div class="absolute top-4 left-3 right-3 space-y-2">
                            <div class="h-2 bg-blue-300 rounded shimmer-effect"></div>
                            <div class="h-2 bg-blue-300 rounded shimmer-effect" style="animation-delay: 0.1s;"></div>
                            <div class="h-2 bg-blue-300 rounded shimmer-effect" style="animation-delay: 0.2s;"></div>
                            <div class="h-2 bg-blue-300 rounded shimmer-effect" style="animation-delay: 0.3s;"></div>
                        </div>
                        
                        <!-- Scanning Line Effect -->
                        <div class="absolute left-0 right-0 h-1 bg-blue-500 shadow-lg shadow-blue-500/50 scan-line" style="filter: blur(1px);"></div>
                    </div>
                    
                    <!-- Orbiting Icons -->
                    <div class="absolute -top-2 -right-2 w-10 h-10 bg-blue-500 rounded-full flex items-center justify-center shadow-lg animate-pulse">
                        <i class="fas fa-eye text-white text-sm"></i>
                    </div>
                    <div class="absolute -bottom-2 -left-2 w-10 h-10 bg-green-500 rounded-full flex items-center justify-center shadow-lg animate-pulse" style="animation-delay: 0.3s;">
                        <i class="fas fa-check text-white text-sm"></i>
                    </div>
                </div>
            </div>
            
            <!-- Title with Icon -->
            <h3 class="text-xl font-bold text-gray-900 mb-2 flex items-center justify-center">
                <svg class="animate-spin h-5 w-5 mr-2 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                Processing ${documentType}
            </h3>
            <p class="text-gray-600 mb-6">Extracting information from your document...</p>
            
            <!-- Progress Steps with Sequential Animation -->
            <div class="space-y-3 mb-6">
                <div class="progress-step" id="step1" style="animation-delay: 0.2s;">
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
                
                <div class="progress-step" id="step2" style="animation-delay: 0.4s;">
                    <div class="flex items-center justify-center p-3 bg-purple-50 rounded-lg border border-purple-200">
                        <div class="w-8 h-8 bg-purple-500 rounded-full flex items-center justify-center mr-3 shadow-sm">
                            <i class="fas fa-brain text-white text-sm"></i>
                        </div>
                        <div class="flex-1 text-left">
                            <p class="text-sm font-semibold text-gray-800">AI Text Recognition</p>
                            <p class="text-xs text-gray-500">Analyzing with OCR engine...</p>
                        </div>
                        <div class="flex space-x-1">
                            <div class="w-1.5 h-1.5 bg-purple-500 rounded-full animate-bounce"></div>
                            <div class="w-1.5 h-1.5 bg-purple-500 rounded-full animate-bounce" style="animation-delay: 0.1s;"></div>
                            <div class="w-1.5 h-1.5 bg-purple-500 rounded-full animate-bounce" style="animation-delay: 0.2s;"></div>
                        </div>
                    </div>
                </div>
                
                <div class="progress-step" id="step3" style="animation-delay: 0.6s;">
                    <div class="flex items-center justify-center p-3 bg-green-50 rounded-lg border border-green-200">
                        <div class="w-8 h-8 bg-green-500 rounded-full flex items-center justify-center mr-3 shadow-sm">
                            <i class="fas fa-shield-check text-white text-sm"></i>
                        </div>
                        <div class="flex-1 text-left">
                            <p class="text-sm font-semibold text-gray-800">Validating Data</p>
                            <p class="text-xs text-gray-500">Verifying license information...</p>
                        </div>
                        <div class="flex space-x-1">
                            <div class="w-1.5 h-1.5 bg-green-500 rounded-full animate-bounce"></div>
                            <div class="w-1.5 h-1.5 bg-green-500 rounded-full animate-bounce" style="animation-delay: 0.1s;"></div>
                            <div class="w-1.5 h-1.5 bg-green-500 rounded-full animate-bounce" style="animation-delay: 0.2s;"></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Progress Bar -->
            <div class="w-full bg-gray-200 rounded-full h-2 mb-4 overflow-hidden">
                <div class="h-full bg-gradient-to-r from-blue-500 via-purple-500 to-green-500 rounded-full shimmer-effect" style="width: 100%;"></div>
            </div>
            
            <!-- Footer Info -->
            <div class="flex items-center justify-center space-x-2 text-gray-500">
                <i class="fas fa-clock text-blue-500"></i>
                <p class="text-xs">
                    Processing usually takes <span class="font-semibold text-gray-700">3-6 seconds</span>
                </p>
            </div>
            
            <!-- Security Badge -->
            <div class="mt-4 inline-flex items-center px-3 py-1.5 bg-gray-100 rounded-full">
                <i class="fas fa-lock text-green-600 text-xs mr-1.5"></i>
                <span class="text-xs text-gray-600 font-medium">Secure & Encrypted</span>
            </div>
        </div>
    `;
    
    document.body.appendChild(overlay);
    
    // Trigger sequential animation for progress steps
    setTimeout(() => {
        document.getElementById('step1')?.classList.add('active');
    }, 100);
    
    setTimeout(() => {
        document.getElementById('step2')?.classList.add('active');
    }, 300);
    
    setTimeout(() => {
        document.getElementById('step3')?.classList.add('active');
    }, 500);
}

// Close OCR loading overlay
function closeOCRLoadingOverlay() {
    const overlay = document.getElementById('ocrLoadingOverlay');
    if (overlay) {
        overlay.remove();
    }
}

function closeOCRModal() {
    const modal = document.getElementById('ocrResultModal');
    if (modal) {
        modal.remove();
    }
}

function retryOCR() {
    closeOCRModal();
    // Clear the id_document input so user can select a new file
    const idInput = document.getElementById('id_document');
    if (idInput) {
        removeFile('id_document');
        // Trigger click to open file picker
        setTimeout(() => {
            idInput.click();
        }, 100);
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Show expired license error alert
function showExpiredLicenseError() {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-[70] p-4';
    modal.id = 'expiredLicenseError';
    
    const modalHTML = `
        <div class="bg-white rounded-lg shadow-2xl max-w-md w-full">
            <div class="p-6 border-b border-gray-200 bg-red-50">
                <div class="flex items-center">
                    <div class="flex-shrink-0 w-12 h-12 bg-red-500 rounded-full flex items-center justify-center">
                        <i class="fas fa-times-circle text-white text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-xl font-bold text-gray-900">Expired Driver's License</h3>
                        <p class="text-sm text-gray-600 mt-1">Your application cannot be submitted</p>
                    </div>
                </div>
            </div>
            
            <div class="p-6 space-y-4">
                <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                    <div class="flex items-start">
                        <i class="fas fa-exclamation-circle text-red-600 mr-3 mt-1"></i>
                        <div>
                            <p class="text-sm font-medium text-red-900">Cannot Submit Application</p>
                            <p class="text-sm text-red-700 mt-1">Your driver's license has expired and cannot be used for vehicle pass applications. You must renew your license before applying.</p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <div class="flex items-start">
                        <i class="fas fa-info-circle text-blue-600 mr-3 mt-1"></i>
                        <div>
                            <p class="text-sm font-medium text-blue-900">What to do:</p>
                            <ul class="text-sm text-blue-700 mt-2 space-y-1 list-disc list-inside">
                                <li>Renew your driver's license at your nearest LTO branch</li>
                                <li>Once renewed, upload the new license with a valid expiration date</li>
                                <li>You can then proceed with your vehicle pass application</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="p-6 border-t border-gray-200 bg-gray-50">
                <button onclick="this.closest('.fixed').remove()" class="w-full px-6 py-3 bg-red-500 text-white font-semibold rounded-lg hover:bg-red-600 transition-colors">
                    <i class="fas fa-check mr-2"></i>I Understand
                </button>
            </div>
        </div>
    `;
    
    modal.innerHTML = modalHTML;
    document.body.appendChild(modal);
    
    // Close on background click
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.remove();
        }
    });
}

// Show loading overlay during form submission
function showLoadingOverlay() {
    const overlay = document.createElement('div');
    overlay.id = 'submissionLoadingOverlay';
    overlay.className = 'fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50';
    overlay.innerHTML = `
        <div class="bg-white rounded-lg shadow-2xl p-8 max-w-md mx-4 text-center">
            <div class="mb-4">
                <div class="inline-block animate-spin rounded-full h-16 w-16 border-4 border-primary border-t-transparent"></div>
            </div>
            <h3 class="text-xl font-semibold text-gray-900 mb-2">Uploading Your Application</h3>
            <p class="text-gray-600 mb-4">Please wait while we process your documents...</p>
            <div class="space-y-2 text-sm text-gray-500">
                <div class="flex items-center justify-center">
                    <i class="fas fa-file-upload text-primary mr-2"></i>
                    <span>Uploading 4 documents</span>
                </div>
                <div class="flex items-center justify-center">
                    <i class="fas fa-shield-alt text-primary mr-2"></i>
                    <span>Validating information</span>
                </div>
                <div class="flex items-center justify-center">
                    <i class="fas fa-check-circle text-primary mr-2"></i>
                    <span>Creating your application</span>
                </div>
            </div>
            <p class="text-xs text-gray-400 mt-4">
                <i class="fas fa-info-circle mr-1"></i>
                This may take a few moments. Please do not close this window.
            </p>
        </div>
    `;
    document.body.appendChild(overlay);
}

// Global flag to track OCR processing state
let isOCRProcessing = false;
let hasOCRCompleted = false;

// Security: Track OCR-verified field values
let ocrVerifiedData = {
    applicant_name: null,
    applicant_dob: null,
    id_expiry: null,
    license_number: null,
    address: null
};

// Security monitoring interval ID (to stop on form submission)
let securityMonitorInterval = null;

// Store observers and input handlers for cleanup
let securityObservers = [];
let securityInputHandlers = [];

// Security: List of all secured personal information fields
const SECURE_PERSONAL_FIELDS = [
    { id: 'applicant_name', verifiedId: 'applicant_name_verified', label: 'Full Name' },
    { id: 'applicant_dob', verifiedId: 'applicant_dob_verified', label: 'Date of Birth' },
    { id: 'id_expiry', verifiedId: 'id_expiry_verified', label: 'ID Expiration Date' },
    { id: 'license_number', verifiedId: 'license_number_verified', label: 'License Number' },
    { id: 'address', verifiedId: 'address_verified', label: 'Address' }
];

// Security: Monitor all personal information fields for tampering
function monitorSecureFields() {
    console.log('🔒 [SECURITY] Initializing secure field monitoring for all personal information fields...');
    
    SECURE_PERSONAL_FIELDS.forEach(fieldConfig => {
        const field = document.getElementById(fieldConfig.id);
        const verifiedField = document.getElementById(fieldConfig.verifiedId);
        
        if (!field) {
            console.warn(`⚠️ [SECURITY] Field not found: ${fieldConfig.id}`);
            return;
        }
        
        // Create a MutationObserver to detect attribute changes
        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.type === 'attributes') {
                    // If someone tries to remove readonly attribute
                    if (!field.hasAttribute('readonly')) {
                        console.warn(`🚨 [SECURITY] Attempt to remove readonly from ${fieldConfig.label}!`);
                        field.setAttribute('readonly', 'readonly');
                    }
                    
                    // If someone tries to change the value
                    const currentValue = field.value;
                    const verifiedValue = verifiedField ? verifiedField.value : null;
                    
                    if (verifiedValue && currentValue !== verifiedValue) {
                        console.error(`🚨 [SECURITY] ${fieldConfig.label} tampering detected!`);
                        // Restore original value
                        field.value = verifiedValue;
                    }
                }
            });
        });
        
        // Observe the field for attribute changes
        observer.observe(field, {
            attributes: true,
            attributeOldValue: true
        });
        
        // Store observer for later cleanup
        securityObservers.push({ observer, field });
        
        // Also monitor for direct value changes via input event
        const inputHandler = function() {
            const verifiedValue = verifiedField ? verifiedField.value : null;
            if (verifiedValue && this.value !== verifiedValue) {
                console.error(`🚨 [SECURITY] ${fieldConfig.label} manual change attempt blocked!`);
                this.value = verifiedValue;
            }
        };
        field.addEventListener('input', inputHandler);
        
        // Store handler for later cleanup
        securityInputHandlers.push({ field, handler: inputHandler });
        
        console.log(`✅ [SECURITY] Monitoring active for: ${fieldConfig.label}`);
    });
    
    // Periodic validation check (every 2 seconds) - store interval ID to clear on submit
    securityMonitorInterval = setInterval(function() {
        // Stop checking if form is being submitted or page is navigating away
        if (document.getElementById('submissionLoadingOverlay')) {
            return;
        }
        
        SECURE_PERSONAL_FIELDS.forEach(fieldConfig => {
            const field = document.getElementById(fieldConfig.id);
            const verifiedField = document.getElementById(fieldConfig.verifiedId);
            
            if (!field || !verifiedField) return;
            
            const currentValue = field.value;
            const verifiedValue = verifiedField.value;
            
            if (verifiedValue && currentValue !== verifiedValue) {
                console.error(`🚨 [SECURITY] Periodic check: ${fieldConfig.label} tampering detected!`);
                field.value = verifiedValue;
            }
            
            // Ensure readonly attribute is still present
            if (!field.hasAttribute('readonly')) {
                field.setAttribute('readonly', 'readonly');
            }
        });
    }, 2000);
    
    console.log('✅ [SECURITY] Secure field monitoring activated for all personal information fields');
}

// Stop security monitoring (called before form submission or when unlocking fields)
function stopSecurityMonitoring() {
    // Clear interval
    if (securityMonitorInterval) {
        clearInterval(securityMonitorInterval);
        securityMonitorInterval = null;
        console.log('🔓 [SECURITY] Security interval cleared');
    }
    
    // Disconnect all MutationObservers
    securityObservers.forEach(item => {
        item.observer.disconnect();
        console.log('🔓 [SECURITY] Observer disconnected for field');
    });
    securityObservers = [];
    
    // Remove all input event handlers
    securityInputHandlers.forEach(item => {
        item.field.removeEventListener('input', item.handler);
        console.log('🔓 [SECURITY] Input handler removed for field');
    });
    securityInputHandlers = [];
    
    console.log('🔓 [SECURITY] All security monitoring stopped');
}


// Hook file input change for ID document OCR
const idDocumentInput = document.getElementById('id_document');
if (idDocumentInput) {
    idDocumentInput.addEventListener('change', function(e) {
        if (this.files && this.files[0]) {
            isOCRProcessing = true;
            hasOCRCompleted = false;
            processIDScanFile(this.files[0]);
        }
        updateSubmitButtonState();
    });
}

// CR Document OCR variables
let isCROCRProcessing = false;
let hasCROCRCompleted = false;
let crOCRVerifiedData = null;
const crOcrEndpoint = '<?= base_url("student/vehicle-pass/process-cr-ocr") ?>';

// Hook file input change for CR document OCR
const crDocumentInput = document.getElementById('cr_document');
if (crDocumentInput) {
    crDocumentInput.addEventListener('change', function(e) {
        if (this.files && this.files[0]) {
            isCROCRProcessing = true;
            hasCROCRCompleted = false;
            processCRScanFile(this.files[0]);
        }
        updateSubmitButtonState();
    });
}

/**
 * Process CR document OCR scan and auto-fill vehicle information fields
 * Locks: plate_number, vehicle_year, vehicle_make fields after successful OCR
 */
async function processCRScanFile(file) {
    // Show animated scanning modal immediately
    showOCRLoadingOverlay('Certificate of Registration (CR)');
    
    const statusEl = document.getElementById('cr_status');
    const icon = statusEl ? statusEl.querySelector('i') : null;
    if (icon) {
        icon.className = 'fas fa-spinner fa-spin text-blue-500 mr-2';
        statusEl.classList.remove('text-gray-600');
        statusEl.classList.add('text-blue-600');
    }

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
        console.log('[CR-OCR-FETCH] Response OK?', resp.ok);

        const data = await resp.json();
        
        // Close the loading overlay
        closeOCRLoadingOverlay();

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
            
            // Store verified data for security monitoring
            crOCRVerifiedData = {
                plate_number: data.plate_number,
                year_model: data.year_model,
                make: data.make
            };
            
            // Enhanced autofill with verification (no locking - user can edit if needed)
            const fieldsToFill = [
                { id: 'plate_number', value: data.plate_number, label: 'Plate Number', lock: false },
                { id: 'vehicle_year', value: data.year_model, label: 'Vehicle Year', lock: false },
                { id: 'vehicle_make', value: data.make, label: 'Vehicle Make', lock: false },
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
                            element.classList.remove('border-stroke');
                            element.dataset.ocrVerified = 'true';
                            element.dataset.ocrValue = field.value;
                            autofillResults.locked.push(field.label);
                            
                            // Add lock icon indicator to the field
                            const fieldContainer = element.parentElement;
                            let lockIndicator = fieldContainer.querySelector('.cr-ocr-lock');
                            if (!lockIndicator) {
                                lockIndicator = document.createElement('div');
                                lockIndicator.className = 'cr-ocr-lock absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none';
                                lockIndicator.innerHTML = '<i class="fas fa-lock text-green-500" title="OCR Verified"></i>';
                                fieldContainer.style.position = 'relative';
                                fieldContainer.appendChild(lockIndicator);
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
            
            // Fields are now editable - no need to monitor for tampering
            // User can modify autofilled values if needed
            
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

            if (icon) {
                icon.className = 'fas fa-check-circle text-green-500 mr-2';
                statusEl.classList.remove('text-blue-600');
                statusEl.classList.add('text-green-600');
            }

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
            
            if (icon) {
                icon.className = 'fas fa-exclamation-circle text-yellow-500 mr-2';
                statusEl.classList.remove('text-blue-600');
                statusEl.classList.add('text-yellow-600');
            }

            const errorMsg = (data && data.message) ? data.message : 'Could not extract vehicle information. Please enter manually.';
            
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
        closeOCRLoadingOverlay();
        
        if (icon) {
            icon.className = 'fas fa-exclamation-circle text-red-500 mr-2';
            statusEl.classList.remove('text-blue-600');
            statusEl.classList.add('text-red-600');
        }

        // Show error modal
        showCROCRResultModal(false, {
            error: 'CR OCR request failed. Please try again or enter vehicle information manually.',
            technical_error: err.message
        });
        console.error('CR OCR error', err);
    }
}

/**
 * Show CR OCR result modal (success or error)
 */
function showCROCRResultModal(success, data) {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4';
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
                            <h3 class="text-xl font-bold text-gray-900">Vehicle Info Auto-Filled!</h3>
                            <p class="text-sm text-gray-600 mt-1">Your CR has been scanned and vehicle information was extracted:</p>
                        </div>
                    </div>
                </div>
                
                <div class="p-6 space-y-4">
                    <div class="bg-gray-50 rounded-lg p-4 space-y-3">
                        ${data.plate_number ? `
                            <div class="flex items-start">
                                <i class="fas fa-id-badge text-primary mr-3 mt-1"></i>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-500">Plate Number</p>
                                    <p class="text-base font-semibold text-gray-900">${escapeHtml(data.plate_number)}</p>
                                </div>
                            </div>
                        ` : ''}
                        
                        ${data.year_model ? `
                            <div class="flex items-start">
                                <i class="fas fa-calendar-alt text-primary mr-3 mt-1"></i>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-500">Year Model</p>
                                    <p class="text-base font-semibold text-gray-900">${escapeHtml(data.year_model)}</p>
                                </div>
                            </div>
                        ` : ''}
                        
                        ${data.make ? `
                            <div class="flex items-start">
                                <i class="fas fa-industry text-primary mr-3 mt-1"></i>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-500">Manufacturer</p>
                                    <p class="text-base font-semibold text-gray-900">${escapeHtml(data.make)}</p>
                                </div>
                            </div>
                        ` : ''}
                        
                        ${data.series ? `
                            <div class="flex items-start">
                                <i class="fas fa-car-side text-primary mr-3 mt-1"></i>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-500">Model/Series</p>
                                    <p class="text-base font-semibold text-gray-900">${escapeHtml(data.series)}</p>
                                </div>
                            </div>
                        ` : ''}
                        
                        ${data.body_type ? `
                            <div class="flex items-start">
                                <i class="fas fa-shapes text-primary mr-3 mt-1"></i>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-500">Body Type</p>
                                    <p class="text-base font-semibold text-gray-900">${escapeHtml(data.body_type)}</p>
                                </div>
                            </div>
                        ` : ''}
                        
                        ${data.confidence ? `
                            <div class="flex items-start">
                                <i class="fas fa-chart-line text-primary mr-3 mt-1"></i>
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
                    
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <div class="flex items-start">
                            <i class="fas fa-info-circle text-blue-600 mr-3 mt-1"></i>
                            <div>
                                <p class="text-sm font-medium text-blue-900">Fields are editable</p>
                                <p class="text-sm text-blue-700 mt-1">
                                    All vehicle information fields have been auto-filled but remain editable. 
                                    You can modify any field if needed before submitting your application.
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
                            <li>Enter the vehicle information manually below</li>
                        </ul>
                    </div>
                </div>
                
                <div class="p-6 border-t border-gray-200">
                    <button onclick="closeCROCRModal()" class="w-full px-6 py-3 bg-yellow-500 text-white font-semibold rounded-lg hover:bg-yellow-600 transition-colors">
                        <i class="fas fa-edit mr-2"></i>I'll Enter Manually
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
 * Monitor CR OCR-verified fields for tampering
 */
// Store CR observers and input handlers for cleanup
let crSecurityObservers = [];
let crSecurityInputHandlers = [];

function monitorCRSecureFields() {
    const secureFields = ['plate_number', 'vehicle_year', 'vehicle_make'];
    
    secureFields.forEach(fieldId => {
        const field = document.getElementById(fieldId);
        if (!field || field.dataset.ocrVerified !== 'true') return;
        
        const originalValue = field.dataset.ocrValue;
        
        // Monitor for input changes
        const inputHandler = function(e) {
            if (this.dataset.ocrVerified === 'true' && originalValue) {
                console.warn(`🚨 [CR-SECURITY] Attempt to modify ${fieldId} blocked!`);
                this.value = originalValue;
                showCRTamperWarning(fieldId);
            }
        };
        field.addEventListener('input', inputHandler);
        crSecurityInputHandlers.push({ field, handler: inputHandler });
        
        // Monitor for attribute changes
        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.type === 'attributes') {
                    if (!field.hasAttribute('readonly') && field.dataset.ocrVerified === 'true') {
                        console.warn(`🚨 [CR-SECURITY] Readonly removal attempt on ${fieldId} blocked!`);
                        field.setAttribute('readonly', 'readonly');
                    }
                }
            });
        });
        
        observer.observe(field, { attributes: true });
        crSecurityObservers.push({ observer, field });
    });
    
    console.log('✅ [CR-SECURITY] CR secure field monitoring activated');
}

/**
 * Stop CR security monitoring (called when unlocking plate number field)
 */
function stopCRSecurityMonitoring() {
    // Disconnect all CR MutationObservers
    crSecurityObservers.forEach(item => {
        item.observer.disconnect();
        console.log('🔓 [CR-SECURITY] Observer disconnected');
    });
    crSecurityObservers = [];
    
    // Remove all CR input event handlers
    crSecurityInputHandlers.forEach(item => {
        item.field.removeEventListener('input', item.handler);
        // Clear OCR verification flags
        item.field.dataset.ocrVerified = 'false';
        console.log('🔓 [CR-SECURITY] Input handler removed');
    });
    crSecurityInputHandlers = [];
    
    console.log('🔓 [CR-SECURITY] All CR security monitoring stopped');
}

/**
 * Show CR tampering warning
 */
function showCRTamperWarning(fieldId) {
    const fieldNames = {
        'plate_number': 'Plate Number',
        'vehicle_year': 'Vehicle Year',
        'vehicle_make': 'Vehicle Manufacturer'
    };
    
    const fieldName = fieldNames[fieldId] || fieldId;
    
    // Check if warning already exists
    if (document.querySelector('.cr-tamper-warning')) return;
    
    const warning = document.createElement('div');
    warning.className = 'cr-tamper-warning fixed top-4 right-4 bg-red-500 text-white px-6 py-4 rounded-lg shadow-xl z-50 max-w-sm';
    warning.innerHTML = `
        <div class="flex items-start">
            <i class="fas fa-shield-alt mr-3 mt-1"></i>
            <div>
                <p class="font-semibold">Field Protected</p>
                <p class="text-sm mt-1">The <strong>${fieldName}</strong> field is locked because it was extracted from your CR document via OCR.</p>
                <p class="text-sm mt-1">To change this, please re-upload your CR document.</p>
            </div>
        </div>
    `;
    
    document.body.appendChild(warning);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (warning.parentNode) {
            warning.remove();
        }
    }, 5000);
}

// Note: OR and CR plate number OCR removed - users will manually enter plate number

// =====================================================
// EDIT LOCKED FIELDS FUNCTIONALITY
// =====================================================

let personalFieldsUnlocked = false;
let plateFieldUnlocked = false;

/**
 * Show warning modal before allowing edit of locked fields
 * @param {string} type - 'personal' for personal info fields, 'plate' for plate number
 */
function showEditWarningModal(type) {
    const modalTitle = type === 'personal' ? 'Edit Personal Info' : 'Edit Plate Number';
    
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-60 flex items-center justify-center z-50 p-4';
    modal.id = 'editWarningModal';
    
    modal.innerHTML = `
        <div class="bg-white rounded-lg shadow-xl max-w-xs w-full">
            <div class="p-3 border-b border-gray-200 bg-red-50">
                <div class="flex items-center">
                    <div class="flex-shrink-0 w-8 h-8 bg-red-500 rounded-full flex items-center justify-center">
                        <i class="fas fa-exclamation-triangle text-white text-sm"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-bold text-gray-900">${modalTitle}</h3>
                    </div>
                </div>
            </div>
            
            <div class="p-3 space-y-2">
                <div class="bg-yellow-50 border border-yellow-300 rounded p-2">
                    <p class="text-xs text-yellow-800">
                        <i class="fas fa-exclamation-circle mr-1"></i>
                        <strong>Warning:</strong> Editing may cause rejection if info doesn't match your documents.
                    </p>
                </div>
                
                <div class="text-xs text-gray-600 space-y-1">
                    <p><i class="fas fa-times-circle text-red-500 mr-1"></i>May not match official documents</p>
                    <p><i class="fas fa-times-circle text-red-500 mr-1"></i>GSU will verify against uploads</p>
                </div>
                
                <label class="flex items-start p-2 bg-gray-50 rounded cursor-pointer hover:bg-gray-100">
                    <input type="checkbox" id="editConfirmCheckbox" class="h-4 w-4 mt-0.5 text-red-500 rounded border-gray-300 focus:ring-red-400">
                    <span class="ml-2 text-xs text-gray-700">I understand and accept the risks</span>
                </label>
            </div>
            
            <div class="p-3 border-t border-gray-200 flex gap-2">
                <button onclick="closeEditWarningModal()" 
                        class="flex-1 px-3 py-2 bg-gray-200 text-gray-700 text-xs font-medium rounded hover:bg-gray-300 transition-colors">
                    Cancel
                </button>
                <button onclick="confirmUnlockFields('${type}')" id="confirmUnlockBtn"
                        class="flex-1 px-3 py-2 bg-red-500 text-white text-xs font-medium rounded transition-colors opacity-50 cursor-not-allowed" disabled>
                    <i class="fas fa-unlock mr-1"></i>Unlock
                </button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    // Enable confirm button only when checkbox is checked
    const checkbox = document.getElementById('editConfirmCheckbox');
    const confirmBtn = document.getElementById('confirmUnlockBtn');
    
    checkbox.addEventListener('change', function() {
        if (this.checked) {
            confirmBtn.disabled = false;
            confirmBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            confirmBtn.classList.add('hover:bg-red-600');
        } else {
            confirmBtn.disabled = true;
            confirmBtn.classList.add('opacity-50', 'cursor-not-allowed');
            confirmBtn.classList.remove('hover:bg-red-600');
        }
    });
    
    // Close on background click
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeEditWarningModal();
        }
    });
}

/**
 * Close edit warning modal
 */
function closeEditWarningModal() {
    const modal = document.getElementById('editWarningModal');
    if (modal) {
        modal.remove();
    }
}

/**
 * Confirm unlock and enable editing of locked fields
 * @param {string} type - 'personal' or 'plate'
 */
function confirmUnlockFields(type) {
    closeEditWarningModal();
    
    if (type === 'personal') {
        unlockPersonalInfoFields();
    } else if (type === 'plate') {
        unlockPlateNumberField();
    }
    
    // Show success notification
    showUnlockSuccessNotification(type);
}

/**
 * Unlock all personal information fields for editing
 */
function unlockPersonalInfoFields() {
    const personalFields = [
        { id: 'applicant_name', label: 'Full Name' },
        { id: 'applicant_dob', label: 'Date of Birth' },
        { id: 'id_expiry', label: 'ID Expiration Date' },
        { id: 'license_number', label: 'License Number' },
        { id: 'address', label: 'Address' }
    ];
    
    personalFields.forEach(field => {
        const element = document.getElementById(field.id);
        if (element) {
            // Remove readonly attribute
            element.removeAttribute('readonly');
            
            // CRITICAL: Set inline event handler properties to null (removeAttribute alone doesn't work)
            element.onfocus = null;
            element.onkeydown = null;
            element.onpaste = null;
            element.oncopy = null;
            element.oncut = null;
            element.ondrop = null;
            
            // Also remove the attributes for cleanup
            element.removeAttribute('onfocus');
            element.removeAttribute('onkeydown');
            element.removeAttribute('onpaste');
            element.removeAttribute('oncopy');
            element.removeAttribute('oncut');
            element.removeAttribute('ondrop');
            
            // Update styling to indicate editable state
            element.classList.remove('bg-blue-50', 'border-blue-300', 'cursor-not-allowed');
            element.classList.add('bg-yellow-50', 'border-yellow-400');
            element.style.cursor = 'text';
            
            // Update lock icon to unlocked
            const container = element.closest('.relative');
            if (container) {
                const lockIcon = container.querySelector('.pointer-events-none i');
                if (lockIcon) {
                    lockIcon.className = 'fas fa-unlock text-yellow-500';
                }
            }
            
            // Update the badge label
            const labelContainer = element.closest('.mt-4') || element.closest('div');
            if (labelContainer) {
                const badge = labelContainer.querySelector('.bg-blue-100');
                if (badge) {
                    badge.className = badge.className.replace('bg-blue-100 text-blue-800', 'bg-yellow-100 text-yellow-800');
                    badge.innerHTML = '<i class="fas fa-unlock mr-1 text-xs"></i>Manually Editable';
                }
            }
            
            console.log(`✅ [UNLOCK] Unlocked field: ${field.label}`);
        }
    });
    
    // Stop security monitoring for these fields
    stopSecurityMonitoring();
    
    // Show warning banner
    const warningBanner = document.getElementById('editWarningBanner');
    if (warningBanner) {
        warningBanner.classList.remove('hidden');
    }
    
    // Update the edit button
    const editBtn = document.getElementById('editPersonalInfoBtn');
    if (editBtn) {
        editBtn.innerHTML = '<i class="fas fa-check mr-2"></i>Fields Unlocked';
        editBtn.classList.remove('bg-red-500', 'hover:bg-red-600');
        editBtn.classList.add('bg-yellow-500', 'cursor-default');
        editBtn.onclick = null;
    }
    
    personalFieldsUnlocked = true;
    console.log('🔓 [UNLOCK] All personal information fields are now editable');
}

/**
 * Unlock plate number field for editing
 */
function unlockPlateNumberField() {
    // Stop CR security monitoring first
    stopCRSecurityMonitoring();
    
    const plateField = document.getElementById('plate_number');
    if (plateField) {
        // Clear OCR verification data
        plateField.dataset.ocrVerified = 'false';
        plateField.dataset.ocrValue = '';
        
        // Remove readonly attribute
        plateField.removeAttribute('readonly');
        
        // CRITICAL: Set inline event handler properties to null (removeAttribute alone doesn't work)
        plateField.onfocus = null;
        plateField.onkeydown = null;
        plateField.onpaste = null;
        plateField.oncopy = null;
        plateField.oncut = null;
        plateField.ondrop = null;
        
        // Also remove the attributes for cleanup
        plateField.removeAttribute('onfocus');
        plateField.removeAttribute('onkeydown');
        plateField.removeAttribute('onpaste');
        plateField.removeAttribute('oncopy');
        plateField.removeAttribute('oncut');
        plateField.removeAttribute('ondrop');
        
        // Update styling to indicate editable state
        plateField.classList.remove('bg-green-50', 'border-green-300', 'cursor-not-allowed');
        plateField.classList.add('bg-yellow-50', 'border-yellow-400');
        plateField.style.cursor = 'text';
        
        // Update lock icon
        const lockIcon = document.getElementById('plateNumberLockIcon');
        if (lockIcon) {
            lockIcon.innerHTML = '<i class="fas fa-unlock text-yellow-500"></i>';
        }
        
        // Update badge
        const badge = document.getElementById('plateNumberLockBadge');
        if (badge) {
            badge.className = 'ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-yellow-100 text-yellow-800';
            badge.innerHTML = '<i class="fas fa-unlock mr-1 text-xs"></i>Manually Editable';
        }
        
        // Toggle info messages
        const lockedInfo = document.getElementById('plateNumberLockedInfo');
        const unlockedWarning = document.getElementById('plateNumberUnlockedWarning');
        if (lockedInfo) lockedInfo.classList.add('hidden');
        if (unlockedWarning) unlockedWarning.classList.remove('hidden');
        
        // Update edit button
        const editBtn = document.getElementById('editPlateNumberBtn');
        if (editBtn) {
            editBtn.innerHTML = '<i class="fas fa-check mr-1"></i>Unlocked';
            editBtn.classList.remove('bg-red-500', 'hover:bg-red-600');
            editBtn.classList.add('bg-yellow-500', 'cursor-default');
            editBtn.onclick = null;
        }
        
        plateFieldUnlocked = true;
        console.log('🔓 [UNLOCK] Plate number field is now editable');
    }
}

/**
 * Show success notification after unlocking fields
 * @param {string} type - 'personal' or 'plate'
 */
function showUnlockSuccessNotification(type) {
    const fieldName = type === 'personal' ? 'Personal Information' : 'Plate Number';
    
    const notification = document.createElement('div');
    notification.className = 'fixed top-4 right-4 bg-yellow-500 text-white px-6 py-4 rounded-lg shadow-xl z-50 max-w-sm animate-pulse';
    notification.innerHTML = `
        <div class="flex items-start">
            <i class="fas fa-unlock-alt mr-3 mt-1 text-xl"></i>
            <div>
                <p class="font-bold">Fields Unlocked</p>
                <p class="text-sm mt-1">${fieldName} fields are now editable.</p>
                <p class="text-xs mt-2 opacity-90">Remember: Changes may affect your application approval.</p>
            </div>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.classList.add('opacity-0', 'transition-opacity', 'duration-300');
            setTimeout(() => notification.remove(), 300);
        }
    }, 5000);
}

</script>

<!-- ID Camera Capture Script -->
<script src="<?= base_url('assets/js/id-camera-capture.js') ?>"></script>

<!-- CR Camera Capture Script -->
<script src="<?= base_url('assets/js/cr-camera-capture.js') ?>"></script>

<?= $this->endSection() ?>