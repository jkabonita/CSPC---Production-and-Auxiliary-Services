<!-- Password Setup Modal -->
<div id="password-setup-modal" role="dialog" aria-modal="true" aria-labelledby="password-setup-title" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[999] hidden flex items-center justify-center p-4">
    <div class="bg-white border border-stroke shadow-6 rounded-xl max-w-md w-full p-8 relative max-h-[calc(100dvh-2rem)] overflow-y-auto">
        <!-- Modal Header -->
        <div class="text-center mb-6">
            <div class="w-16 h-16 bg-meta-1/10 rounded-xl flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-meta-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-9a2 2 0 00-2-2H6a2 2 0 00-2 2v9a2 2 0 002 2zm10-12V9a4 4 0 00-8 0v2m8 0V9a4 4 0 00-4-4 4 4 0 00-4 4v2m8 0H6"/>
                </svg>
            </div>
            <h3 id="password-setup-title" class="text-title-sm font-bold text-black mb-2">Set Up Your Password</h3>
            <p class="text-bodydark text-sm">
                Your account doesn't have a password yet. Please create a secure password to protect your account.
            </p>
        </div>
        
        <!-- Password Setup Form -->
        <form id="password-setup-form" class="space-y-6">
            <!-- Password Requirements Info -->
            <div class="bg-meta-3/10 border border-meta-3/20 rounded-xl p-4">
                <div class="flex items-start space-x-3">
                    <div class="w-6 h-6 bg-meta-3 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                        <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="font-medium text-meta-3 text-sm mb-2">Password Requirements:</p>
                        <ul class="text-xs text-meta-3/80 space-y-1">
                            <li id="req-length" class="flex items-center space-x-2">
                                <span class="requirement-icon text-meta-6">×</span>
                                <span>At least 8 characters long</span>
                            </li>
                            <li id="req-lower" class="flex items-center space-x-2">
                                <span class="requirement-icon text-meta-6">×</span>
                                <span>One lowercase letter (a-z)</span>
                            </li>
                            <li id="req-number" class="flex items-center space-x-2">
                                <span class="requirement-icon text-meta-6">×</span>
                                <span>One number (0-9)</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <!-- Password Input -->
            <div class="relative">
                <label for="setup-password" class="block text-sm font-medium text-black mb-2">
                    New Password <span class="text-meta-1">*</span>
                </label>
                <div class="relative">
                    <input type="password" 
                           id="setup-password" 
                           name="password" 
                           placeholder="Enter a secure password"
                           class="w-full px-4 py-3 border border-stroke rounded-xl bg-white text-black placeholder-bodydark focus:border-primary focus:ring-primary transition-all duration-200 pr-12">
                    <button type="button" onclick="togglePasswordVisibility('setup-password')" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-bodydark hover:text-black transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                    </button>
                </div>
                <div id="password-strength" class="mt-2 hidden">
                    <div class="w-full bg-gray rounded-full h-2">
                        <div id="strength-bar" class="h-2 rounded-full transition-all duration-300" style="width: 0%"></div>
                    </div>
                    <p id="strength-text" class="text-xs mt-1"></p>
                </div>
            </div>
            
            <!-- Confirm Password Input -->
            <div class="relative">
                <label for="setup-confirm-password" class="block text-sm font-medium text-black mb-2">
                    Confirm Password <span class="text-meta-1">*</span>
                </label>
                <div class="relative">
                    <input type="password" 
                           id="setup-confirm-password" 
                           name="confirm_password" 
                           placeholder="Confirm your password"
                           class="w-full px-4 py-3 border border-stroke rounded-xl bg-white text-black placeholder-bodydark focus:border-primary focus:ring-primary transition-all duration-200 pr-12">
                    <button type="button" onclick="togglePasswordVisibility('setup-confirm-password')" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-bodydark hover:text-black transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                    </button>
                </div>
                <div id="password-match" class="mt-1 text-xs hidden">
                    <span id="match-text"></span>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="flex space-x-3 pt-4">
                <button type="button"
                        id="password-setup-later-btn"
                        onclick="deferPasswordSetup()"
                        class="flex-1 px-4 py-3 border border-stroke text-black font-semibold rounded-xl hover:bg-gray transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed">
                    Set up later
                </button>
                <button type="submit" 
                        id="password-setup-btn"
                        disabled
                        class="flex-1 px-6 py-3 bg-primary text-white font-semibold rounded-xl hover:bg-primary/90 transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed">
                    Set Password
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const passwordInput = document.getElementById('setup-password');
    const confirmPasswordInput = document.getElementById('setup-confirm-password');
    const form = document.getElementById('password-setup-form');
    const submitBtn = document.getElementById('password-setup-btn');
    const laterBtn = document.getElementById('password-setup-later-btn');
    
    console.log('🔐 Password modal loaded, elements found:', {
        passwordInput: !!passwordInput,
        confirmPasswordInput: !!confirmPasswordInput,
        form: !!form,
        submitBtn: !!submitBtn
    });
    
    // Password validation functions
    function validatePassword(password) {
        if (!password) {
            console.log('❌ No password provided');
            return { score: 0, valid: false };
        }
        
        const requirements = {
            length: password.length >= 8,
            lower: /[a-z]/.test(password),
            number: /\d/.test(password)
        };
        
        console.log('🔍 Password requirements check:', {
            password: password.substring(0, 3) + '***',
            requirements
        });
        
        // Update requirement indicators
        updateRequirement('req-length', requirements.length);
        updateRequirement('req-lower', requirements.lower);
        updateRequirement('req-number', requirements.number);
        
        // Calculate strength score
        const score = Object.values(requirements).filter(Boolean).length;
        updatePasswordStrength(score, password);
        
        // Password is valid if score is 2 or higher (fair, good, or strong)
        const isValid = score >= 2;
        console.log('✅ Password validation result:', { score, isValid });
        return { score, valid: isValid };
    }
    
    function updateRequirement(id, met) {
        const element = document.getElementById(id);
        if (!element) {
            console.log('❌ Element not found:', id);
            return;
        }
        
        const icon = element.querySelector('.requirement-icon');
        
        if (met) {
            icon.textContent = '✓';
            icon.className = 'requirement-icon text-meta-3';
            element.className = element.className.replace('text-meta-3/80', 'text-meta-3');
        } else {
            icon.textContent = '×';
            icon.className = 'requirement-icon text-meta-6';
            element.className = element.className.replace('text-meta-3', 'text-meta-3/80');
        }
    }
    
    function updatePasswordStrength(score, password) {
        const strengthBar = document.getElementById('strength-bar');
        const strengthText = document.getElementById('strength-text');
        const strengthContainer = document.getElementById('password-strength');
        
        if (!strengthBar || !strengthText || !strengthContainer) {
            console.log('❌ Strength elements not found');
            return;
        }
        
        if (password.length === 0) {
            strengthContainer.classList.add('hidden');
            return;
        }
        
        strengthContainer.classList.remove('hidden');
        
        const colors = ['bg-meta-1', 'bg-meta-6', 'bg-meta-6', 'bg-secondary', 'bg-meta-3'];
        const texts = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];
        const widths = ['20%', '40%', '60%', '80%', '100%'];
        
        strengthBar.className = `h-2 rounded-full transition-all duration-300 ${colors[score]}`;
        strengthBar.style.width = widths[score];
        strengthText.textContent = texts[score];
        strengthText.className = `text-xs mt-1 ${score >= 3 ? 'text-meta-3' : score >= 2 ? 'text-meta-6' : 'text-meta-1'}`;
    }
    
    function validatePasswordMatch() {
        const password = passwordInput.value;
        const confirmPassword = confirmPasswordInput.value;
        const matchContainer = document.getElementById('password-match');
        const matchText = document.getElementById('match-text');
        
        if (!matchContainer || !matchText) {
            console.log('❌ Match elements not found');
            return false;
        }
        
        if (confirmPassword.length === 0) {
            matchContainer.classList.add('hidden');
            return password.length === 0; // If both empty, consider it a match
        }
        
        matchContainer.classList.remove('hidden');
        
        const isMatch = password === confirmPassword;
        
        if (isMatch) {
            matchText.textContent = '✓ Passwords match';
            matchText.className = 'text-meta-3';
        } else {
            matchText.textContent = '× Passwords do not match';
            matchText.className = 'text-meta-1';
        }
        
        console.log('🔄 Password match check:', {
            password: password.length > 0 ? 'has value' : 'empty',
            confirmPassword: confirmPassword.length > 0 ? 'has value' : 'empty',
            isMatch
        });
        
        return isMatch;
    }
    
    function updateSubmitButton() {
        if (!passwordInput || !confirmPasswordInput || !submitBtn) {
            console.log('❌ Required elements not found for submit button update');
            return;
        }
        
        const password = passwordInput.value;
        const confirmPassword = confirmPasswordInput.value;
        
        const passwordValidation = validatePassword(password);
        const passwordsMatch = validatePasswordMatch();
        const bothFieldsFilled = password.length > 0 && confirmPassword.length > 0;
        const canSubmit = passwordValidation.valid && passwordsMatch && bothFieldsFilled;
        
        console.log('🔐 Submit button update:', {
            password: password.substring(0, 3) + '***',
            confirmPassword: confirmPassword.substring(0, 3) + '***',
            passwordScore: passwordValidation.score,
            passwordValid: passwordValidation.valid,
            passwordsMatch,
            bothFieldsFilled,
            canSubmit
        });
        
        submitBtn.disabled = !canSubmit;
        
        // Update button appearance
        if (canSubmit) {
            submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            submitBtn.classList.add('hover:bg-primary/90');
            console.log('✅ Submit button ENABLED');
        } else {
            submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
            submitBtn.classList.remove('hover:bg-primary/90');
            console.log('❌ Submit button DISABLED');
        }
    }
    
    // Event listeners
    if (passwordInput && confirmPasswordInput) {
        passwordInput.addEventListener('input', function() {
            console.log('📝 Password input changed');
            updateSubmitButton();
        });
        
        confirmPasswordInput.addEventListener('input', function() {
            console.log('📝 Confirm password input changed');
            updateSubmitButton();
        });
        
        // Initial state
        updateSubmitButton();
    } else {
        console.error('❌ Password input elements not found!');
    }
    
    // Form submission
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const password = passwordInput.value;
        const confirmPassword = confirmPasswordInput.value;
        
        const passwordValidation = validatePassword(password);
        if (!passwordValidation.valid) {
            window.Utils?.showToast('Password must meet at least 2 requirements (fair strength or higher).', 'error');
            return;
        }
        
        if (password !== confirmPassword) {
            window.Utils?.showToast('Passwords do not match.', 'error');
            return;
        }
        
        try {
            submitBtn.disabled = true;
            laterBtn.disabled = true;
            submitBtn.innerHTML = `
                <svg class="animate-spin w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                Setting Password...
            `;
            
            const response = await fetch(window.APP_CONFIG.baseUrl + '/api/profile/setup-password', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': window.APP_CONFIG.csrfToken
                },
                body: JSON.stringify({
                    password: password,
                    confirm_password: confirmPassword
                })
            });
            
            const result = await response.json();
            
            if (result.success) {
                window.Utils?.showToast(result.message, 'success');
                closePasswordSetupModal();
                
                console.log('✅ [PASSWORD-SETUP] Password set successfully, reloading page to refresh session...');
                
                // CRITICAL FIX: Reload the page to refresh session data
                // This prevents "Password already exists" error on next modal trigger
                // The session needs to be refreshed to reflect the new password state
                setTimeout(() => {
                    console.log('🔄 [PASSWORD-SETUP] Reloading page now...');
                    window.location.reload();
                }, 1500); // Give user time to see success message
            } else {
                throw new Error(result.message || 'Failed to setup password');
            }
            
        } catch (error) {
            console.error('Password setup error:', error);
            
            // Show detailed error information
            if (error.message.includes('validation failed') && error.debug) {
                let debugInfo = 'Password validation failed. Debug info:\n';
                debugInfo += `Length: ${error.debug.password_length} (need 8+)\n`;
                debugInfo += `Uppercase: ${error.debug.has_upper}\n`;
                debugInfo += `Lowercase: ${error.debug.has_lower}\n`;
                debugInfo += `Number: ${error.debug.has_number}\n`;
                debugInfo += `Special: ${error.debug.has_special}\n`;
                console.error(debugInfo);
            }
            
            window.Utils?.showToast(error.message || 'Something went wrong. Please try again.', 'error');
        } finally {
            submitBtn.disabled = false;
            laterBtn.disabled = false;
            submitBtn.innerHTML = 'Set Password';
        }
    });
});

