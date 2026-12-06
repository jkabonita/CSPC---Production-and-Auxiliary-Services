<?= $this->extend('layouts/student/main_layout') ?>

<?php
// Load photo helper
helper('photo');

// Helper function to check if current user has CSPC email
function isCspcEmail($email) {
    if (!$email) return false;
    $emailLower = strtolower(trim($email));
    return str_ends_with($emailLower, '@cspc.edu.ph') || str_ends_with($emailLower, '@my.cspc.edu.ph');
}

// Check if current user has CSPC email
$isCurrentUserCspc = isCspcEmail(session()->get('student_email'));
$hasStudentId = !empty($studentProfile['student_id_number']);
$officeIdPending = !$hasStudentId && !empty($studentProfile['student_id_office_pending_at']);

// Get proper photo URL using the helper
$profilePhotoUrl = getStudentPhotoSafe($studentProfile);
?>

<?= $this->section('content') ?>

<!-- Enhanced Profile Header with Custom Colors -->
<div class="relative overflow-hidden bg-white py-16 lg:py-20">
    <div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-10">
            <h1 class="text-title-xxl font-bold text-black sm:text-6xl mb-4">
                My
                <span class="bg-gradient-to-r from-primary to-secondary bg-clip-text text-transparent">
                    Profile
                </span>
            </h1>
            <p class="text-bodydark text-lg max-w-2xl mx-auto">
                Manage your account settings and personal information
            </p>
        </div>
        
        <!-- Enhanced Profile Card -->
        <div class="max-w-4xl mx-auto">
            <div class="bg-white border border-stroke shadow-card rounded-xl p-8">
                <div class="flex flex-col sm:flex-row items-center space-y-6 sm:space-y-0 sm:space-x-8">
                    
                    <!-- Profile Photo -->
                    <div class="relative">
                        <div class="w-32 h-32 rounded-full overflow-hidden border-4 border-white shadow-6 ring-2 ring-primary/20">
                            <img src="<?= $profilePhotoUrl ?>" 
                                 alt="Profile Photo" 
                                 class="w-full h-full object-cover" 
                                 id="profile-photo">
                        </div>

                    </div>
                    
                    <!-- Profile Info -->
                    <div class="flex-1 text-center sm:text-left">
                        <h2 class="text-title-xl font-bold text-black mb-2">
                            <?= esc(session()->get('student_name')) ?>
                        </h2>
                        <p class="text-lg text-bodydark mb-4">
                            <?= esc(session()->get('student_email')) ?>
                        </p>
                        
                        <!-- Profile Stats -->
                        <div class="flex flex-wrap justify-center sm:justify-start gap-4">
                        <div class="bg-primary/10 px-4 py-2 rounded-xl">
                                <span class="text-sm font-medium text-primary">
                                    Member since <?= date('M Y', strtotime($studentProfile['created_at'] ?? 'now')) ?>
                                </span>
                            </div>
                            <?php if ($isCurrentUserCspc): ?>
                                <?php if ($hasStudentId): ?>
                                    <div class="bg-meta-3/10 px-4 py-2 rounded-xl">
                                        <span class="text-sm font-medium text-meta-3">
                                    ID details submitted
                                </span>
                                </div>
                                <?php else: ?>
                                    <div class="bg-meta-1/10 px-4 py-2 rounded-xl">
                                    <span class="text-sm font-medium text-meta-1">
                            <?= $officeIdPending ? 'ID pending at office' : 'ID not yet submitted' ?>
                            </span>
                            </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="bg-meta-5/10 px-4 py-2 rounded-xl">
                                    <span class="text-sm font-medium text-meta-5">
                                        ℹ️ Non-CSPC User
                                    </span>
                                </div>
                            <?php endif; ?>
                        <div class="bg-meta-3/10 px-4 py-2 rounded-xl">
                        <span class="text-sm font-medium text-meta-3">
                        <?= $profileStats['total_orders'] ?? 0 ?> Orders
                        </span>
                        </div>
                        <div class="bg-secondary/10 px-4 py-2 rounded-xl">
                        <span class="text-sm font-medium text-secondary">
                        ₱<?= number_format($profileStats['total_spent'] ?? 0, 2) ?> Spent
                        </span>
                                        </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Student ID Card Section (if verified) -->
<?php if ($isCurrentUserCspc && $hasStudentId && !empty($studentProfile['student_id_card_image'])): ?>
<div class="bg-white border-t border-stroke py-8">
    <div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-4xl mx-auto">
            <div class="bg-gradient-to-r from-primary/5 to-secondary/5 border border-primary/20 rounded-xl p-6">
                <div class="flex items-start space-x-4">
                    <div class="flex-shrink-0">
                        <div class="w-12 h-12 bg-primary rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/>
                            </svg>
                        </div>
                    </div>
                    <div class="flex-1">
                        <div class="flex items-center justify-between mb-2">
                            <h3 class="text-lg font-semibold text-black">Submitted Student ID Card</h3>
                            <span class="px-3 py-1 text-xs font-semibold bg-meta-3 text-white rounded-full">
                                Submitted <?= !empty($studentProfile['student_id_card_uploaded_at']) ? esc(date('M d, Y', strtotime($studentProfile['student_id_card_uploaded_at']))) : '' ?>
                            </span>
                        </div>
                        <p class="text-sm text-bodydark mb-4">
                            Student ID Number: <span class="font-semibold text-black"><?= esc($studentProfile['student_id_number']) ?></span>
                            <?php if (!empty($studentProfile['student_id_card_uploaded_at'])): ?>
                                <span class="text-bodydark/70 ml-2">• Uploaded <?= date('M d, Y', strtotime($studentProfile['student_id_card_uploaded_at'])) ?></span>
                            <?php endif; ?>
                        </p>
                        <div class="flex items-center space-x-4">
                            <div class="flex-shrink-0">
                                <button onclick="viewStudentIDCard()" 
                                        class="inline-block">
                                    <img src="<?= base_url('uploads/' . $studentProfile['student_id_card_image']) ?>" 
                                         alt="Student ID Card" 
                                         class="w-48 h-auto rounded-lg border-2 border-white shadow-md hover:shadow-lg transition-shadow duration-200 cursor-pointer object-cover"
                                         onerror="this.src='<?= base_url('assets/images/placeholder-id.png') ?>'">
                                </button>
                            </div>
                            <div class="flex flex-col space-y-2">
                                <button onclick="viewStudentIDCard()" 
                                        class="px-4 py-2 bg-white border border-primary text-primary font-medium rounded-lg hover:bg-primary/5 transition-colors duration-200 flex items-center space-x-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <span>View Full Image</span>
                                </button>
                                <p class="text-xs text-bodydark/70">Click to view in full size</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Enhanced Profile Content -->
