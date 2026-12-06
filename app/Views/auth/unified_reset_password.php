<!DOCTYPE html>
<html lang="en" class="h-full bg-gradient-to-br from-indigo-50 via-white to-purple-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - ProdAxSys</title>
    
    <!-- CSRF Token -->
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <meta name="csrf-name" content="<?= csrf_token() ?>">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    
    <style>
        body {
            font-family: 'Figtree', sans-serif;
        }
        
        .card {
            background: white;
            backdrop-filter: blur(10px);
        }
        
        .password-strength {
            height: 4px;
            background: #e5e7eb;
            border-radius: 2px;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            transition: all 0.3s ease;
        }
    </style>
    <link rel="icon" type="image/png" href="<?= base_url('images/branding/paxs-icon-32.png') ?>">
</head>
<body class="h-full">
    <div class="min-h-screen flex flex-col justify-center py-12 sm:px-6 lg:px-8">
        <div class="sm:mx-auto sm:w-full sm:max-w-md">
            <!-- Logo -->
            <div class="flex justify-center mb-6">
                <img src="<?= base_url('images/branding/paxs-logo.png') ?>" alt="PAXS — Production and Auxiliary Services"
                     width="96" height="96" class="h-24 w-24 object-contain" fetchpriority="high">
            </div>
            
            <h2 class="text-center text-3xl font-bold tracking-tight text-gray-900">
                Reset Your Password
            </h2>
            <p class="mt-2 text-center text-sm text-gray-600">
                Enter your new password below
            </p>
            <?php if (isset($email)): ?>
                <p class="mt-1 text-center text-xs text-gray-500">
                    <i class="fas fa-envelope mr-1"></i><?= esc($email) ?>
                </p>
            <?php endif; ?>
        </div>

        <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
            <div class="card rounded-2xl shadow-2xl py-8 px-4 sm:px-10 border border-gray-100">
                <!-- Alert Messages -->
                <?php if (session()->getFlashdata('error')): ?>
                    <div class="mb-4 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg" role="alert">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <i class="fas fa-exclamation-circle text-red-400 text-lg"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium"><?= session()->getFlashdata('error') ?></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Password Requirements -->
                <div class="mb-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <i class="fas fa-shield-alt text-blue-600 text-xl"></i>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-semibold text-blue-900">Password Requirements</h3>
                            <ul class="text-xs text-blue-700 mt-2 space-y-1 list-disc list-inside">
                                <li>Minimum 6 characters</li>
                                <li>Include letters and numbers for better security</li>
                                <li>Avoid common passwords</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <form class="space-y-6" method="POST" action="<?= site_url('staff/reset-password') ?>" id="resetForm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="token" value="<?= esc($token) ?>">
                    
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-lock mr-1 text-gray-400"></i>New Password
                        </label>
                        <div class="relative">
                            <input id="password" 
                                   name="password" 
                                   type="password" 
                                   autocomplete="new-password" 
                                   required
                                   minlength="6"
                                   class="appearance-none block w-full px-4 py-3 pr-10 border border-gray-300 rounded-lg placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition duration-150 ease-in-out sm:text-sm"
                                   placeholder="Enter new password"
                                   oninput="checkPasswordStrength()">
                            <button type="button" 
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 transition-colors" 
                                    onclick="togglePassword('password', 'eyeIcon1')">
                                <i id="eyeIcon1" class="fas fa-eye"></i>
                            </button>
                        </div>
                        <!-- Password Strength Indicator -->
                        <div class="mt-2 password-strength">
                            <div id="strengthBar" class="password-strength-bar" style="width: 0%; background: #ef4444;"></div>
                        </div>
                        <p id="strengthText" class="mt-1 text-xs text-gray-500">Password strength: <span class="font-semibold">Not set</span></p>
                    </div>

                    <div>
                        <label for="password_confirm" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-check-circle mr-1 text-gray-400"></i>Confirm Password
                        </label>
                        <div class="relative">
                            <input id="password_confirm" 
                                   name="password_confirm" 
                                   type="password" 
                                   autocomplete="new-password" 
                                   required
                                   minlength="6"
                                   class="appearance-none block w-full px-4 py-3 pr-10 border border-gray-300 rounded-lg placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition duration-150 ease-in-out sm:text-sm"
                                   placeholder="Confirm new password"
                                   oninput="checkPasswordMatch()">
                            <button type="button" 
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 transition-colors" 
                                    onclick="togglePassword('password_confirm', 'eyeIcon2')">
                                <i id="eyeIcon2" class="fas fa-eye"></i>
                            </button>
                        </div>
                        <p id="matchText" class="mt-1 text-xs text-gray-500"></p>
                    </div>

                    <div>
                        <button type="submit" 
                                id="submitBtn"
                                class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-semibold rounded-lg text-white bg-gradient-to-r from-green-500 to-teal-600 hover:from-green-600 hover:to-teal-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition duration-150 ease-in-out disabled:opacity-50 disabled:cursor-not-allowed shadow-lg hover:shadow-xl">
                            <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                                <i id="checkIcon" class="fas fa-check text-green-200 group-hover:text-green-100 transition ease-in-out duration-150"></i>
                                <i id="spinnerIcon" class="hidden fas fa-spinner fa-spin text-green-200"></i>
                            </span>
                            <span id="buttonText">Reset Password</span>
                        </button>
                    </div>
                </form>

                <div class="mt-6">
                    <div class="relative">
                        <div class="absolute inset-0 flex items-center">
                            <div class="w-full border-t border-gray-300"></div>
                        </div>
                        <div class="relative flex justify-center text-sm">
                            <span class="px-2 bg-white text-gray-500">Or</span>
                        </div>
                    </div>

                    <div class="mt-6 text-center">
                        <a href="<?= site_url('staff/login') ?>" 
                           class="inline-flex items-center text-indigo-600 hover:text-indigo-500 font-medium transition duration-150 ease-in-out">
                            <i class="fas fa-arrow-left mr-2"></i>Back to Login
                        </a>
                    </div>
                </div>

                <!-- Security Notice -->
                <div class="mt-6 pt-6 border-t border-gray-200">
                    <p class="text-xs text-gray-500 text-center">
                        <i class="fas fa-lock mr-1"></i>
                        Your password is encrypted using industry-standard security
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Form submission handling
        document.getElementById('resetForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('password_confirm').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long!');
                return;
            }
            
            const button = document.getElementById('submitBtn');
            const buttonText = document.getElementById('buttonText');
            const checkIcon = document.getElementById('checkIcon');
            const spinnerIcon = document.getElementById('spinnerIcon');
            
            // Disable button and show loading state
            button.disabled = true;
            buttonText.textContent = 'Resetting...';
            checkIcon.classList.add('hidden');
            spinnerIcon.classList.remove('hidden');
        });
        
        // Password visibility toggle
        function togglePassword(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        // Password strength checker
        function checkPasswordStrength() {
            const password = document.getElementById('password').value;
            const strengthBar = document.getElementById('strengthBar');
            const strengthText = document.getElementById('strengthText');
            
            let strength = 0;
            let strengthLabel = 'Not set';
            let color = '#ef4444';
            
            if (password.length > 0) {
                // Length check
                if (password.length >= 6) strength += 25;
                if (password.length >= 10) strength += 25;
                
                // Complexity checks
                if (/[a-z]/.test(password)) strength += 12.5;
                if (/[A-Z]/.test(password)) strength += 12.5;
                if (/[0-9]/.test(password)) strength += 12.5;
                if (/[^a-zA-Z0-9]/.test(password)) strength += 12.5;
                
                // Set label and color
                if (strength < 30) {
                    strengthLabel = 'Weak';
                    color = '#ef4444';
                } else if (strength < 50) {
                    strengthLabel = 'Fair';
                    color = '#f59e0b';
                } else if (strength < 75) {
                    strengthLabel = 'Good';
                    color = '#10b981';
                } else {
                    strengthLabel = 'Strong';
                    color = '#059669';
                }
            }
            
            strengthBar.style.width = strength + '%';
            strengthBar.style.background = color;
            strengthText.innerHTML = 'Password strength: <span class="font-semibold">' + strengthLabel + '</span>';
            
            checkPasswordMatch();
        }
        
        // Password match checker
        function checkPasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('password_confirm').value;
            const matchText = document.getElementById('matchText');
            
            if (confirmPassword.length === 0) {
                matchText.textContent = '';
                return;
            }
            
            if (password === confirmPassword) {
                matchText.innerHTML = '<i class="fas fa-check-circle text-green-600 mr-1"></i><span class="text-green-600 font-semibold">Passwords match</span>';
            } else {
                matchText.innerHTML = '<i class="fas fa-times-circle text-red-600 mr-1"></i><span class="text-red-600 font-semibold">Passwords do not match</span>';
            }
        }
        
        // Auto-focus on password field
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('password').focus();
        });
    </script>
</body>
</html>
