<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - PRODAXSYS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .code-input {
            width: 3rem;
            height: 3rem;
            text-align: center;
            font-size: 1.5rem;
            font-weight: bold;
            border: 2px solid #d1d5db;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
        }
        .code-input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        .resend-timer {
            color: #6b7280;
        }
        .pulse-animation {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        
        /* Enhanced Timer Styles */
        .timer-container {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            padding: 16px;
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
            border-radius: 12px;
            margin: 16px 0;
        }
        
        .timer-circle {
            position: relative;
            width: 48px;
            height: 48px;
        }
        
        .timer-circle svg {
            transform: rotate(-90deg);
            width: 48px;
            height: 48px;
        }
        
        .timer-circle-bg {
            fill: none;
            stroke: #e5e7eb;
            stroke-width: 4;
        }
        
        .timer-circle-progress {
            fill: none;
            stroke: #3b82f6;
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
        }
        
        .timer-subtitle {
            font-size: 14px;
            color: #6b7280;
        }
        
        .timer-expired {
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
            border: 2px dashed #d1d5db;
        }
        
        .timer-expired .timer-circle-progress {
            stroke: #10b981;
        }
        
        .resend-button {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .resend-button:hover {
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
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
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="max-w-md w-full space-y-8 p-8">
        <div class="bg-white rounded-lg shadow-md p-8">
            <!-- Header -->
            <div class="text-center mb-8">
                <div class="w-16 h-16 bg-blue-600 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-envelope-open text-white text-2xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-gray-900">Email Verification</h2>
                <p class="text-gray-600 text-sm mt-2">Enter the 6-digit code sent to your email</p>
            </div>

            <!-- Email Info -->
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                <div class="flex items-center">
                    <i class="fas fa-info-circle text-blue-600 mr-3"></i>
                    <div>
                        <p class="text-sm text-blue-800">
                            Verification code sent to: <strong><?= $email ?></strong>
                        </p>
                        <p class="text-xs text-blue-600 mt-1">
                            Check your inbox and spam folder. Code expires in 3 minutes.
                        </p>
                        <?php if (isset($debug_user_id)): ?>
                        <p class="text-xs text-gray-500 mt-1">
                            Debug: User ID <?= $debug_user_id ?>
                        </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Alert Messages -->
            <?php if (session()->getFlashdata('error')): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded mb-6">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <?= session()->getFlashdata('error') ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (session()->getFlashdata('success')): ?>
                <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded mb-6">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle mr-2"></i>
                        <?= session()->getFlashdata('success') ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Verification Form -->
            <form action="<?= base_url('verify-email-code') ?>" method="post" class="space-y-6" id="verifyForm">
                <?= csrf_field() ?>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-4 text-center">
                        Enter Verification Code
                    </label>
                    
                    <!-- Code Input Fields -->
                    <div class="flex justify-center space-x-2 mb-4">
                        <input type="text" maxlength="1" class="code-input" id="code1" oninput="moveToNext(this, 'code2')" onkeydown="handleBackspace(this, event)" />
                        <input type="text" maxlength="1" class="code-input" id="code2" oninput="moveToNext(this, 'code3')" onkeydown="handleBackspace(this, event, 'code1')" />
                        <input type="text" maxlength="1" class="code-input" id="code3" oninput="moveToNext(this, 'code4')" onkeydown="handleBackspace(this, event, 'code2')" />
                        <input type="text" maxlength="1" class="code-input" id="code4" oninput="moveToNext(this, 'code5')" onkeydown="handleBackspace(this, event, 'code3')" />
                        <input type="text" maxlength="1" class="code-input" id="code5" oninput="moveToNext(this, 'code6')" onkeydown="handleBackspace(this, event, 'code4')" />
                        <input type="text" maxlength="1" class="code-input" id="code6" oninput="autoSubmit()" onkeydown="handleBackspace(this, event, 'code5')" />
                    </div>
                    
                    <!-- Hidden field for the complete code -->
                    <input type="hidden" name="verification_code" id="verification_code" />
                </div>

                <!-- Auto-verification status -->
                <div id="verificationStatus" class="hidden text-center py-2">
                    <div class="inline-flex items-center text-blue-600">
                        <svg class="animate-spin h-5 w-5 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Verifying code...
                    </div>
                </div>
            </form>

            <!-- Enhanced Resend Section with Timer -->
            <div class="mt-6">
                <p class="text-sm text-gray-600 mb-3 text-center">Didn't receive the code?</p>
                
                <!-- Timer Container -->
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
                        <div class="timer-subtitle" id="timerSubtitle">Check your email and spam folder</div>
                    </div>
                </div>
                
                <!-- Resend Button -->
                <div class="text-center mt-4">
                    <button type="button" 
                            onclick="resendCode()" 
                            id="resendBtn"
                            class="resend-button hidden">
                        <i class="fas fa-redo mr-2"></i>
                        Resend Verification Code
                    </button>
                </div>
            </div>

            <!-- Footer Links -->
            <div class="mt-8 text-center space-y-2">
                <div>
                    <a href="<?= base_url('login') ?>" class="text-sm text-gray-600 hover:text-gray-900">
                        <i class="fas fa-arrow-left mr-1"></i>
                        Back to Login
                    </a>
                </div>
                <div>
                    <a href="<?= base_url('/') ?>" class="text-sm text-gray-600 hover:text-gray-900">
                        <i class="fas fa-home mr-1"></i>
                        Back to Store
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        let countdown = 0;
        let timerInterval = null;
        const TIMER_DURATION = 180; // 3 minutes
        const STORAGE_KEY = 'email_verification_timer';
        const CIRCLE_CIRCUMFERENCE = 125.6; // 2 * π * 20 (radius)

        function moveToNext(current, nextId) {
            if (current.value.length === current.maxLength) {
                if (nextId) {
                    document.getElementById(nextId).focus();
                }
                updateVerificationCode();
            }
        }

        function handleBackspace(current, event, prevId) {
            if (event.key === 'Backspace' && current.value === '' && prevId) {
                document.getElementById(prevId).focus();
            }
            setTimeout(updateVerificationCode, 10);
        }

        function updateVerificationCode() {
            const codes = [];
            for (let i = 1; i <= 6; i++) {
                codes.push(document.getElementById(`code${i}`).value);
            }
            
            const fullCode = codes.join('');
            document.getElementById('verification_code').value = fullCode;
            
            // Auto-submit when 6 digits are entered
            if (fullCode.length === 6 && /^\d{6}$/.test(fullCode)) {
                // Show verification status
                document.getElementById('verificationStatus').classList.remove('hidden');
                
                // Disable all input fields to prevent changes during verification
                for (let i = 1; i <= 6; i++) {
                    document.getElementById(`code${i}`).disabled = true;
                }
                
                // Auto-submit after a short delay for better UX
                setTimeout(() => {
                    document.getElementById('verifyForm').submit();
                }, 300);
            } else {
                // Hide verification status if code is incomplete
                document.getElementById('verificationStatus').classList.add('hidden');
                
                // Re-enable input fields if they were disabled
                for (let i = 1; i <= 6; i++) {
                    document.getElementById(`code${i}`).disabled = false;
                }
            }
        }

        function autoSubmit() {
            updateVerificationCode();
        }

        // Enhanced timer functions
        function saveTimerState(timeLeft) {
            const timerData = {
                timeLeft: timeLeft,
                timestamp: Date.now(),
                email: '<?= $email ?>'
            };
            localStorage.setItem(STORAGE_KEY, JSON.stringify(timerData));
        }

        function loadTimerState() {
            try {
                const stored = localStorage.getItem(STORAGE_KEY);
                if (!stored) return null;
                
                const timerData = JSON.parse(stored);
                
                // Check if timer is for the same email
                if (timerData.email !== '<?= $email ?>') {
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
                resendBtn.innerHTML = '<i class="fas fa-redo mr-2"></i>Resend Verification Code';
                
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

        async function resendCode() {
            const resendBtn = document.getElementById('resendBtn');
            
            // Show loading state
            resendBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Sending...';
            resendBtn.disabled = true;
            
            try {
                // Get CSRF token
                const csrfToken = document.querySelector('input[name="<?= csrf_token() ?>"]').value;
                
                const formData = new FormData();
                formData.append('<?= csrf_token() ?>', csrfToken);
                
                const response = await fetch('<?= base_url('resend-email-code') ?>', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showMessage(result.message, 'success');
                    startTimer(); // Start fresh timer
                } else {
                    throw new Error(result.message || 'Failed to resend code');
                }
            } catch (error) {
                showMessage(error.message || 'Failed to resend code. Please try again.', 'error');
                resendBtn.innerHTML = '<i class="fas fa-redo mr-2"></i>Resend Verification Code';
                resendBtn.disabled = false;
            }
        }
        
        // Legacy function for backwards compatibility
        function startResendTimer() {
            startTimer();
        }

        function showMessage(message, type) {
            // Create or update message element
            let messageEl = document.getElementById('dynamicMessage');
            if (!messageEl) {
                messageEl = document.createElement('div');
                messageEl.id = 'dynamicMessage';
                document.querySelector('.bg-white').insertBefore(messageEl, document.querySelector('form'));
            }
            
            const bgColor = type === 'success' ? 'bg-green-50 border-green-200 text-green-700' : 'bg-red-50 border-red-200 text-red-700';
            const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
            
            messageEl.className = `${bgColor} border px-4 py-3 rounded mb-6`;
            messageEl.innerHTML = `
                <div class="flex items-center">
                    <i class="fas ${icon} mr-2"></i>
                    ${message}
                </div>
            `;
            
            // Auto-remove after 5 seconds
            setTimeout(() => {
                if (messageEl) {
                    messageEl.remove();
                }
            }, 5000);
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('code1').focus();
            updateVerificationCode();
            
            // Initialize timer - check for existing timer or start new one
            const existingTimer = loadTimerState();
            if (existingTimer && existingTimer > 0) {
                // Resume existing timer
                startTimer(existingTimer);
            } else {
                // Start fresh timer (auto-start on page load)
                startTimer();
            }
            
            // Handle paste events
            document.addEventListener('paste', function(e) {
                const pastedData = e.clipboardData.getData('text');
                if (pastedData && pastedData.length === 6 && /^\d{6}$/.test(pastedData)) {
                    for (let i = 0; i < 6; i++) {
                        document.getElementById(`code${i + 1}`).value = pastedData[i];
                    }
                    // Trigger auto-submission when code is pasted
                    updateVerificationCode();
                    e.preventDefault();
                }
            });
            
            // Clean up timer on page unload
            window.addEventListener('beforeunload', function() {
                if (timerInterval) {
                    clearInterval(timerInterval);
                }
            });
        });
    </script>
</body>
</html>