<div class="bg-gray py-16">
    <div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Student ID Enforcement Alert (CSPC emails only) -->
        <?php if ($isCurrentUserCspc && !$hasStudentId): ?>
        <div class="max-w-4xl mx-auto mb-8">
            <div class="bg-meta-1/10 border border-meta-1/20 rounded-xl p-6">
                <div class="flex items-start space-x-4">
                    <div class="flex-shrink-0">
                        <div class="w-12 h-12 bg-meta-1 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"/>
                            </svg>
                        </div>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-meta-1 mb-2"><?= $officeIdPending ? 'Provide your ID at the office' : 'Add your school ID when ready' ?></h3>
                        <p class="text-meta-1/80 mb-4">
                            You can continue using the portal. Bring your school ID to the CSPC – Production and Auxiliary Services office, or scan and submit it online.
                        </p>
                        <div class="flex flex-wrap gap-3">
                            <button onclick="showStudentIdSetupModal()"
                                    class="px-4 py-2 bg-meta-1 text-white font-medium rounded-lg hover:bg-meta-1/90 transition-colors duration-200">
                                Scan or submit ID online
                            </button>
                            <button onclick="showStudentIDHelp()" 
                                    class="px-4 py-2 bg-white border border-meta-1 text-meta-1 font-medium rounded-lg hover:bg-meta-1/5 transition-colors duration-200">
                                Where to find my Student ID?
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Profile Completion Status -->
        <?php 
        // Define completion fields based on user type
        $completionFields = [
            'phone' => 'Phone Number', 
            'date_of_birth' => 'Date of Birth',
            'college' => 'Department/College',
            'program' => 'Program',
            'address' => 'Address'
        ];
        
        // Add student ID only for CSPC users
        if ($isCurrentUserCspc) {
            $completionFields['student_id_number'] = 'Student ID Number';
        }
        
        $completedFields = 0;
        foreach ($completionFields as $field => $label) {
            if (!empty($studentProfile[$field])) {
                $completedFields++;
            }
        }
        $completionPercentage = round(($completedFields / count($completionFields)) * 100);
        ?>
        
        <?php if ($completionPercentage < 100): ?>
        <div class="max-w-4xl mx-auto mb-8">
            <div class="bg-white border border-stroke shadow-card rounded-xl p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-black">Profile Completion</h3>
                    <span class="text-sm font-medium text-bodydark"><?= $completionPercentage ?>% Complete</span>
                </div>
                <div class="w-full bg-gray rounded-full h-2 mb-4">
                    <div class="bg-primary h-2 rounded-full transition-all duration-300" style="width: <?= $completionPercentage ?>%"></div>
                </div>
                <p class="text-sm text-bodydark mb-3">
                    Complete your profile to unlock all features and improve your PRODAXSYS experience.
                </p>
                <div class="flex flex-wrap gap-2">
                    <?php foreach ($completionFields as $field => $label): ?>
                        <?php if (empty($studentProfile[$field])): ?>
                            <span class="px-3 py-1 text-xs font-medium bg-meta-6/10 text-meta-6 rounded-full">
                                Missing: <?= $label ?>
                            </span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Tab Navigation -->
        <div class="max-w-4xl mx-auto mb-10">
            <div class="border-b border-stroke">
                <nav class="-mb-px flex space-x-8">
                    <button onclick="switchTab('personal')" 
                            id="tab-personal"
                            class="tab-button py-4 px-1 border-b-2 border-primary font-medium text-sm text-primary">
                        Personal Information
                    </button>
                    <button onclick="switchTab('security')" 
                            id="tab-security"
                            class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-bodydark hover:text-black hover:border-stroke transition-colors">
                        Security & Privacy
                    </button>
                    <button onclick="switchTab('activity')" 
                            id="tab-activity"
                            class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-bodydark hover:text-black hover:border-stroke transition-colors">
                        Activity
                    </button>
                </nav>
            </div>
        </div>
        
        <!-- Tab Content -->
        <div class="max-w-4xl mx-auto">
            
            <!-- Personal Information Tab -->
            <div id="content-personal" class="tab-content">
                <div class="bg-white border border-stroke shadow-card rounded-xl">
                    <div class="p-8">
                        <h3 class="text-title-lg font-bold text-black mb-6">Personal Information</h3>
                        
                        <form id="personal-info-form" class="space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                
                                <!-- Full Name -->
                                <div>
                                    <label for="full_name" class="block text-sm font-medium text-black mb-2">
                                        Full Name
                                    </label>
                                    <input type="text" 
                                           id="full_name" 
                                           name="full_name" 
                                           value="<?= esc(session()->get('student_name')) ?>"
                                           class="w-full px-4 py-3 border border-stroke rounded-xl bg-white text-black placeholder-bodydark focus:border-primary focus:ring-primary transition-all duration-200">
                                </div>
                                
                                <!-- Email (readonly) -->
                                <div>
                                    <label for="email" class="block text-sm font-medium text-black mb-2">
                                        Email Address
                                    </label>
                                    <input type="email" 
                                           id="email" 
                                           name="email" 
                                           value="<?= esc(session()->get('student_email')) ?>"
                                           readonly
                                           class="w-full px-4 py-3 border border-stroke rounded-xl bg-gray text-bodydark cursor-not-allowed">
                                    <p class="text-xs text-bodydark mt-1">Email cannot be changed as it's linked to your Google account</p>
                                </div>
                                
                                <!-- Phone Number -->
                                <div>
                                    <label for="phone" class="block text-sm font-medium text-black mb-2">
                                        Phone Number
                                    </label>
                                    <input type="tel" 
                                           id="phone" 
                                           name="phone" 
                                           value="<?= esc($studentProfile['phone'] ?? '') ?>"
                                           placeholder="+63 900 000 0000"
                                           class="w-full px-4 py-3 border border-stroke rounded-xl bg-white text-black placeholder-bodydark focus:border-primary focus:ring-primary transition-all duration-200">
                                </div>
                                
                                <!-- Date of Birth -->
                                <div>
                                    <label for="date_of_birth" class="block text-sm font-medium text-black mb-2">
                                        Date of Birth
                                    </label>
                                    <?php 
                                    // Convert database date (Y-m-d) to MM/DD/YYYY for display
                                    $displayDate = '';
                                    if (!empty($studentProfile['date_of_birth'])) {
                                        $dateObj = new DateTime($studentProfile['date_of_birth']);
                                        $displayDate = $dateObj->format('m/d/Y');
                                    }
                                    ?>
                                    <input type="text" 
                                           id="date_of_birth" 
                                           name="date_of_birth" 
                                           value="<?= esc($displayDate) ?>"
                                           placeholder="MM/DD/YYYY"
                                           pattern="^(0[1-9]|1[0-2])\/(0[1-9]|[12][0-9]|3[01])\/\d{4}$"
                                           title="Please enter date in MM/DD/YYYY format"
                                           maxlength="10"
                                           class="w-full px-4 py-3 border border-stroke rounded-xl bg-white text-black placeholder-bodydark focus:border-primary focus:ring-primary transition-all duration-200">
                                    <p class="text-xs text-bodydark mt-1">Format: MM/DD/YYYY (e.g., 05/15/2000)</p>
                                </div>
                                
                                <!-- Student ID (CSPC emails only) -->
                                <?php if ($isCurrentUserCspc): ?>
                                <div>
                                    <label for="student_id_number" class="block text-sm font-medium text-black mb-2">
                                        Student ID Number
                                        <?php if (!$hasStudentId): ?>
                                            <span class="text-bodydark font-medium">Optional for now</span>
                                        <?php else: ?>
                                            <span class="text-meta-3 font-medium">Submitted</span>
                                        <?php endif; ?>
                                    </label>
                                    <input type="text" 
                                           id="student_id_number" 
                                           name="student_id_number" 
                                           value="<?= esc($studentProfile['student_id_number'] ?? '') ?>"
                                           placeholder="9-digit number beside SN"
                                           maxlength="9" inputmode="numeric"
                                           <?= $hasStudentId ? 'readonly' : '' ?>
                                           class="w-full px-4 py-3 border <?= !$hasStudentId ? ($hasStudentId ? 'border-stroke' : 'border-meta-1') : 'border-meta-3' ?> rounded-xl <?= $hasStudentId ? 'bg-gray text-bodydark cursor-not-allowed' : 'bg-white text-black' ?> placeholder-bodydark focus:border-primary focus:ring-primary transition-all duration-200 <?= !$hasStudentId ? 'ring-2 ring-meta-1/20' : '' ?>">
                                    <?php if (!$hasStudentId): ?>
                                        <p class="text-xs text-bodydark mt-1">Enter the nine digits printed beside SN on your school ID.</p>
                                        <p class="text-xs text-meta-1 mt-1 font-medium">You may leave this blank and present your school ID at the CSPC – Production and Auxiliary Services office.</p>
                                    <?php else: ?>
                                        <p class="text-xs text-meta-3 mt-1">Student number submitted. Contact the office for corrections.</p>
                                    <?php endif; ?>
                                </div>
                                <?php else: ?>
                                <!-- Student ID not required for non-CSPC emails -->
                                <div>
                                    <div class="bg-meta-5/10 border border-meta-5/20 rounded-xl p-4">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-8 h-8 bg-meta-5 rounded-lg flex items-center justify-center flex-shrink-0">
                                                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                            </div>
                                            <div>
                                                <p class="font-medium text-meta-5 text-sm">Student ID Not Required</p>
                                                <p class="text-sm text-meta-5/80">Student or Employee ID verification is only required for CSPC email accounts (@cspc.edu.ph or @my.cspc.edu.ph)</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <!-- Department -->
                                <div>
                                    <label for="department" class="block text-sm font-medium text-black mb-2">
                                        Department/College
                                    </label>
                                    <select id="department" 
                                            name="department"
                                            class="w-full px-4 py-3 border border-stroke rounded-xl bg-white text-black focus:border-primary focus:ring-primary transition-all duration-200">
                                        <option value="">Select Department</option>
                                        <option value="CCS" <?= ($studentProfile['college'] ?? '') === 'CCS' ? 'selected' : '' ?>>College of Computer Studies (CCS)</option>
                                        <option value="CEA" <?= ($studentProfile['college'] ?? '') === 'CEA' ? 'selected' : '' ?>>College of Engineering and Architecture (CEA)</option>
                                        <option value="CTHBM" <?= ($studentProfile['college'] ?? '') === 'CTHBM' ? 'selected' : '' ?>>College of Tourism, Hospitality and Business Management (CTHBM)</option>
                                        <option value="CAS" <?= ($studentProfile['college'] ?? '') === 'CAS' ? 'selected' : '' ?>>College of Arts and Sciences (CAS)</option>
                                        <option value="CHS" <?= ($studentProfile['college'] ?? '') === 'CHS' ? 'selected' : '' ?>>College of Health Sciences (CHS)</option>
                                        <option value="CTDE" <?= ($studentProfile['college'] ?? '') === 'CTDE' ? 'selected' : '' ?>>College of Technological and Developmental Education</option>
                                        <option value="BUHI" <?= ($studentProfile['college'] ?? '') === 'BUHI' ? 'selected' : '' ?>>CSPC - Buhi Campus</option>
                                        <option value="GRAD" <?= ($studentProfile['college'] ?? '') === 'GRAD' ? 'selected' : '' ?>>CSPC Graduate School</option>
                                    </select>
                                </div>
                                
                                <!-- Program -->
                                <div>
                                    <label for="program" class="block text-sm font-medium text-black mb-2">
                                        Program
                                    </label>
                                    <input type="text" 
                                           id="program" 
                                           name="program" 
                                           value="<?= esc($studentProfile['program'] ?? '') ?>"
                                           placeholder="e.g., BS Computer Science, BS Nursing"
                                           class="w-full px-4 py-3 border border-stroke rounded-xl bg-white text-black placeholder-bodydark focus:border-primary focus:ring-primary transition-all duration-200">
                                    <p class="text-xs text-bodydark mt-1">Enter your specific degree program</p>
                                </div>
                            </div>
                            
                            <!-- Address -->
                            <div>
                                <label for="address" class="block text-sm font-medium text-black mb-2">
                                    Address
                                </label>
                                <textarea id="address" 
                                          name="address" 
                                          rows="3"
                                          placeholder="Enter your complete address"
                                          class="w-full px-4 py-3 border border-stroke rounded-xl bg-white text-black placeholder-bodydark focus:border-primary focus:ring-primary transition-all duration-200"><?= esc($studentProfile['address'] ?? '') ?></textarea>
                            </div>
                            
                            <!-- Bio -->
                            <div>
                                <label for="bio" class="block text-sm font-medium text-black mb-2">
                                    Bio
                                </label>
                                <textarea id="bio" 
                                          name="bio" 
                                          rows="4"
                                          placeholder="Tell us about yourself..."
                                          class="w-full px-4 py-3 border border-stroke rounded-xl bg-white text-black placeholder-bodydark focus:border-primary focus:ring-primary transition-all duration-200"><?= esc($studentProfile['bio'] ?? '') ?></textarea>
                            </div>
                            
                            <!-- Save Button -->
                            <div class="flex justify-end">
                                <button type="submit" 
                                        class="px-8 py-4 bg-primary text-white font-semibold rounded-xl hover:bg-primary/90 transition-all duration-200 shadow-4 hover:shadow-6 transform hover:scale-105">
                                    Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Security Tab -->
            <div id="content-security" class="tab-content hidden">
                <div class="space-y-6">
                    
                    <!-- Account Security -->
                    <div class="bg-white border border-stroke shadow-card rounded-xl p-8">
                        <h3 class="text-title-lg font-bold text-black mb-6">Account Security</h3>
                        
                        <div class="space-y-6">
                            
                            <!-- Google Account Info -->
                            <div class="bg-meta-3/10 border border-meta-3/20 rounded-xl p-6">
                                <div class="flex items-center space-x-4">
                                    <div class="w-12 h-12 bg-meta-3 rounded-xl flex items-center justify-center">
                                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <h4 class="font-semibold text-meta-3">Google Account Security</h4>
                                        <p class="text-sm text-meta-3/80">Your account is secured with Google authentication</p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Change Password Section -->
                            <div class="border border-stroke rounded-xl p-6">
                                <div class="flex items-start justify-between mb-6">
                                    <div>
                                        <h4 class="font-semibold text-black mb-2">Password</h4>
                                        <p class="text-sm text-bodydark">Update your account password to keep your account secure</p>
                                    </div>
                                    <button onclick="showChangePasswordForm()" 
                                            class="px-4 py-2 bg-primary text-white font-medium rounded-lg hover:bg-primary/90 transition-colors duration-200">
                                        Change Password
                                    </button>
                                </div>
                                
                                <!-- Change Password Form (Initially Hidden) -->
                                <div id="change-password-form" class="hidden mt-6 border-t border-stroke pt-6">
                                    <form id="password-change-form" class="space-y-4">
                                        <div>
                                            <label for="current_password" class="block text-sm font-medium text-black mb-2">
                                                Current Password
                                            </label>
                                            <input type="password" 
                                                   id="current_password" 
                                                   name="current_password" 
                                                   required
                                                   class="w-full px-4 py-3 border border-stroke rounded-xl bg-white text-black placeholder-bodydark focus:border-primary focus:ring-primary transition-all duration-200"
                                                   placeholder="Enter your current password">
                                        </div>
                                        
                                        <div>
                                            <label for="new_password" class="block text-sm font-medium text-black mb-2">
                                                New Password
                                            </label>
                                            <input type="password" 
                                                   id="new_password" 
                                                   name="new_password" 
                                                   required
                                                   minlength="8"
                                                   class="w-full px-4 py-3 border border-stroke rounded-xl bg-white text-black placeholder-bodydark focus:border-primary focus:ring-primary transition-all duration-200"
                                                   placeholder="Enter new password (min. 8 characters)">
                                            <p class="text-xs text-bodydark mt-1">Password must be at least 8 characters long</p>
                                        </div>
                                        
                                        <div>
                                            <label for="confirm_password" class="block text-sm font-medium text-black mb-2">
                                                Confirm New Password
                                            </label>
                                            <input type="password" 
                                                   id="confirm_password" 
                                                   name="confirm_password" 
                                                   required
                                                   class="w-full px-4 py-3 border border-stroke rounded-xl bg-white text-black placeholder-bodydark focus:border-primary focus:ring-primary transition-all duration-200"
                                                   placeholder="Confirm your new password">
                                        </div>
                                        
                                        <div class="flex space-x-3 pt-4">
                                            <button type="submit" 
                                                    class="px-6 py-3 bg-primary text-white font-semibold rounded-xl hover:bg-primary/90 transition-colors duration-200">
                                                Update Password
                                            </button>
                                            <button type="button" 
                                                    onclick="hideChangePasswordForm()"
                                                    class="px-6 py-3 bg-gray text-black font-semibold rounded-xl hover:bg-stroke transition-colors duration-200">
                                                Cancel
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            
                            <!-- Account Security Info -->
                            <div class="bg-meta-3/10 border border-meta-3/20 rounded-xl p-6">
                                <div class="flex items-center space-x-4">
                                    <div class="w-12 h-12 bg-meta-3 rounded-xl flex items-center justify-center">
                                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <h4 class="font-semibold text-meta-3">Account Security Status</h4>
                                        <p class="text-sm text-meta-3/80">Your account is secured with Google authentication and password protection</p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Active Sessions -->
                            <div>
                                <h4 class="font-semibold text-black mb-4">Active Sessions</h4>
                                <div class="space-y-4" id="active-sessions-container">
                                    <!-- Loading state -->
                                    <div id="sessions-loading" class="flex items-center justify-center p-8">
                                        <div class="flex items-center space-x-3">
                                            <svg class="animate-spin w-5 h-5 text-primary" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                            </svg>
                                            <span class="text-bodydark">Loading sessions...</span>
                                        </div>
                                    </div>
                                    
                                    <!-- Sessions will be populated by JavaScript -->
                                    <div id="sessions-list" class="hidden space-y-4"></div>
                                    
                                    <!-- No sessions fallback -->
                                    <div id="no-sessions" class="hidden text-center py-8 text-bodydark">
                                        <svg class="w-12 h-12 mx-auto mb-4 text-stroke" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                        </svg>
                                        <p>No active sessions found</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Activity Tab -->
            <div id="content-activity" class="tab-content hidden">
                <div class="space-y-6">
                    
                    <!-- Activity Overview -->
                    <div class="bg-white border border-stroke shadow-card rounded-xl p-8">
                        <h3 class="text-title-lg font-bold text-black mb-6">Account Activity</h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                            <div class="text-center p-6 bg-primary/10 rounded-xl">
                                <div class="w-12 h-12 bg-primary rounded-xl flex items-center justify-center mx-auto mb-3">
                                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                                    </svg>
                                </div>
                                <h4 class="text-title-md font-bold text-black"><?= $activityStats['login_count'] ?? 0 ?></h4>
                                <p class="text-sm text-bodydark">Total Logins</p>
                            </div>
                            
                            <div class="text-center p-6 bg-meta-3/10 rounded-xl">
                                <div class="w-12 h-12 bg-meta-3 rounded-xl flex items-center justify-center mx-auto mb-3">
                                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l-1 12H6L5 9z"/>
                                    </svg>
                                </div>
                                <h4 class="text-title-md font-bold text-black"><?= $activityStats['products_viewed'] ?? 0 ?></h4>
                                <p class="text-sm text-bodydark">Products Viewed</p>
                            </div>
                            
                            <div class="text-center p-6 bg-secondary/10 rounded-xl">
                                <div class="w-12 h-12 bg-secondary rounded-xl flex items-center justify-center mx-auto mb-3">
                                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                                <h4 class="text-title-md font-bold text-black"><?= $activityStats['avg_session_time'] ?? '0m' ?></h4>
                                <p class="text-sm text-bodydark">Avg. Session</p>
                            </div>
                        </div>
                        
                        <!-- Recent Activity -->
                        <div>
                            <h4 class="font-semibold text-black mb-4">Recent Activity</h4>
                            <div class="space-y-4">
                                <?php if (!empty($recentActivity)): ?>
                                    <?php foreach (array_slice($recentActivity, 0, 5) as $activity): ?>
                                        <div class="flex items-center space-x-4 p-4 bg-gray rounded-xl">
                                            <div class="w-10 h-10 bg-primary/10 rounded-lg flex items-center justify-center flex-shrink-0">
                                                <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                            </div>
                                            <div class="flex-1">
                                                <p class="font-medium text-black"><?= esc($activity['activity_description']) ?></p>
                                                <p class="text-sm text-bodydark"><?= date('M j, Y g:i A', strtotime($activity['created_at'])) ?></p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-8 text-bodydark">
                                        <svg class="w-12 h-12 mx-auto mb-4 text-stroke" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <p>No recent activity to display</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    

                </div>
            </div>
        </div>
    </div>
