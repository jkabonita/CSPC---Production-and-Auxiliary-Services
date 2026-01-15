<!DOCTYPE html>
<html lang="en" class="h-full bg-white">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - ProdAxSys | CSPC Campus Store</title>
    
    <?php helper('dynamic_url'); ?>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Inter Font -->
    <link rel="stylesheet" href="https://rsms.me/inter/inter.css">
    
    <!-- Tailwind Config -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['InterVariable', ...tailwind.defaultTheme.fontFamily.sans],
                    },
                }
            }
        }
    </script>
    
    <!-- Meta Tags -->
    <meta name="description" content="Set your new ProdAxSys password. Secure access to your CSPC Campus Store account.">
    <meta name="keywords" content="CSPC, campus store, password reset, ProdAxSys, new password">
</head>
<body class="h-full">
    <div class="flex min-h-full flex-col justify-center px-6 py-12 lg:px-8">
        <div class="sm:mx-auto sm:w-full sm:max-w-sm">
            <!-- Logo -->
            <div class="mx-auto h-16 w-16 flex items-center justify-center rounded-2xl bg-green-600 shadow-lg">
                <svg class="h-8 w-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m0 0a2 2 0 012 2m-2-2a2 2 0 00-2 2m2-2a2 2 0 012 2M9 7a2 2 0 012 2m0 0a2 2 0 012 2m-2-2a2 2 0 00-2 2m2-2a2 2 0 012 2M15 11a2 2 0 012 2m0 0a2 2 0 012 2m-2-2a2 2 0 00-2 2m2-2a2 2 0 012 2"/>
                </svg>
            </div>

            <!-- Header -->
            <h2 class="mt-10 text-center text-2xl/9 font-bold tracking-tight text-gray-900">Set new password</h2>
            <p class="mt-2 text-center text-sm text-gray-600">
                Create a strong password for your account: <span class="font-medium text-gray-900"><?= esc($email) ?></span>
            </p>
        </div>

        <div class="mt-10 sm:mx-auto sm:w-full sm:max-w-sm">
            <!-- Alert Messages -->
            <div id="alertContainer" class="mb-6">
                <?php if (session()->getFlashdata('error')): ?>
                    <div class="rounded-md bg-red-50 p-4 mb-6 border border-red-200">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-red-800">Error</h3>
                                <div class="mt-1 text-sm text-red-700">
                                    <p><?= session()->getFlashdata('error') ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (session()->getFlashdata('errors')): ?>
                    <div class="rounded-md bg-red-50 p-4 mb-6 border border-red-200">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-red-800">Validation Errors</h3>
                                <div class="mt-1 text-sm text-red-700">
                                    <ul class="list-disc list-inside space-y-1">
                                        <?php foreach (session()->getFlashdata('errors') as $error): ?>
                                            <li><?= esc($error) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Password Reset Form -->
            <form action="<?= site_url('reset-password') ?>" method="POST" class="space-y-6">
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= esc($token) ?>">
                
                <div>
                    <label for="password" class="block text-sm/6 font-medium text-gray-900">
                        New Password
                    </label>
                    <div class="mt-2 relative">
                        <input id="password" 
                               type="password" 
                               name="password" 
                               required 
                               autocomplete="new-password"
                               class="block w-full rounded-md bg-white px-3 py-1.5 text-base text-gray-900 outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 focus:outline-2 focus:-outline-offset-2 focus:outline-green-600 sm:text-sm/6" 
                               placeholder="Enter your new password">
                        <button type="button" 
                                id="togglePassword" 
                                class="absolute inset-y-0 right-0 flex items-center pr-3">
                            <svg id="eyeOpen" class="h-4 w-4 text-gray-400 hover:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <svg id="eyeClosed" class="h-4 w-4 text-gray-400 hover:text-gray-600 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L8.464 8.464m1.414 1.414L15.12 15.12m-5.242-5.242L8.464 8.464m1.414 1.414l4.242 4.242M8.464 8.464L12 12l7.071-7.071M12 12l7.071 7.071"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3l18 18"/>
                            </svg>
                        </button>
                    </div>
                    
                    <!-- Password Strength Indicator -->
                    <div class="mt-2">
                        <div class="flex space-x-1">
                            <div id="strength-1" class="h-1 w-1/4 rounded-full bg-gray-200"></div>
                            <div id="strength-2" class="h-1 w-1/4 rounded-full bg-gray-200"></div>
                            <div id="strength-3" class="h-1 w-1/4 rounded-full bg-gray-200"></div>
                            <div id="strength-4" class="h-1 w-1/4 rounded-full bg-gray-200"></div>
                        </div>
                        <p id="strength-text" class="mt-1 text-xs text-gray-500">Password strength</p>
                    </div>
                </div>

                <div>
                    <label for="confirm_password" class="block text-sm/6 font-medium text-gray-900">
                        Confirm New Password
                    </label>
                    <div class="mt-2">
                        <input id="confirm_password" 
                               type="password" 
                               name="confirm_password" 
                               required 
                               autocomplete="new-password"
                               class="block w-full rounded-md bg-white px-3 py-1.5 text-base text-gray-900 outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 focus:outline-2 focus:-outline-offset-2 focus:outline-green-600 sm:text-sm/6" 
                               placeholder="Confirm your new password">
                    </div>
                    <p id="match-status" class="mt-1 text-sm hidden"></p>
                </div>

                <!-- Password Requirements -->
                <div class="rounded-lg bg-blue-50 p-4 border border-blue-200">
                    <h3 class="text-sm font-medium text-blue-800 mb-2">Password Requirements:</h3>
                    <ul class="text-sm text-blue-700 space-y-1">
                        <li id="req-length" class="flex items-center">
                            <svg class="h-4 w-4 mr-2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="10"/>
                            </svg>
                            At least 8 characters long
                        </li>
                        <li id="req-upper" class="flex items-center">
                            <svg class="h-4 w-4 mr-2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="10"/>
                            </svg>
                            One uppercase letter (A-Z)
                        </li>
                        <li id="req-lower" class="flex items-center">
                            <svg class="h-4 w-4 mr-2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="10"/>
                            </svg>
                            One lowercase letter (a-z)
                        </li>
                        <li id="req-number" class="flex items-center">
                            <svg class="h-4 w-4 mr-2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="10"/>
                            </svg>
                            One number (0-9)
                        </li>
                        <li id="req-special" class="flex items-center">
                            <svg class="h-4 w-4 mr-2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="10"/>
                            </svg>
                            One special character (@$!%*?&)
                        </li>
                    </ul>
                </div>

                <div>
                    <button type="submit" 
                            id="submitBtn"
                            class="flex w-full justify-center items-center gap-2 rounded-md bg-green-600 px-3 py-1.5 text-sm/6 font-semibold text-white shadow-sm hover:bg-green-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-600 disabled:opacity-50 disabled:cursor-not-allowed">
                        <span id="submitText">Update Password</span>
                        <span id="submitLoader" class="hidden">
                            <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </span>
                    </button>
                </div>
            </form>

            <!-- Back to Login -->
            <div class="mt-6">
                <div class="relative">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-gray-300"></div>
                    </div>
                    <div class="relative flex justify-center text-sm">
                        <span class="bg-white px-2 text-gray-500">Remember your password?</span>
                    </div>
                </div>
                
                <div class="mt-6">
                    <a href="<?= site_url('login') ?>" 
                       class="flex w-full justify-center rounded-md bg-white px-3 py-1.5 text-sm/6 font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                        <svg class="h-4 w-4 mr-2 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        Back to Sign In
                    </a>
                </div>
            </div>

            <!-- Footer Links -->
            <div class="mt-6 flex justify-center space-x-6 text-sm text-gray-500">
                <a href="mailto:support@cspc.edu.ph" class="hover:text-gray-700">Need Help?</a>
                <span>•</span>
                <a href="<?= dynamic_site_url('') ?>" class="hover:text-gray-700">Back to Store</a>
            </div>
        </div>
    </div>

    <script>
        // Password visibility toggle
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const eyeOpen = document.getElementById('eyeOpen');
        const eyeClosed = document.getElementById('eyeClosed');

        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            eyeOpen.classList.toggle('hidden');
            eyeClosed.classList.toggle('hidden');
        });

        // Password strength checker
        function checkPasswordStrength(password) {
            const requirements = {
                length: password.length >= 8,
                upper: /[A-Z]/.test(password),
                lower: /[a-z]/.test(password),
                number: /\d/.test(password),
                special: /[@$!%*?&]/.test(password)
            };

            const score = Object.values(requirements).filter(Boolean).length;
            
            // Update requirement indicators
            Object.keys(requirements).forEach(req => {
                const element = document.getElementById(`req-${req}`);
                const icon = element.querySelector('svg');
                
                if (requirements[req]) {
                    icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>';
                    icon.classList.remove('text-gray-400');
                    icon.classList.add('text-green-500');
                    element.classList.remove('text-blue-700');
                    element.classList.add('text-green-700');
                } else {
                    icon.innerHTML = '<circle cx="12" cy="12" r="10"/>';
                    icon.classList.remove('text-green-500');
                    icon.classList.add('text-gray-400');
                    element.classList.remove('text-green-700');
                    element.classList.add('text-blue-700');
                }
            });

            // Update strength indicator
            const strengthBars = [1, 2, 3, 4].map(i => document.getElementById(`strength-${i}`));
            const strengthText = document.getElementById('strength-text');

            strengthBars.forEach((bar, index) => {
                bar.className = 'h-1 w-1/4 rounded-full bg-gray-200';
            });

            const colors = ['bg-red-500', 'bg-orange-500', 'bg-yellow-500', 'bg-green-500'];
            const labels = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];

            if (score > 0) {
                strengthBars.slice(0, score).forEach((bar, index) => {
                    bar.classList.remove('bg-gray-200');
                    bar.classList.add(colors[Math.min(score - 1, 3)]);
                });

                strengthText.textContent = labels[score - 1];
                strengthText.className = `mt-1 text-xs ${score >= 4 ? 'text-green-600' : score >= 3 ? 'text-yellow-600' : score >= 2 ? 'text-orange-600' : 'text-red-600'}`;
            } else {
                strengthText.textContent = 'Password strength';
                strengthText.className = 'mt-1 text-xs text-gray-500';
            }

            return score;
        }

        // Password matching checker
        function checkPasswordMatch() {
            const password = passwordInput.value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchStatus = document.getElementById('match-status');

            if (confirmPassword.length > 0) {
                if (password === confirmPassword) {
                    matchStatus.textContent = '✓ Passwords match';
                    matchStatus.className = 'mt-1 text-sm text-green-600';
                    matchStatus.classList.remove('hidden');
                } else {
                    matchStatus.textContent = '✗ Passwords do not match';
                    matchStatus.className = 'mt-1 text-sm text-red-600';
                    matchStatus.classList.remove('hidden');
                }
            } else {
                matchStatus.classList.add('hidden');
            }
        }

        // Event listeners
        passwordInput.addEventListener('input', function() {
            checkPasswordStrength(this.value);
            checkPasswordMatch();
        });

        document.getElementById('confirm_password').addEventListener('input', checkPasswordMatch);

        // Form submission with validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const password = passwordInput.value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            // Check password strength
            const score = checkPasswordStrength(password);
            if (score < 5) {
                e.preventDefault();
                alert('Please ensure your password meets all requirements.');
                return;
            }
            
            // Check password match
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match.');
                return;
            }
            
            // Show loading state
            const submitBtn = document.getElementById('submitBtn');
            const submitText = document.getElementById('submitText');
            const submitLoader = document.getElementById('submitLoader');
            
            submitBtn.disabled = true;
            submitText.classList.add('hidden');
            submitLoader.classList.remove('hidden');
            
            // Timeout fallback
            setTimeout(() => {
                if (submitBtn.disabled) {
                    submitBtn.disabled = false;
                    submitText.classList.remove('hidden');
                    submitLoader.classList.add('hidden');
                }
            }, 10000);
        });

        // Enhanced focus states
        [passwordInput, document.getElementById('confirm_password')].forEach(input => {
            input.addEventListener('focus', function() {
                this.classList.add('outline-green-600', 'outline-2', '-outline-offset-2');
                this.classList.remove('outline-gray-300', 'outline-1', '-outline-offset-1');
            });
            
            input.addEventListener('blur', function() {
                this.classList.remove('outline-green-600', 'outline-2', '-outline-offset-2');
                this.classList.add('outline-gray-300', 'outline-1', '-outline-offset-1');
            });
        });
    </script>
</body>
</html>