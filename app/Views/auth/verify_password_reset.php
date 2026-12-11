<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Reset Code - PRODAXSYS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    
    <!-- CSRF Meta Tags with debugging -->
    <?php 
        helper('security');
        $csrf_token_name = csrf_token();
        $csrf_hash_value = csrf_hash();
        log_message('critical', '[CSRF_DEBUG] Token Name: ' . $csrf_token_name);
        log_message('critical', '[CSRF_DEBUG] Token Value: ' . substr($csrf_hash_value, 0, 10) . '...');
    ?>
    <meta name="csrf-token-name" content="<?= $csrf_token_name ?>">
    <meta name="csrf-token-value" content="<?= $csrf_hash_value ?>">
    <meta name="<?= $csrf_token_name ?>" content="<?= $csrf_hash_value ?>">
    <style>
        /* Purple-blue gradient backgrounds (different from red in forgot-password) */
        .purple-gradient {
            background: linear-gradient(135deg, #6366f1 0%, #3b82f6 100%);
        }
        .purple-gradient-subtle {
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.1) 0%, rgba(59, 130, 246, 0.1) 100%);
        }
        .purple-button {
            background: linear-gradient(135deg, #6366f1 0%, #3b82f6 100%);
        }
        .purple-button:hover {
            background: linear-gradient(135deg, #5856e8 0%, #2563eb 100%);
        }
        
        /* Enhanced Timer Styles */
        .timer-container {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            padding: 16px;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-radius: 12px;
            margin: 16px 0;
            border: 1px solid #e2e8f0;
        }
        
        .timer-circle {
            position: relative;
            width: 48px;
            height: 48px;
            flex-shrink: 0;
        }
        
        .timer-circle svg {
            transform: rotate(-90deg);
            width: 48px;
            height: 48px;
        }
        
        .timer-circle-bg {
            fill: none;
            stroke: #e2e8f0;
            stroke-width: 4;
        }
        
        .timer-circle-progress {
            fill: none;
            stroke: #6366f1;
            stroke-width: 4;
            stroke-linecap: round;
            transition: stroke-dasharray 1s ease;
        }
        
        .timer-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 14px;
            font-weight: bold;
            color: #374151;
        }
        
        .timer-info {
            flex: 1;
            text-align: left;
        }
        
        .timer-title {
            font-weight: 600;
            color: #374151;
            margin-bottom: 4px;
            font-size: 16px;
        }
        
        .timer-subtitle {
            font-size: 14px;
            color: #6b7280;
        }
        
        .timer-expired {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            border: 2px dashed #10b981;
        }
        
        .timer-expired .timer-circle-progress {
            stroke: #10b981;
        }
        
        .resend-button {
            background: linear-gradient(135deg, #6366f1 0%, #3b82f6 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
            font-size: 14px;
        }
        
        .resend-button:hover {
            background: linear-gradient(135deg, #5856e8 0%, #2563eb 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        }
        
        .resend-button:disabled {
            background: #9ca3af;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
    </style>
    <link rel="icon" type="image/png" href="<?= base_url('images/branding/paxs-icon-32.png') ?>">
</head>
<body class="min-h-screen purple-gradient-subtle flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-8 space-y-6">
        <!-- Header Section -->
        <div class="text-center space-y-3">
            <!-- User Profile Section -->
            <?php if (isset($user)): ?>
                <div class="mb-6">
                    <div class="mx-auto w-20 h-20 rounded-full overflow-hidden border-4 border-indigo-100 mb-3">
                        <img src="<?= esc($user['photo_url']) ?>" alt="Profile" class="w-full h-full object-cover" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iODAiIGhlaWdodD0iODAiIHZpZXdCb3g9IjAgMCA4MCA4MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iNDAiIGN5PSI0MCIgcj0iNDAiIGZpbGw9IiM2MzY2ZjEiLz4KPGV4dCB4PSI0MCIgeT0iNDgiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIyNCIgZm9udC13ZWlnaHQ9ImJvbGQiIGZpbGw9IndoaXRlIiB0ZXh0LWFuY2hvcj0ibWlkZGxlIj5VPC90ZXh0Pgo8L3N2Zz4K'"/>
                    </div>
                    <h2 class="text-lg font-semibold text-gray-800"><?= esc($user['name']) ?></h2>
                    <p class="text-sm text-gray-500"><?= esc($user['email']) ?></p>
                    <?php if (!empty($user['student_id_number'])): ?>
                        <p class="text-xs text-gray-400"><?= esc($user['student_id_number']) ?></p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="mx-auto w-16 h-16 purple-gradient rounded-full flex items-center justify-center mb-4">
                    <i class="fas fa-shield-alt text-white text-2xl"></i>
                </div>
            <?php endif; ?>
            
            <h1 class="text-2xl font-bold text-gray-800">Verify Reset Code</h1>
            <p class="text-gray-600">Enter the 6-digit code sent to your email</p>
        </div>

        <!-- Code Input Section -->
        <div class="space-y-6">
            <form id="verifyForm" class="space-y-6" method="POST" action="<?= base_url('verify-password-reset') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="verification_code" id="hiddenCode" value="">
                
                <!-- 6-Digit Code Input -->
                <div class="space-y-2">
                    <label class="block text-sm font-medium text-gray-700">Verification Code</label>
                    <div class="flex justify-center space-x-2" id="codeInputs">
                        <input type="text" maxlength="1" class="w-12 h-12 text-center text-xl font-bold border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 code-input" data-index="0">
                        <input type="text" maxlength="1" class="w-12 h-12 text-center text-xl font-bold border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 code-input" data-index="1">
                        <input type="text" maxlength="1" class="w-12 h-12 text-center text-xl font-bold border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 code-input" data-index="2">
                        <input type="text" maxlength="1" class="w-12 h-12 text-center text-xl font-bold border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 code-input" data-index="3">
                        <input type="text" maxlength="1" class="w-12 h-12 text-center text-xl font-bold border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 code-input" data-index="4">
                        <input type="text" maxlength="1" class="w-12 h-12 text-center text-xl font-bold border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 code-input" data-index="5">
                    </div>
                </div>

                <!-- Alert Messages -->
                <div id="alertContainer" class="space-y-2"></div>

                <!-- Auto-verification status -->
                <div id="verificationStatus" class="hidden text-center py-4">
                    <div class="inline-flex items-center text-indigo-600">
                        <svg class="animate-spin h-5 w-5 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Verifying reset code...
                    </div>
                </div>
            </form>
        </div>

        <!-- Footer Links -->
        <div class="text-center space-y-2">
            <!-- Enhanced Timer Section -->
            <div id="timerContainer" class="timer-container">
                <div class="timer-circle">
                    <svg>
                        <circle cx="24" cy="24" r="20" class="timer-circle-bg"></circle>
                        <circle cx="24" cy="24" r="20" class="timer-circle-progress" 
                                stroke-dasharray="125.6" stroke-dashoffset="0" id="timerProgress"></circle>
                    </svg>
                    <div class="timer-text" id="timerText">180</div>
                </div>
                <div class="timer-info">
                    <div class="timer-title" id="timerTitle">Resend available in</div>
                    <div class="timer-subtitle" id="timerSubtitle">Password reset code expires in 3 minutes</div>
                </div>
            </div>
            
            <!-- Resend Button -->
            <div class="text-center mb-4">
                <button type="button" 
                        id="resendBtn"
                        class="resend-button hidden">
                    <i class="mdi mdi-email-send mr-2"></i>
                    Resend Reset Code
                </button>
            </div>
            
            <p class="text-xs text-gray-400">
                <a href="<?= base_url('forgot-password') ?>" class="hover:text-indigo-500 transition-colors">
                    <i class="fas fa-arrow-left mr-1"></i>Back to Forgot Password
                </a>
            </p>
        </div>
    </div>

    <!-- JavaScript with Enhanced CSRF Debugging -->
    <script>
        // CSRF Configuration with Multiple Fallback Methods
        let CSRF_TOKEN_NAME = '<?= $csrf_token_name ?>';
        let CSRF_TOKEN_VALUE = '<?= $csrf_hash_value ?>';
        const BASE_URL = '<?= base_url() ?>'.replace(/\/$/, '') + '/';
        
        // Enhanced CSRF Token Detection
        function detectCSRFTokens() {
            console.log('=== CSRF TOKEN DETECTION ===');
            
            // Method 1: Direct PHP variables
            console.log('Method 1 - PHP Direct:');
            console.log('  Token Name:', CSRF_TOKEN_NAME);
            console.log('  Token Value:', CSRF_TOKEN_VALUE ? CSRF_TOKEN_VALUE.substring(0, 10) + '...' : 'EMPTY');
            
            // Method 2: Meta tags by name
            const metaTokenName = document.querySelector('meta[name="csrf-token-name"]')?.getAttribute('content');
            const metaTokenValue = document.querySelector('meta[name="csrf-token-value"]')?.getAttribute('content');
            console.log('Method 2 - Meta Tags:');
            console.log('  Token Name:', metaTokenName);
            console.log('  Token Value:', metaTokenValue ? metaTokenValue.substring(0, 10) + '...' : 'EMPTY');
            
            // Method 3: Dynamic meta tag
            const dynamicMeta = document.querySelector('meta[name^="csrf"]');
            if (dynamicMeta) {
                const dynamicName = dynamicMeta.getAttribute('name');
                const dynamicValue = dynamicMeta.getAttribute('content');
                console.log('Method 3 - Dynamic Meta:');
                console.log('  Token Name:', dynamicName);
                console.log('  Token Value:', dynamicValue ? dynamicValue.substring(0, 10) + '...' : 'EMPTY');
                
                // Use dynamic if available
                if (dynamicName && dynamicValue) {
                    CSRF_TOKEN_NAME = dynamicName;
                    CSRF_TOKEN_VALUE = dynamicValue;
                }
            }
            
            // Final verification
            console.log('=== FINAL CSRF CONFIG ===');
            console.log('Using Token Name:', CSRF_TOKEN_NAME);
            console.log('Using Token Value:', CSRF_TOKEN_VALUE ? CSRF_TOKEN_VALUE.substring(0, 10) + '...' : 'EMPTY');
            console.log('BASE_URL:', BASE_URL);
            
            // Additional environment info
            console.log('=== ENVIRONMENT INFO ===');
            console.log('User Agent:', navigator.userAgent);
            console.log('Current URL:', window.location.href);
            console.log('Document Ready State:', document.readyState);
            
            return {
                name: CSRF_TOKEN_NAME,
                value: CSRF_TOKEN_VALUE,
                valid: !!(CSRF_TOKEN_NAME && CSRF_TOKEN_VALUE)
            };
        }
        
        // Run CSRF detection immediately
        const csrfConfig = detectCSRFTokens();
        
        const codeInputs = document.querySelectorAll('.code-input');
        const verifyForm = document.getElementById('verifyForm');
        const verifyBtn = document.getElementById('verifyBtn');
        const verifyBtnText = document.getElementById('verifyBtnText');
        const verifyBtnLoading = document.getElementById('verifyBtnLoading');
        const alertContainer = document.getElementById('alertContainer');
        const resendBtn = document.getElementById('resendBtn');
        
        // Enhanced Timer Variables
        let countdown = 0;
        let timerInterval = null;
        const TIMER_DURATION = 180; // 3 minutes for password reset
        const STORAGE_KEY = 'password_reset_timer';
        const CIRCLE_CIRCUMFERENCE = 125.6; // 2 * π * 20 (radius)

        // Auto-focus first input
        codeInputs[0].focus();
        
        // Enhanced timer functions
        function saveTimerState(timeLeft) {
            const timerData = {
                timeLeft: timeLeft,
                timestamp: Date.now(),
                page: 'password_reset'
            };
            localStorage.setItem(STORAGE_KEY, JSON.stringify(timerData));
        }

        function loadTimerState() {
            try {
                const stored = localStorage.getItem(STORAGE_KEY);
                if (!stored) return null;
                
                const timerData = JSON.parse(stored);
                
                // Check if timer is for the same page
                if (timerData.page !== 'password_reset') {
                    localStorage.removeItem(STORAGE_KEY);
                    return null;
                }
                
                // Calculate remaining time
                const elapsed = Math.floor((Date.now() - timerData.timestamp) / 1000);
                const remaining = timerData.timeLeft - elapsed;
                
                return remaining > 0 ? remaining : 0;
            } catch (e) {
                localStorage.removeItem(STORAGE_KEY);
                return null;
            }
        }

        function updateTimerDisplay(timeLeft) {
            const timerText = document.getElementById('timerText');
            const timerTitle = document.getElementById('timerTitle');
            const timerSubtitle = document.getElementById('timerSubtitle');
            const timerProgress = document.getElementById('timerProgress');
            const timerContainer = document.getElementById('timerContainer');
            const resendBtn = document.getElementById('resendBtn');
            
            if (timeLeft > 0) {
                // Format time as MM:SS
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                const formattedTime = `${minutes}:${seconds.toString().padStart(2, '0')}`;
                
                timerText.textContent = formattedTime;
                timerTitle.textContent = 'Resend available in';
                timerSubtitle.textContent = `${timeLeft} seconds remaining`;
                
                // Update circular progress
                const progress = (timeLeft / TIMER_DURATION) * CIRCLE_CIRCUMFERENCE;
                timerProgress.style.strokeDashoffset = CIRCLE_CIRCUMFERENCE - progress;
                
                // Reset container style
                timerContainer.classList.remove('timer-expired');
                resendBtn.classList.add('hidden');
                
            } else {
                // Timer expired
                timerText.textContent = '✓';
                timerTitle.textContent = 'Ready to resend!';
                timerSubtitle.textContent = 'Click the button below to resend';
                
                // Complete the circle
                timerProgress.style.strokeDashoffset = CIRCLE_CIRCUMFERENCE;
                
                // Update styling
                timerContainer.classList.add('timer-expired');
                resendBtn.classList.remove('hidden');
                resendBtn.disabled = false;
                resendBtn.innerHTML = '<i class="mdi mdi-email-send mr-2"></i>Resend Reset Code';
                
                // Clear stored timer
                localStorage.removeItem(STORAGE_KEY);
            }
        }

        function startTimer(initialTime = TIMER_DURATION) {
            countdown = initialTime;
            
            // Clear any existing timer
            if (timerInterval) {
                clearInterval(timerInterval);
            }
            
            // Update display immediately
            updateTimerDisplay(countdown);
            
            // Start interval
            timerInterval = setInterval(() => {
                countdown--;
                saveTimerState(countdown);
                updateTimerDisplay(countdown);
                
                if (countdown <= 0) {
                    clearInterval(timerInterval);
                    timerInterval = null;
                }
            }, 1000);
        }

        // Handle input navigation and auto-advance
        codeInputs.forEach((input, index) => {
            input.addEventListener('input', function(e) {
                const value = e.target.value;
                
                // Only allow numbers
                if (!/^[0-9]$/.test(value) && value !== '') {
                    e.target.value = '';
                    return;
                }
                
                // Move to next input
                if (value && index < codeInputs.length - 1) {
                    codeInputs[index + 1].focus();
                }
                
                // Auto-submit when all fields are filled
                if (value && index === codeInputs.length - 1) {
                    const allFilled = Array.from(codeInputs).every(input => input.value !== '');
                    if (allFilled) {
                        const code = Array.from(codeInputs).map(input => input.value).join('');
                        if (/^\d{6}$/.test(code)) {
                            document.getElementById('hiddenCode').value = code;
                            
                            // Show verification status
                            document.getElementById('verificationStatus').classList.remove('hidden');
                            
                            // Disable all inputs during verification
                            codeInputs.forEach(inp => inp.disabled = true);
                            
                            console.log('[AUTO-SUBMIT] All fields filled, submitting code:', code);
                            setTimeout(() => {
                                // Trigger form submission programmatically
                                submitVerificationForm(code);
                            }, 300);
                        }
                    }
                }
            });
            
            input.addEventListener('keydown', function(e) {
                // Handle backspace navigation
                if (e.key === 'Backspace' && !e.target.value && index > 0) {
                    codeInputs[index - 1].focus();
                }
                
                // Handle paste
                if (e.key === 'v' && (e.ctrlKey || e.metaKey)) {
                    e.preventDefault();
                    navigator.clipboard.readText().then(text => {
                        const digits = text.replace(/\D/g, '').slice(0, 6);
                        digits.split('').forEach((digit, i) => {
                            if (codeInputs[i]) {
                                codeInputs[i].value = digit;
                            }
                        });
                        
                        if (digits.length === 6) {
                            const code = digits;
                            document.getElementById('hiddenCode').value = code;
                            
                            // Show verification status
                            document.getElementById('verificationStatus').classList.remove('hidden');
                            
                            // Disable all inputs during verification
                            codeInputs.forEach(inp => inp.disabled = true);
                            
                            console.log('[PASTE-SUBMIT] Pasted code:', code);
                            setTimeout(() => {
                                submitVerificationForm(code);
                            }, 300);
                        }
                    });
                }
            });
        });

        // New function to handle automatic verification
        async function submitVerificationForm(code) {
            console.log('\n=== AUTO VERIFICATION STARTED ===');
            console.log('Timestamp:', new Date().toISOString());
            console.log('Verification Code:', code);
            
            try {
                // Re-detect CSRF tokens before sending
                const currentCSRF = detectCSRFTokens();
                console.log('Current CSRF Valid:', currentCSRF.valid);
                
                if (!currentCSRF.valid) {
                    throw new Error('CSRF tokens not available');
                }
                
                // Create FormData
                const formData = new FormData();
                formData.append('verification_code', code);
                formData.append(currentCSRF.name, currentCSRF.value);
                
                console.log('Sending auto-verification request...');
                
                const response = await fetch(`${BASE_URL}verify-password-reset`, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });
                
                console.log('Auto-verification Response Status:', response.status);
                
                if (response.status === 403) {
                    console.log('❌ 403 Forbidden on auto-verification');
                    showAlert('CSRF protection error. Please try manually.', 'error');
                    resetForm();
                    return;
                }
                
                if (!response.ok) {
                    console.log('❌ Auto-verification failed with status:', response.status);
                    showAlert(`Verification failed with status ${response.status}`, 'error');
                    resetForm();
                    return;
                }
                
                let result;
                try {
                    result = await response.json();
                    console.log('✅ Auto-verification Response:', result);
                } catch (e) {
                    console.log('❌ Failed to parse auto-verification JSON:', e.message);
                    showAlert('Invalid response format from server', 'error');
                    resetForm();
                    return;
                }
                
                if (result.success) {
                    console.log('✅ Auto-verification successful');
                    showAlert('Code verified successfully! Redirecting...', 'success');
                    setTimeout(() => {
                        window.location.href = result.redirect || `${BASE_URL}set-new-password`;
                    }, 1500);
                } else {
                    console.log('❌ Auto-verification failed:', result.message);
                    showAlert(result.message || 'Invalid verification code. Please try again.', 'error');
                    resetForm();
                }
            } catch (error) {
                console.log('\n=== AUTO-VERIFICATION ERROR ===');
                console.log('Error:', error.message);
                showAlert('Network error during auto-verification.', 'error');
                resetForm();
            } finally {
                console.log('=== AUTO VERIFICATION COMPLETED ===\n');
            }
        }

        // Function to reset form state
        function resetForm() {
            document.getElementById('verificationStatus').classList.add('hidden');
            codeInputs.forEach(inp => {
                inp.disabled = false;
                inp.value = '';
            });
            codeInputs[0].focus();
        }

        // Enhanced Form submission handler (fallback for manual submission)
        verifyForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const code = Array.from(codeInputs).map(input => input.value).join('');
            if (code.length === 6 && /^\d{6}$/.test(code)) {
                await submitVerificationForm(code);
            } else {
                showAlert('Please enter all 6 digits of the verification code.', 'error');
            }
        });

        // Enhanced Resend functionality with debugging and timer
        resendBtn.addEventListener('click', async function() {
            console.log('\n=== RESEND BUTTON CLICKED (Enhanced) ===');
            console.log('Timestamp:', new Date().toISOString());
            
            resendBtn.disabled = true;
            resendBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Sending...';
            
            try {
                // Re-detect CSRF tokens
                const currentCSRF = detectCSRFTokens();
                console.log('Resend CSRF Valid:', currentCSRF.valid);
                
                if (!currentCSRF.valid) {
                    throw new Error('CSRF tokens not available for resend');
                }
                
                // Create FormData for resend
                const formData = new FormData();
                formData.append('resend', 'true');
                // CSRF disabled globally - no token appended
                
                console.log('Resend FormData:');
                for (let [key, value] of formData.entries()) {
                    if (key === currentCSRF.name) {
                        console.log(`  ${key}: ${value.substring(0, 10)}...`);
                    } else {
                        console.log(`  ${key}: ${value}`);
                    }
                }
                
                console.log('Sending resend request to:', `${BASE_URL}resend-password-reset-code`);
                
                const response = await fetch(`${BASE_URL}resend-password-reset-code`, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });
                
                console.log('Resend Response Status:', response.status);
                
                if (response.status === 403) {
                    console.log('❌ 403 Forbidden on resend');
                    let errorText = '';
                    try {
                        errorText = await response.text();
                        console.log('Resend Error Body:', errorText.substring(0, 500));
                    } catch (e) {
                        console.log('Could not read resend error:', e.message);
                    }
                    showAlert('CSRF protection blocking resend. Check console.', 'error');
                    return;
                }
                
                if (!response.ok) {
                    console.log('❌ Resend failed with status:', response.status);
                    let errorText = '';
                    try {
                        errorText = await response.text();
                        console.log('Resend Error Body:', errorText.substring(0, 500));
                    } catch (e) {
                        console.log('Could not read resend error:', e.message);
                    }
                    showAlert(`Resend failed with status ${response.status}`, 'error');
                    return;
                }
                
                let result;
                try {
                    result = await response.json();
                    console.log('✅ Resend Response:', result);
                } catch (e) {
                    console.log('❌ Failed to parse resend JSON:', e.message);
                    const responseText = await response.text();
                    console.log('Resend Raw response:', responseText.substring(0, 500));
                    showAlert('Invalid resend response format', 'error');
                    return;
                }
                
                if (result.success) {
                    console.log('✅ Resend successful');
                    showAlert('New password reset code sent to your email!', 'success');
                    startTimer(); // Start fresh timer
                } else {
                    console.log('❌ Resend failed:', result.message);
                    showAlert(result.message || 'Failed to resend code. Please try again.', 'error');
                }
            } catch (error) {
                console.log('\n=== RESEND ERROR ===');
                console.log('Error:', error.message);
                console.log('Stack:', error.stack);
                showAlert('Resend network error. Check console.', 'error');
            } finally {
                console.log('=== RESEND COMPLETED ===\n');
                if (resendBtn.classList.contains('hidden')) {
                    // Timer is active, don't reset button
                } else {
                    resendBtn.disabled = false;
                    resendBtn.innerHTML = '<i class="mdi mdi-email-send mr-2"></i>Resend Reset Code';
                }
            }
        });

        function showAlert(message, type) {
            alertContainer.innerHTML = '';
            
            const alertDiv = document.createElement('div');
            alertDiv.className = `p-4 rounded-lg ${type === 'success' ? 'bg-green-50 text-green-800 border border-green-200' : 'bg-red-50 text-red-800 border border-red-200'}`;
            
            alertDiv.innerHTML = `
                <div class="flex items-center">
                    <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'} mr-2"></i>
                    <span>${message}</span>
                </div>
            `;
            
            alertContainer.appendChild(alertDiv);
            
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.remove();
                }
            }, 5000);
        }
        
        // Log page load completion and initialize timer
        console.log('\n=== PASSWORD RESET VERIFICATION PAGE LOADED ===');
        console.log('Page ready for testing');
        console.log('Open browser console to see detailed debugging info when clicking verify');
        
        // Initialize timer - check for existing timer or start new one
        const existingTimer = loadTimerState();
        if (existingTimer && existingTimer > 0) {
            // Resume existing timer
            console.log('Resuming existing timer with', existingTimer, 'seconds remaining');
            startTimer(existingTimer);
        } else {
            // Start fresh timer (auto-start on page load) - 3 minutes for password reset
            console.log('Starting fresh 3-minute timer on page load');
            startTimer();
        }
        
        // Clean up timer on page unload
        window.addEventListener('beforeunload', function() {
            if (timerInterval) {
                clearInterval(timerInterval);
            }
        });
    </script>
</body>
</html>