</div>

<!-- Student ID Help Modal -->
<div id="student-id-help-modal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white border border-stroke shadow-6 rounded-xl max-w-lg w-full p-8">
        <div class="text-center mb-6">
            <div class="w-16 h-16 bg-primary/10 rounded-xl flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V4a2 2 0 114 0v2m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/>
                </svg>
            </div>
            <h3 class="text-title-sm font-bold text-black mb-2">Finding Your Student ID</h3>
            <p class="text-bodydark">Your CSPC Student ID is a 9-digit number found on various documents</p>
        </div>
        
        <div class="space-y-6">
            <div>
                <h4 class="font-semibold text-black mb-3">Where to find your Student ID:</h4>
                <div class="space-y-3">
                    <div class="flex items-start space-x-3">
                        <div class="w-6 h-6 bg-primary/10 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                            <span class="text-xs font-bold text-primary">1</span>
                        </div>
                        <div>
                            <p class="font-medium text-black">Student ID Card</p>
                            <p class="text-sm text-bodydark">Look for the 9-digit number on your physical or digital student ID</p>
                        </div>
                    </div>
                    <div class="flex items-start space-x-3">
                        <div class="w-6 h-6 bg-primary/10 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                            <span class="text-xs font-bold text-primary">2</span>
                        </div>
                        <div>
                            <p class="font-medium text-black">Enrollment Documents</p>
                            <p class="text-sm text-bodydark">Certificate of Registration, Grade Report, or other official documents</p>
                        </div>
                    </div>
                    <div class="flex items-start space-x-3">
                        <div class="w-6 h-6 bg-primary/10 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                            <span class="text-xs font-bold text-primary">3</span>
                        </div>
                        <div>
                            <p class="font-medium text-black">CSPC Student Portal</p>
                            <p class="text-sm text-bodydark">Log into the official CSPC student portal to view your ID number</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="bg-meta-3/10 border border-meta-3/20 rounded-xl p-4">
                <div class="flex items-center space-x-3">
                    <div class="w-8 h-8 bg-meta-3 rounded-lg flex items-center justify-center flex-shrink-0">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="font-medium text-meta-3 text-sm">Example Format</p>
                        <p class="text-sm text-meta-3/80">Your Student ID should look like: <span class="font-mono bg-white px-2 py-1 rounded">221001064</span></p>
                    </div>
                </div>
            </div>
            
            <div class="flex space-x-3">
                <button onclick="closeStudentIDHelp(); switchTab('personal');" 
                        class="flex-1 px-6 py-3 bg-primary text-white font-semibold rounded-xl hover:bg-primary/90 transition-colors duration-200">
                    Update Now
                </button>
                <button onclick="closeStudentIDHelp()" 
                        class="flex-1 px-6 py-3 bg-gray text-black font-semibold rounded-xl hover:bg-stroke transition-colors duration-200">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