function togglePasswordVisibility(inputId) {
    const input = document.getElementById(inputId);
    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    
    // Update icon
    const button = input.parentElement.querySelector('button');
    const icon = button.querySelector('svg');
    
    if (isPassword) {
        // Show eye-slash icon
        icon.innerHTML = `
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L8.464 8.464a11.952 11.952 0 00-2.597 1.414m2.011 8.293l4.242-4.242M15.536 8.464a11.952 11.952 0 012.597 1.414m-2.597-1.414l-2.011 8.293"/>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3l18 18"/>
        `;
    } else {
        // Show eye icon
        icon.innerHTML = `
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
        `;
    }
}

let passwordSetupDeferred = false;
let passwordSetupPreviousFocus = null;
function passwordSetupDeferralKey() {
    return 'paxs:password-setup-deferred:' + window.APP_CONFIG.studentId;
}

function isPasswordSetupDeferred() {
    try {
        return passwordSetupDeferred || sessionStorage.getItem(passwordSetupDeferralKey()) === '1';
    } catch (_) {
        return passwordSetupDeferred;
    }
}

function deferPasswordSetup() {
    if (document.getElementById('password-setup-later-btn').disabled) return;
    passwordSetupDeferred = true;
    try { sessionStorage.setItem(passwordSetupDeferralKey(), '1'); } catch (_) {}
    closePasswordSetupModal();
    if (window.studentSetupRequired?.includes('student_id')) window.showStudentIdSetupModal?.();
}

function showPasswordSetupModal() {
    const modal = document.getElementById('password-setup-modal');
    passwordSetupPreviousFocus = document.activeElement;
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    document.getElementById('setup-password').focus();
}

function closePasswordSetupModal() {
    const modal = document.getElementById('password-setup-modal');
    modal.classList.add('hidden');
    document.body.style.overflow = 'auto';
    
    // Reset form
    document.getElementById('password-setup-form').reset();
    document.getElementById('password-strength').classList.add('hidden');
    document.getElementById('password-match').classList.add('hidden');
    document.getElementById('password-setup-btn').disabled = true;
    passwordSetupPreviousFocus?.focus();
}

// Global functions
window.showPasswordSetupModal = showPasswordSetupModal;
window.closePasswordSetupModal = closePasswordSetupModal;
window.isPasswordSetupDeferred = isPasswordSetupDeferred;
window.deferPasswordSetup = deferPasswordSetup;
</script>
