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
                <p class="text-bodydark">Upload your documents, review the autofilled details, and apply for CSPC campus access.</p>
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
    <form id="vehicle-pass-form" data-return-url="<?= base_url('student/vehicle-pass') ?>" action="<?= base_url('student/vehicle-pass/store') ?>" method="POST" enctype="multipart/form-data" class="space-y-6">
        <?= csrf_field() ?>

        <!-- Document Upload -->
        <div class="bg-white rounded-lg shadow-card border border-stroke">
            <div class="p-6 border-b border-stroke">
                <h2 class="text-title-sm font-semibold text-black">
                    <i class="fas fa-upload text-primary mr-2"></i>Document Upload
                </h2>
                <p class="text-sm text-bodydark mt-1">Upload clear copies of the required documents. Scan your license, OR and old or new CR as often as needed. Review the suggested details and any OR/CR differences before submitting.</p>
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

                </div>
                <div class="mt-3 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                        <p class="text-sm font-medium text-blue-800">Upload your driver’s license for optional autofill. Every field is editable, and you can enter missing details manually.</p>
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
                                    <i class="fas fa-pen mr-1 text-xs"></i>Editable · ID suggestion
                                </span>
                            </label>
                            <div class="relative">
                                <input type="text" name="applicant_name" id="applicant_name" required
                                       data-profile-default="<?= esc(session()->get('student_name') ?? '') ?>"
                                       value="<?= esc(old('applicant_name', session()->get('student_name') ?? '')) ?>"
                                       placeholder="Enter full name or upload your license"
                                       class="w-full px-4 py-3 border-2 border-blue-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent"
                                       title="You can edit this value before submitting">
                            </div>
                        </div>
                        <div class="mt-4">
                            <label for="applicant_dob" class="block text-sm font-medium text-black mb-2">
                                Date of Birth <span class="text-meta-1">*</span>
                                <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">
                                    <i class="fas fa-pen mr-1 text-xs"></i>Editable · ID suggestion
                                </span>
                            </label>
                            <div class="relative">
                                <input type="date" name="applicant_dob" id="applicant_dob" required
                                       value="<?= esc(old('applicant_dob', '')) ?>"
                                       class="w-full px-4 py-3 border-2 border-blue-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent"
                                       title="You can edit this value before submitting">
                            </div>
                        </div>
                        <div class="mt-4">
                            <label for="id_expiry" class="block text-sm font-medium text-black mb-2">
                                License Expiration Date <span class="text-meta-1">*</span>
                                <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">
                                    <i class="fas fa-pen mr-1 text-xs"></i>Editable · ID suggestion
                                </span>
                            </label>
                            <div class="relative">
                                <input type="date" name="id_expiry" id="id_expiry" required
                                       value="<?= esc(old('id_expiry', '')) ?>"
                                       class="w-full px-4 py-3 border-2 border-blue-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent"
                                       title="You can edit this value before submitting">
                            </div>
                            <p class="mt-1 text-xs text-bodydark">Review the suggested value and correct it if needed. You can also enter it manually.</p>
                        </div>
                        <div class="mt-4">
                            <label for="license_number" class="block text-sm font-medium text-black mb-2">
                                License / ID Number <span class="text-meta-1">*</span>
                                <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">
                                    <i class="fas fa-pen mr-1 text-xs"></i>Editable · ID suggestion
                                </span>
                            </label>
                            <div class="relative">
                                <input type="text" name="license_number" id="license_number" required
                                       value="<?= esc(old('license_number', '')) ?>"
                                       placeholder="e.g., N01-23-456789"
                                       class="w-full px-4 py-3 border-2 border-blue-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent"
                                       title="You can edit this value before submitting">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="address" class="block text-sm font-medium text-black mb-2">
                            Address <span class="text-meta-1">*</span>
                            <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">
                                <i class="fas fa-pen mr-1 text-xs"></i>Editable · ID suggestion
                            </span>
                        </label>
                        <div class="relative">
                            <textarea name="address" id="address" rows="3" required
                                      placeholder="Enter your full address or upload your license"
                                      class="w-full px-4 py-3 border-2 border-blue-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent"
                                      title="You can edit this value before submitting"><?= esc(old('address', '')) ?></textarea>
                        </div>
                        <p class="mt-1 text-xs text-bodydark">Review the suggested value and correct it if needed. You can also enter it manually.</p>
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
                                    <i class="fas fa-pen mr-1 text-xs"></i>Editable · OR/CR suggestion
                                </span>
                            </label>

                        </div>
                        <div class="relative">
                            <input type="text" name="plate_number" id="plate_number" required
                                   value="<?= esc(old('plate_number')) ?>"
                                   placeholder="Enter plate number or upload your CR"

                                   class="w-full px-4 py-3 border-2 border-green-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-transparent"
                                   title="You can edit this value before submitting">
                        </div>
                        <p class="mt-1 text-xs text-bodydark">Review the suggested value and correct it if needed. You can also enter it manually.</p>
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
<script src="<?= base_url('assets/js/lto-document-parser.js') ?>?v=20261211-2"></script>
<script src="<?= base_url('assets/js/local-document-ocr.js') ?>?v=20261211-2"></script>
<script src="<?= base_url('assets/js/vehicle-pass-form.js') ?>?v=20261211-3"></script>
<script src="<?= base_url('assets/js/document-camera-crop.js') ?>"></script>
<script src="<?= base_url('assets/js/id-camera-capture.js') ?>"></script>
<script src="<?= base_url('assets/js/cr-camera-capture.js') ?>"></script>
<?= $this->endSection() ?>