console.log('🔧 [PROFILE DEBUG] Profile page loaded - Enhanced debugging enabled');

// Global debugging for form submission
window.PROFILE_DEBUG = {
    formFound: false,
    eventAttached: false,
    submitAttempts: 0,
    lastError: null,
    appConfig: null
};

// Check APP_CONFIG availability
if (typeof window.APP_CONFIG === 'undefined') {
    console.error('🚨 [PROFILE DEBUG] APP_CONFIG is undefined!');
    window.APP_CONFIG = {
        baseUrl: '<?= base_url() ?>',
        csrfToken: '<?= csrf_token() ?>'
    };
    console.log('🔧 [PROFILE DEBUG] Created fallback APP_CONFIG:', window.APP_CONFIG);
}
window.PROFILE_DEBUG.appConfig = window.APP_CONFIG;

// Tab switching function with real-time session monitoring
function switchTab(tabName) {
    console.log('🔄 [PROFILE DEBUG] Switching to tab:', tabName);
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.add('hidden');
    });
    document.querySelectorAll('.tab-button').forEach(button => {
        button.classList.remove('border-primary', 'text-primary');
        button.classList.add('border-transparent', 'text-bodydark');
    });
    document.getElementById(`content-${tabName}`).classList.remove('hidden');
    const activeTab = document.getElementById(`tab-${tabName}`);
    activeTab.classList.add('border-primary', 'text-primary');
    activeTab.classList.remove('border-transparent', 'text-bodydark');
    
    // Handle security tab activation
    if (tabName === 'security') {
        setTimeout(() => {
            loadActiveSessions();
            startSessionMonitoring(); // Start real-time monitoring
        }, 100);
    } else {
        // Stop monitoring when leaving security tab
        stopSessionMonitoring();
    }
}

