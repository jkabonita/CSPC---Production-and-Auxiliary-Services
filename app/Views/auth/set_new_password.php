<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set New Password - ProdAxSys</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        /* Purple-blue gradient backgrounds (matching verify-password-reset) */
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
        
        .shake {
            animation: shake 0.5s ease-in-out;
        }
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        .password-strength {
            height: 4px;
            background: #e5e7eb;
            border-radius: 2px;
            overflow: hidden;
        }
        .strength-bar {
            height: 100%;
            transition: all 0.3s ease;
        }
        .strength-weak { background: #ef4444; width: 33%; }
        .strength-fair { background: #f59e0b; width: 66%; }
        .strength-strong { background: #10b981; width: 100%; }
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
            
            <h1 class="text-2xl font-bold text-gray-800">Set New Password</h1>
            <p class="text-gray-600">Code verified! Now create your new password<?php if (isset($email)): ?> for <strong><?= esc($email) ?></strong><?php endif; ?></p>
        </div>

        <!-- Password Reset Form Section -->
        <div class="space-y-6">
            <!-- Alerts -->
            <?php if (session()->getFlashdata('error')): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg shake">
                    <div class="flex">
                        <i class="fas fa-exclamation-triangle mr-2 mt-0.5"></i>
                        <?= session()->getFlashdata('error') ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Validation Errors -->
            <?php if (session()->getFlashdata('errors')): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                    <ul class="list-disc list-inside space-y-1">
                        <?php foreach (session()->getFlashdata('errors') as $error): ?>
                            <li><?= esc($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Password Reset Form -->
            <form method="POST" action="<?= base_url('set-new-password') ?>" id="passwordForm" class="space-y-6">
                <?php /* CSRF disabled globally - csrf_field() removed */ ?>
                
                <!-- New Password -->
                <div class="space-y-2">
                    <label for="password" class="block text-sm font-medium text-gray-700">New Password</label>
                    <div class="relative">
                        <input type="password" id="password" name="password" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all duration-200 pr-12"
                               placeholder="Enter your new password">
                        <button type="button" id="togglePassword" class="absolute right-3 top-3 text-gray-400 hover:text-gray-600">
                            <i id="eyeIcon" class="fas fa-eye w-6 h-6"></i>
                        </button>
                    </div>
                    <!-- Password Strength Indicator -->
                    <div class="mt-2">
                        <div class="password-strength">
                            <div id="strengthBar" class="strength-bar"></div>
                        </div>
                        <p id="strengthText" class="text-xs text-gray-500 mt-1">Password strength will appear here</p>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Must be 8+ characters with lowercase and number</p>
                </div>

                <!-- Confirm Password -->
                <div class="space-y-2">
                    <label for="confirm_password" class="block text-sm font-medium text-gray-700">Confirm Password</label>
                    <div class="relative">
                        <input type="password" id="confirm_password" name="confirm_password" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all duration-200 pr-12"
                               placeholder="Confirm your new password">
                        <button type="button" id="toggleConfirmPassword" class="absolute right-3 top-3 text-gray-400 hover:text-gray-600">
                            <i id="eyeIconConfirm" class="fas fa-eye w-6 h-6"></i>
                        </button>
                    </div>
                    <div id="passwordMatchIndicator" class="mt-2 text-xs hidden">
                        <span id="matchText"></span>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" id="submitBtn" 
                        class="w-full purple-button text-white py-3 px-4 rounded-lg font-medium hover:from-indigo-700 hover:to-blue-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed"
                        disabled>
                    <span id="submitText">Set New Password</span>
                    <span id="submitLoader" class="hidden">
                        <i class="fas fa-spinner fa-spin mr-2"></i>
                        Setting Password...
                    </span>
                </button>
            </form>
        </div>

        <!-- Footer Links -->
        <div class="text-center space-y-2">
            <p class="text-xs text-gray-400">
                <a href="<?= base_url('login') ?>" class="hover:text-indigo-500 transition-colors">
                    <i class="fas fa-arrow-left mr-1"></i>Back to Login
                </a>
            </p>
        </div>
    </div>

  

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const passwordField = document.getElementById('password');
            const confirmPasswordField = document.getElementById('confirm_password');
            const submitBtn = document.getElementById('submitBtn');
            const submitText = document.getElementById('submitText');
            const submitLoader = document.getElementById('submitLoader');
            const strengthBar = document.getElementById('strengthBar');
            const strengthText = document.getElementById('strengthText');
            const matchIndicator = document.getElementById('passwordMatchIndicator');
            const matchText = document.getElementById('matchText');
            const form = document.getElementById('passwordForm');

            // Password visibility toggles
            document.getElementById('togglePassword').addEventListener('click', function() {
                togglePasswordVisibility('password', 'eyeIcon');
            });
            
            document.getElementById('toggleConfirmPassword').addEventListener('click', function() {
                togglePasswordVisibility('confirm_password', 'eyeIconConfirm');
            });

            function togglePasswordVisibility(fieldId, iconId) {
                const field = document.getElementById(fieldId);
                const icon = document.getElementById(iconId);
                
                if (field.type === 'password') {
                    field.type = 'text';
                    icon.className = 'fas fa-eye-slash w-6 h-6';
                } else {
                    field.type = 'password';
                    icon.className = 'fas fa-eye w-6 h-6';
                }
            }

            // Password strength checker
            passwordField.addEventListener('input', function() {
                const password = this.value;
                const strength = checkPasswordStrength(password);
                updateStrengthIndicator(strength);
                validateForm();
            });

            // Password match checker
            confirmPasswordField.addEventListener('input', function() {
                checkPasswordMatch();
                validateForm();
            });

            function checkPasswordStrength(password) {
                let score = 0;
                let feedback = [];

                if (password.length >= 8) score++; else feedback.push('8+ characters');
                if (/[a-z]/.test(password)) score++; else feedback.push('lowercase letter');
                if (/\d/.test(password)) score++; else feedback.push('number');

                return { score, feedback };
            }

            function updateStrengthIndicator(strength) {
                const { score, feedback } = strength;
                
                strengthBar.className = 'strength-bar';
                
                if (score === 0) {
                    strengthText.textContent = 'Password strength will appear here';
                    strengthText.className = 'text-xs text-gray-500 mt-1';
                } else if (score === 1) {
                    strengthBar.classList.add('strength-weak');
                    strengthText.textContent = `Weak - Need: ${feedback.join(', ')}`;
                    strengthText.className = 'text-xs text-red-600 mt-1';
                } else if (score === 2) {
                    strengthBar.classList.add('strength-fair');
                    strengthText.textContent = `Fair - Need: ${feedback.join(', ')}`;
                    strengthText.className = 'text-xs text-yellow-600 mt-1';
                } else {
                    strengthBar.classList.add('strength-strong');
                    strengthText.textContent = 'Strong password!';
                    strengthText.className = 'text-xs text-green-600 mt-1';
                }
            }

            function checkPasswordMatch() {
                const password = passwordField.value;
                const confirmPassword = confirmPasswordField.value;
                
                if (confirmPassword === '') {
                    matchIndicator.classList.add('hidden');
                    return false;
                }
                
                matchIndicator.classList.remove('hidden');
                
                if (password === confirmPassword) {
                    matchText.textContent = '✓ Passwords match';
                    matchText.className = 'text-green-600';
                    return true;
                } else {
                    matchText.textContent = '✗ Passwords do not match';
                    matchText.className = 'text-red-600';
                    return false;
                }
            }

            function validateForm() {
                const password = passwordField.value;
                const confirmPassword = confirmPasswordField.value;
                const strength = checkPasswordStrength(password);
                const passwordsMatch = checkPasswordMatch();
                
                // Enable submit button if password is fair (2+) and passwords match
                if (strength.score >= 2 && passwordsMatch && confirmPassword !== '') {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('ring-2', 'ring-indigo-500');
                    submitBtn.classList.add('ring-2', 'ring-indigo-500');
                } else {
                    submitBtn.disabled = true;
                    submitBtn.classList.remove('ring-2', 'ring-indigo-500');
                }
            }

            // Form submission with loading state
            form.addEventListener('submit', function() {
                submitBtn.disabled = true;
                submitText.classList.add('hidden');
                submitLoader.classList.remove('hidden');
            });

            // Focus password field on load
            passwordField.focus();
        });
    </script>
</body>
</html>