<!DOCTYPE html>
<html lang="en" class="h-full bg-white">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - ProdAxSys | CSPC Campus Store</title>
    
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
    <meta name="description" content="Reset your ProdAxSys password. Get secure access to your CSPC Campus Store account.">
    <meta name="keywords" content="CSPC, campus store, password reset, ProdAxSys, forgot password">
</head>
<body class="h-full">
    <div class="flex min-h-full flex-col justify-center px-6 py-12 lg:px-8">
        <div class="sm:mx-auto sm:w-full sm:max-w-sm">
            <!-- Logo -->
            <div class="mx-auto h-16 w-16 flex items-center justify-center rounded-2xl bg-red-600 shadow-lg">
                <svg class="h-8 w-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
            </div>

            <!-- Header -->
            <h2 class="mt-10 text-center text-2xl/9 font-bold tracking-tight text-gray-900">Reset your password</h2>
            <p class="mt-2 text-center text-sm text-gray-600">
                Enter your email address and we'll send you a link to reset your password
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

                <?php if (session()->getFlashdata('success')): ?>
                    <div class="rounded-md bg-green-50 p-4 mb-6 border border-green-200">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.236 4.53L8.53 10.53a.75.75 0 00-1.06 1.061l2.03 2.03a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-green-800">Success</h3>
                                <div class="mt-1 text-sm text-green-700">
                                    <p><?= session()->getFlashdata('success') ?></p>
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

            <!-- Forgot Password Form -->
            <form action="<?= site_url('forgot-password') ?>" method="POST" class="space-y-6">
                <?php /* CSRF disabled globally - csrf_field() removed */ ?>
                
                <div>
                    <label for="email" class="block text-sm/6 font-medium text-gray-900">
                        Email address
                    </label>
                    <div class="mt-2 relative">
                        <input id="email" 
                               type="email" 
                               name="email" 
                               required 
                               autocomplete="email" 
                               value="<?= old('email') ?>"
                               class="block w-full rounded-md bg-white px-3 py-1.5 text-base text-gray-900 outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 focus:outline-2 focus:-outline-offset-2 focus:outline-red-600 sm:text-sm/6" 
                               placeholder="Enter your email address">
                        
                        <!-- Profile Preview (hidden by default) -->
                        <div id="profilePreview" class="hidden mt-4 p-4 bg-gray-50 rounded-lg border">
                            <div class="flex items-center space-x-3">
                                <div class="flex-shrink-0">
                                    <img id="userPhoto" class="h-12 w-12 rounded-full object-cover" src="" alt="Profile photo">
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-900" id="userName"></p>
                                    <p class="text-sm text-gray-500" id="userEmail"></p>
                                    <p class="text-xs text-green-600" id="accountFound">✓ Account found</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Loading indicator -->
                        <div id="emailLoading" class="hidden mt-2">
                            <div class="flex items-center space-x-2 text-sm text-gray-500">
                                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>Verifying email...</span>
                            </div>
                        </div>
                    </div>
                    <p class="mt-2 text-sm text-gray-600">
                        We'll send password reset instructions to this email address
                    </p>
                </div>

                <div>
                    <button type="submit" 
                            id="submitBtn"
                            class="flex w-full justify-center items-center gap-2 rounded-md bg-red-600 px-3 py-1.5 text-sm/6 font-semibold text-white shadow-sm hover:bg-red-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600 disabled:opacity-50 disabled:cursor-not-allowed">
                        <span id="submitText">Send Reset Instructions</span>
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

            <!-- Security Information -->
            <div class="mt-8 rounded-lg bg-amber-50 p-4 border border-amber-200">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-amber-800">Security Notice</h3>
                        <div class="mt-1 text-sm text-amber-700">
                            <ul class="list-disc list-inside space-y-1">
                                <li>Reset links expire after 1 hour for security</li>
                                <li>Check your spam folder if you don't see the email</li>
                                <li>Only registered email addresses will receive reset instructions</li>
                            </ul>
                        </div>
                    </div>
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
        // Elements
        const emailInput = document.getElementById('email');
        const profilePreview = document.getElementById('profilePreview');
        const emailLoading = document.getElementById('emailLoading');
        const userPhoto = document.getElementById('userPhoto');
        const userName = document.getElementById('userName');
        const userEmail = document.getElementById('userEmail');
        
        let emailLookupTimeout;
        
        // Form handling with loading state
        document.querySelector('form').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            const submitText = document.getElementById('submitText');
            const submitLoader = document.getElementById('submitLoader');
            
            // Show loading state
            submitBtn.disabled = true;
            submitText.classList.add('hidden');
            submitLoader.classList.remove('hidden');
            
            // Let the form submit normally, but ensure user sees loading state
            setTimeout(() => {
                if (submitBtn.disabled) {
                    // If still disabled after 10 seconds, re-enable (in case of error)
                    submitBtn.disabled = false;
                    submitText.classList.remove('hidden');
                    submitLoader.classList.add('hidden');
                }
            }, 10000);
        });

        // Email input handler with profile lookup
        emailInput.addEventListener('input', function() {
            const email = this.value.trim();
            
            // Clear previous timeout
            if (emailLookupTimeout) {
                clearTimeout(emailLookupTimeout);
            }
            
            // Hide profile preview and loading
            profilePreview.classList.add('hidden');
            emailLoading.classList.add('hidden');
            
            // Real-time email validation
            const isValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
            
            if (email && !isValid) {
                this.classList.add('outline-red-500');
                this.classList.remove('outline-gray-300');
                return;
            } else {
                this.classList.remove('outline-red-500');
                this.classList.add('outline-gray-300');
            }
            
            // If email is valid, lookup user profile after 1 second delay
            if (isValid) {
                emailLookupTimeout = setTimeout(() => {
                    lookupUserProfile(email);
                }, 1000);
            }
        });
        
        // Function to lookup user profile by email
        async function lookupUserProfile(email) {
            try {
                // Show loading indicator
                emailLoading.classList.remove('hidden');
                
                const response = await fetch('<?= site_url('get-user-profile-by-email') ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new URLSearchParams({
                        'email': email
                        // CSRF disabled globally - no token needed
                    })
                });
                
                const data = await response.json();
                
                // Hide loading indicator
                emailLoading.classList.add('hidden');
                
                if (data.success && data.user) {
                    // Show profile preview
                    userPhoto.src = data.user.photo_url;
                    userName.textContent = data.user.name;
                    userEmail.textContent = data.user.email;
                    
                    // Add fade-in effect
                    profilePreview.classList.remove('hidden');
                    profilePreview.style.opacity = '0';
                    profilePreview.style.transform = 'translateY(-10px)';
                    
                    setTimeout(() => {
                        profilePreview.style.transition = 'all 0.3s ease';
                        profilePreview.style.opacity = '1';
                        profilePreview.style.transform = 'translateY(0)';
                    }, 10);
                } else {
                    // Hide profile preview for non-existent emails
                    profilePreview.classList.add('hidden');
                }
            } catch (error) {
                console.error('Error looking up user profile:', error);
                emailLoading.classList.add('hidden');
                profilePreview.classList.add('hidden');
            }
        }

        // Enhanced focus states
        emailInput.addEventListener('focus', function() {
            this.classList.add('outline-red-600', 'outline-2', '-outline-offset-2');
            this.classList.remove('outline-gray-300', 'outline-1', '-outline-offset-1');
        });
        
        emailInput.addEventListener('blur', function() {
            if (!this.classList.contains('outline-red-500')) {
                this.classList.remove('outline-red-600', 'outline-2', '-outline-offset-2');
                this.classList.add('outline-gray-300', 'outline-1', '-outline-offset-1');
            }
        });
    </script>
</body>
</html>