// Modal functions
function changeProfilePhoto() {
    document.getElementById('photo-modal').classList.remove('hidden');
}
function closePhotoModal() {
    document.getElementById('photo-modal').classList.add('hidden');
}
function showStudentIDHelp() {
    document.getElementById('student-id-help-modal').classList.remove('hidden');
}
function closeStudentIDHelp() {
    document.getElementById('student-id-help-modal').classList.add('hidden');
}
function showChangePasswordForm() {
    document.getElementById('change-password-form').classList.remove('hidden');
}
function hideChangePasswordForm() {
    document.getElementById('change-password-form').classList.add('hidden');
    document.getElementById('password-change-form').reset();
}

// Enhanced form submission handler with comprehensive debugging
function setupProfileFormHandler() {
    console.log('🔧 [PROFILE DEBUG] Setting up form handler...');
    
    const personalForm = document.getElementById('personal-info-form');
    
    if (!personalForm) {
        console.error('🚨 [PROFILE DEBUG] Form with ID "personal-info-form" not found!');
        window.PROFILE_DEBUG.formFound = false;
        return;
    }
    
    console.log('✅ [PROFILE DEBUG] Form found:', personalForm);
    window.PROFILE_DEBUG.formFound = true;
    
    // Check form attributes
    console.log('🔍 [PROFILE DEBUG] Form attributes:', {
        id: personalForm.id,
        action: personalForm.action,
        method: personalForm.method,
        enctype: personalForm.enctype
    });
    
    // Remove any existing event listeners
    const newForm = personalForm.cloneNode(true);
    personalForm.parentNode.replaceChild(newForm, personalForm);
    
    // Add the event listener to the new form
    newForm.addEventListener('submit', async function(e) {
        window.PROFILE_DEBUG.submitAttempts++;
        console.log('🚀 [PROFILE DEBUG] Form submit event triggered - Attempt #' + window.PROFILE_DEBUG.submitAttempts);
        
        // CRITICAL: Prevent default browser behavior
        e.preventDefault();
        e.stopPropagation();
        
        console.log('✅ [PROFILE DEBUG] Default form submission prevented');
        
        try {
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            console.log('📊 [PROFILE DEBUG] Form data:', data);
            
            const button = e.target.querySelector('button[type="submit"]');
            const originalContent = button.innerHTML;
            
            console.log('🔘 [PROFILE DEBUG] Submit button found:', button);
            
            // Update button state
            button.disabled = true;
            button.innerHTML = '🔄 Saving...';
            
            console.log('📡 [PROFILE DEBUG] Making AJAX request to:', window.APP_CONFIG.baseUrl + '/api/profile/update');
            
            const response = await fetch(window.APP_CONFIG.baseUrl + '/api/profile/update', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': window.APP_CONFIG.csrfToken
                },
                body: JSON.stringify(data)
            });
            
            console.log('📡 [PROFILE DEBUG] Response status:', response.status);
            console.log('📡 [PROFILE DEBUG] Response headers:', response.headers);
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            const result = await response.json();
            console.log('📊 [PROFILE DEBUG] Response data:', result);
            
            if (result.success) {
                console.log('✅ [PROFILE DEBUG] Profile updated successfully!');
                if (window.Utils?.showToast) {
                    window.Utils.showToast('Profile updated successfully! 🎉', 'success');
                } else {
                    alert('✅ Profile updated successfully!');
                }
            } else {
                throw new Error(result.message || 'Server returned success: false');
            }
            
            // Reset button
            button.disabled = false;
            button.innerHTML = originalContent;
            
        } catch (error) {
            console.error('🚨 [PROFILE DEBUG] Error during submission:', error);
            window.PROFILE_DEBUG.lastError = error;
            
            if (window.Utils?.showToast) {
                window.Utils.showToast('❌ Error: ' + (error.message || 'Something went wrong.'), 'error');
            } else {
                alert('❌ Error: ' + (error.message || 'Something went wrong.'));
            }
            
            // Reset button
            const button = e.target.querySelector('button[type="submit"]');
            if (button) {
                button.disabled = false;
                button.innerHTML = 'Save Changes';
            }
        }
    });
    
    window.PROFILE_DEBUG.eventAttached = true;
    console.log('✅ [PROFILE DEBUG] Event listener attached successfully');
}

// Initialize when page loads
document.addEventListener('DOMContentLoaded', function() {
    console.log('📄 [PROFILE DEBUG] DOM Content Loaded - Initializing...');
    
    // Setup form handlers with debugging
    setupProfileFormHandler();
    setupPasswordChangeHandler();
    
    // Log debug status
    setTimeout(() => {
        console.log('🔍 [PROFILE DEBUG] Initialization complete:', window.PROFILE_DEBUG);
    }, 500);
});

// Cleanup when page is unloaded
window.addEventListener('beforeunload', function() {
    console.log('📋 [PROFILE DEBUG] Page unloading - cleaning up...');
    stopSessionMonitoring();
});

// Also cleanup when page becomes hidden (mobile browsers)
document.addEventListener('visibilitychange', function() {
    if (document.hidden) {
        console.log('📋 [PROFILE DEBUG] Page hidden - pausing real-time monitoring');
        stopSessionMonitoring();
    } else if (isSessionsTabActive) {
        console.log('🔄 [PROFILE DEBUG] Page visible - resuming real-time monitoring');
        startSessionMonitoring();
    }
});

// Add debugging functions to window for browser console access
window.debugProfile = function() {
    console.log('🔍 [PROFILE DEBUG] Current state:', window.PROFILE_DEBUG);
    console.log('🔍 [PROFILE DEBUG] Form element:', document.getElementById('personal-info-form'));
    console.log('🔍 [PROFILE DEBUG] APP_CONFIG:', window.APP_CONFIG);
};

window.testFormSubmit = function() {
    const form = document.getElementById('personal-info-form');
    if (form) {
        console.log('🧪 [PROFILE DEBUG] Testing form submission...');
        form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    } else {
        console.error('🚨 [PROFILE DEBUG] Form not found for testing!');
    }
};

console.log('🔧 [PROFILE DEBUG] Enhanced debugging setup complete. Use debugProfile() and testFormSubmit() in console.');

// Enhanced Password Change Form Handler
function setupPasswordChangeHandler() {
    console.log('🔒 [PASSWORD DEBUG] Setting up password change handler...');
    
    const passwordForm = document.getElementById('password-change-form');
    
    if (!passwordForm) {
        console.error('🚨 [PASSWORD DEBUG] Password form not found!');
        return;
    }
    
    console.log('✅ [PASSWORD DEBUG] Password form found:', passwordForm);
    
    // Remove any existing event listeners
    const newPasswordForm = passwordForm.cloneNode(true);
    passwordForm.parentNode.replaceChild(newPasswordForm, passwordForm);
    
    // Add the event listener to the new form
    newPasswordForm.addEventListener('submit', async function(e) {
        console.log('🔒 [PASSWORD DEBUG] Password form submit triggered');
        
        // Prevent default form submission
        e.preventDefault();
        e.stopPropagation();
        
        try {
            const formData = new FormData(this);
            const data = {
                current_password: formData.get('current_password'),
                new_password: formData.get('new_password'),
                confirm_password: formData.get('confirm_password')
            };
            
            console.log('📊 [PASSWORD DEBUG] Password form data prepared (passwords hidden for security)');
            
            // Basic client-side validation
            if (!data.current_password || !data.new_password || !data.confirm_password) {
                throw new Error('All password fields are required.');
            }
            
            if (data.new_password !== data.confirm_password) {
                throw new Error('New password and confirmation do not match.');
            }
            
            if (data.new_password.length < 8) {
                throw new Error('New password must be at least 8 characters long.');
            }
            
            const button = e.target.querySelector('button[type="submit"]');
            const originalContent = button.innerHTML;
            
            // Update button state
            button.disabled = true;
            button.innerHTML = '🔄 Changing Password...';
            
            console.log('📡 [PASSWORD DEBUG] Making AJAX request to change password');
            
            const response = await fetch(window.APP_CONFIG.baseUrl + '/api/profile/change-password', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': window.APP_CONFIG.csrfToken
                },
                body: JSON.stringify(data)
            });
            
            console.log('📡 [PASSWORD DEBUG] Response status:', response.status);
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            const result = await response.json();
            console.log('📊 [PASSWORD DEBUG] Response data:', result);
            
            if (result.success) {
                console.log('✅ [PASSWORD DEBUG] Password changed successfully!');
                
                // Show success message
                if (window.Utils?.showToast) {
                    window.Utils.showToast(result.message || 'Password changed successfully! 🔒', 'success');
                } else {
                    alert('✅ ' + (result.message || 'Password changed successfully!'));
                }
                
                // Reset and hide form
                this.reset();
                hideChangePasswordForm();
            } else {
                throw new Error(result.message || 'Server returned success: false');
            }
            
            // Reset button
            button.disabled = false;
            button.innerHTML = originalContent;
            
        } catch (error) {
            console.error('🚨 [PASSWORD DEBUG] Error during password change:', error);
            
            if (window.Utils?.showToast) {
                window.Utils.showToast('❌ ' + (error.message || 'Failed to change password.'), 'error');
            } else {
                alert('❌ Error: ' + (error.message || 'Failed to change password.'));
            }
            
            // Reset button
            const button = e.target.querySelector('button[type="submit"]');
            if (button) {
                button.disabled = false;
                button.innerHTML = 'Update Password';
            }
        }
    });
    
    console.log('✅ [PASSWORD DEBUG] Password form event listener attached');
}

// Enhanced Active Sessions Loader with Real-time Updates
let activeSessionsInterval = null;
let lastSessionCount = 0;
let isSessionsTabActive = false;

async function loadActiveSessions() {
    console.log('📱 [SESSIONS DEBUG] Loading active sessions...');
    
    const loadingElement = document.getElementById('sessions-loading');
    const listElement = document.getElementById('sessions-list');
    const noSessionsElement = document.getElementById('no-sessions');
    
    // Show loading state only on first load
    if (!isSessionsTabActive) {
        if (loadingElement) loadingElement.classList.remove('hidden');
        if (listElement) listElement.classList.add('hidden');
        if (noSessionsElement) noSessionsElement.classList.add('hidden');
    }
    
    try {
        console.log('📡 [SESSIONS DEBUG] Fetching sessions from API...');
        
        const response = await fetch(window.APP_CONFIG.baseUrl + '/api/profile/active-sessions', {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': window.APP_CONFIG.csrfToken
            }
        });
        
        console.log('📡 [SESSIONS DEBUG] Response status:', response.status);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const result = await response.json();
        console.log('📊 [SESSIONS DEBUG] Sessions data:', result);
        
        // Hide loading
        if (loadingElement) loadingElement.classList.add('hidden');
        
        if (result.success && result.sessions && result.sessions.length > 0) {
            // Check for new sessions (real-time detection)
            if (isSessionsTabActive && result.sessions.length > lastSessionCount && lastSessionCount > 0) {
                console.log('🔥 [SESSIONS DEBUG] New session detected! Current:', result.sessions.length, 'Previous:', lastSessionCount);
                
                // Show notification for new session
                if (window.Utils?.showToast) {
                    window.Utils.showToast('🔥 New login detected from another device!', 'warning');
                } else {
                    // Fallback notification
                    const notification = document.createElement('div');
                    notification.className = 'fixed top-4 right-4 bg-yellow-500 text-white px-6 py-3 rounded-lg shadow-lg z-50';
                    notification.innerHTML = '🔥 New login detected from another device!';
                    document.body.appendChild(notification);
                    setTimeout(() => notification.remove(), 5000);
                }
            }
            
            lastSessionCount = result.sessions.length;
            displaySessions(result.sessions);
            if (listElement) listElement.classList.remove('hidden');
        } else {
            console.log('📱 [SESSIONS DEBUG] No sessions found');
            lastSessionCount = 0;
            if (noSessionsElement) noSessionsElement.classList.remove('hidden');
        }
        
        isSessionsTabActive = true;
        
    } catch (error) {
        console.error('🚨 [SESSIONS DEBUG] Error loading sessions:', error);
        
        // Hide loading
        if (loadingElement) loadingElement.classList.add('hidden');
        
        // Show error in sessions list
        if (listElement) {
            listElement.innerHTML = `
                <div class="text-center py-8 text-meta-1">
                    <svg class="w-12 h-12 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <p>Error loading sessions: ${error.message}</p>
                </div>
            `;
            listElement.classList.remove('hidden');
        }
    }
}

// Start real-time session monitoring
function startSessionMonitoring() {
    if (activeSessionsInterval) {
        clearInterval(activeSessionsInterval);
    }
    
    console.log('⏰ [SESSIONS DEBUG] Starting real-time session monitoring...');
    
    // Check for new sessions every 30 seconds
    activeSessionsInterval = setInterval(() => {
        if (isSessionsTabActive) {
            console.log('🔄 [SESSIONS DEBUG] Checking for session updates...');
            loadActiveSessions();
        }
    }, 30000); // 30 seconds
    
    console.log('✅ [SESSIONS DEBUG] Real-time monitoring started');
}

// Stop real-time session monitoring
function stopSessionMonitoring() {
    if (activeSessionsInterval) {
        clearInterval(activeSessionsInterval);
        activeSessionsInterval = null;
        console.log('⏹️ [SESSIONS DEBUG] Real-time monitoring stopped');
    }
}

// Display Sessions Function
function displaySessions(sessions) {
    console.log('📱 [SESSIONS DEBUG] Displaying', sessions.length, 'sessions');
    
    const listElement = document.getElementById('sessions-list');
    if (!listElement) {
        console.error('🚨 [SESSIONS DEBUG] Sessions list element not found!');
        return;
    }
    
    let sessionsHtml = '';
    
    sessions.forEach(session => {
        const isCurrentSession = session.is_current;
        const deviceIcon = getDeviceIcon(session.device_type);
        const osIcon = getOSIcon(session.os);
        
        sessionsHtml += `
            <div class="border border-stroke rounded-xl p-6 ${isCurrentSession ? 'bg-primary/5 border-primary/20' : 'bg-white'}">
                <div class="flex items-start justify-between">
                    <div class="flex items-start space-x-4">
                        <div class="w-12 h-12 ${isCurrentSession ? 'bg-primary/10' : 'bg-gray'} rounded-xl flex items-center justify-center">
                            ${deviceIcon}
                        </div>
                        <div class="flex-1">
                            <div class="flex items-center space-x-2 mb-2">
                                <h4 class="font-semibold text-black">${session.browser} on ${session.os}</h4>
                                ${isCurrentSession ? '<span class="px-2 py-1 text-xs font-medium bg-primary text-white rounded-full">Current Session</span>' : ''}
                            </div>
                            <div class="space-y-1 text-sm text-bodydark">
                                <p><span class="font-medium">Location:</span> ${session.location}</p>
                                <p><span class="font-medium">IP Address:</span> ${session.ip_address}</p>
                                <p><span class="font-medium">Last Activity:</span> ${session.last_activity}</p>
                                <p><span class="font-medium">Device:</span> ${session.device_type}</p>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center space-x-2">
                        ${!isCurrentSession ? `
                            <button onclick="terminateSession('${session.session_id}')" 
                                    class="px-4 py-2 bg-meta-1 text-white font-medium rounded-lg hover:bg-meta-1/90 transition-colors duration-200">
                                Terminate
                            </button>
                        ` : `
                            <span class="px-4 py-2 bg-meta-3/10 text-meta-3 font-medium rounded-lg">
                                Active Now
                            </span>
                        `}
                    </div>
                </div>
            </div>
        `;
    });
    
    listElement.innerHTML = sessionsHtml;
    console.log('✅ [SESSIONS DEBUG] Sessions displayed successfully');
}

// Get Device Icon
function getDeviceIcon(deviceType) {
    switch (deviceType?.toLowerCase()) {
        case 'mobile':
            return '<svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a1 1 0 001-1V4a1 1 0 00-1-1H8a1 1 0 00-1 1v16a1 1 0 001 1z"/></svg>';
        case 'tablet':
            return '<svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>';
        default:
            return '<svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>';
    }
}

// Get OS Icon
function getOSIcon(os) {
    // This is a placeholder - you could add OS-specific icons if needed
    return '';
}

// Enhanced Session Termination
async function terminateSession(sessionId) {
    console.log('🔥 [SESSIONS DEBUG] Terminating session:', sessionId);
    
    if (!sessionId) {
        console.error('🚨 [SESSIONS DEBUG] No session ID provided');
        return;
    }
    
    // Confirm termination
    if (!confirm('Are you sure you want to terminate this session? You will be logged out on that device.')) {
        console.log('📱 [SESSIONS DEBUG] Session termination cancelled by user');
        return;
    }
    
    try {
        console.log('📡 [SESSIONS DEBUG] Sending termination request...');
        
        const response = await fetch(window.APP_CONFIG.baseUrl + '/api/profile/terminate-session', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': window.APP_CONFIG.csrfToken
            },
            body: JSON.stringify({ session_id: sessionId })
        });
        
        console.log('📡 [SESSIONS DEBUG] Termination response status:', response.status);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const result = await response.json();
        console.log('📊 [SESSIONS DEBUG] Termination result:', result);
        
        if (result.success) {
            console.log('✅ [SESSIONS DEBUG] Session terminated successfully');
            
            // Show success message
            if (window.Utils?.showToast) {
                window.Utils.showToast(result.message || 'Session terminated successfully! 🔥', 'success');
            } else {
                alert('✅ ' + (result.message || 'Session terminated successfully!'));
            }
            
            // Reload sessions to update the list
            await loadActiveSessions();
        } else {
            throw new Error(result.message || 'Failed to terminate session');
        }
        
    } catch (error) {
        console.error('🚨 [SESSIONS DEBUG] Error terminating session:', error);
        
        if (window.Utils?.showToast) {
            window.Utils.showToast('❌ ' + (error.message || 'Failed to terminate session.'), 'error');
        } else {
            alert('❌ Error: ' + (error.message || 'Failed to terminate session.'));
        }
    }
}

// Placeholder functions for other features
function deleteAccount() { 
    console.log('🔧 [PROFILE DEBUG] Delete account placeholder');
    alert('Account deletion feature will be implemented in a future update.');
}

function exportData() { 
    console.log('🔧 [PROFILE DEBUG] Export data placeholder');
    window.open(window.APP_CONFIG.baseUrl + '/api/profile/export', '_blank');
}

function clearActivity() { 
    console.log('🔧 [PROFILE DEBUG] Clear activity placeholder');
    if (confirm('Are you sure you want to clear your activity history?')) {
        alert('Activity clearing feature will be implemented in a future update.');
    }
}

// View Student ID Card in modal
function viewStudentIDCard() {
    const studentIdImage = '<?= !empty($studentProfile["student_id_card_image"]) ? base_url("uploads/" . $studentProfile["student_id_card_image"]) : "" ?>';
    
    if (!studentIdImage) {
        if (window.Utils?.showToast) {
            window.Utils.showToast('❌ Student ID card image not found', 'error');
        } else {
            alert('Student ID card image not found');
        }
        return;
    }
    
    // Create modal for full-size view
    const modal = document.createElement('div');
    modal.id = 'student-id-modal';
    modal.className = 'fixed inset-0 bg-black/80 z-[9999] flex items-center justify-center p-4';
    modal.innerHTML = `
        <div class="relative max-w-4xl w-full">
            <button onclick="closeStudentIDModal()" 
                    class="absolute -top-12 right-0 text-white hover:text-gray-300 transition-colors">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
            <div class="bg-white rounded-xl p-4">
                <div class="mb-4">
                    <h3 class="text-lg font-semibold text-black">Student ID Card</h3>
                    <p class="text-sm text-bodydark">Student ID: <?= esc($studentProfile["student_id_number"] ?? "N/A") ?></p>
                </div>
                <div class="bg-gray rounded-lg overflow-hidden">
                    <img src="${studentIdImage}" 
                         alt="Student ID Card" 
                         class="w-full h-auto max-h-[70vh] object-contain">
                </div>
            </div>
        </div>
    `;
    
    // Close modal on outside click
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeStudentIDModal();
        }
    });
    
    document.body.appendChild(modal);
    
    // Prevent body scroll
    document.body.style.overflow = 'hidden';
}

// Close Student ID modal
function closeStudentIDModal() {
    const modal = document.getElementById('student-id-modal');
    if (modal) {
        modal.remove();
        document.body.style.overflow = '';
    }
}

// Expose functions globally
window.switchTab = switchTab;
window.changeProfilePhoto = changeProfilePhoto;
window.closePhotoModal = closePhotoModal;
window.showStudentIDHelp = showStudentIDHelp;
window.closeStudentIDHelp = closeStudentIDHelp;
window.viewStudentIDCard = viewStudentIDCard;
window.closeStudentIDModal = closeStudentIDModal;
window.showChangePasswordForm = showChangePasswordForm;
window.hideChangePasswordForm = hideChangePasswordForm;
window.loadActiveSessions = loadActiveSessions;
window.startSessionMonitoring = startSessionMonitoring;
window.stopSessionMonitoring = stopSessionMonitoring;
window.terminateSession = terminateSession;
window.deleteAccount = deleteAccount;
window.exportData = exportData;
window.clearActivity = clearActivity;

console.log('✅ [PROFILE DEBUG] All functions exposed globally - Enhanced debugging + Real-time sessions ready');

// Browser leak debugging - check for form submission intercepts
setInterval(function() {
    const form = document.getElementById('personal-info-form');
    if (form && window.PROFILE_DEBUG) {
        const formStillExists = !!form.parentNode;
        if (!formStillExists) {
            console.warn('⚠️ [PROFILE DEBUG] Form disappeared from DOM!');
        }
    }
}, 2000);
</script>

<script>
// Additional browser debugging for form submission leaks
const originalSubmit = HTMLFormElement.prototype.submit;
HTMLFormElement.prototype.submit = function() {
    if (this.id === 'personal-info-form') {
        console.error('🚨 [BROWSERLEAKS] Native form.submit() called on profile form! This should be prevented.');
        console.trace('Form submit call stack:');
        return false;
    }
    return originalSubmit.apply(this, arguments);
};

// Monitor for GET requests that might be form submissions
const originalFetch = window.fetch;
window.fetch = function() {
    const url = arguments[0];
    const options = arguments[1] || {};
    
    if (typeof url === 'string' && url.includes('student/profile') && options.method !== 'POST') {
        console.warn('⚠️ [BROWSERLEAKS] Suspicious request to profile URL:', url, options);
    }
    
    return originalFetch.apply(this, arguments);
};

// Monitor for location changes that might indicate GET submission
const originalLocationAssign = window.location.assign;
window.location.assign = function(url) {
    if (url && url.includes('student/profile') && url.includes('?')) {
        console.error('🚨 [BROWSERLEAKS] Location change with query params detected:', url);
        console.trace('Location change call stack:');
    }
    return originalLocationAssign.apply(this, arguments);
};

console.log('🔍 [BROWSERLEAKS] Enhanced browser debugging installed');
</script>

<?= $this->endSection() ?>