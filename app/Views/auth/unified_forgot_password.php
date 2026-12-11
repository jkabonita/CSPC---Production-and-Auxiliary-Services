<!DOCTYPE html>
<html lang="en" class="h-full bg-gradient-to-br from-indigo-50 via-white to-purple-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - PRODAXSYS</title>
    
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
                Forgot Your Password?
            </h2>
            <p class="mt-2 text-center text-sm text-gray-600">
                No worries! Enter your email and we'll send you reset instructions.
            </p>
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
                
                <?php if (session()->getFlashdata('message')): ?>
                    <div class="mb-4 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg" role="alert">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <i class="fas fa-check-circle text-green-400 text-lg"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium"><?= session()->getFlashdata('message') ?></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Info Box -->
                <div class="mb-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <i class="fas fa-info-circle text-blue-600 text-xl"></i>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-semibold text-blue-900">How It Works</h3>
                            <ul class="text-xs text-blue-700 mt-2 space-y-1 list-disc list-inside">
                                <li>Enter your registered email address</li>
                                <li>We'll send you a secure reset link</li>
                                <li>Link expires in 1 hour for security</li>
                                <li>Works for Admin, Cashier & GSU accounts</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <form class="space-y-6" method="POST" action="<?= site_url('staff/forgot-password') ?>" id="forgotForm">
                    <?= csrf_field() ?>
                    
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-envelope mr-1 text-gray-400"></i>Email Address
                        </label>
                        <div class="relative">
                            <input id="email" 
                                   name="email" 
                                   type="email" 
                                   autocomplete="email" 
                                   required 
                                   value="<?= old('email') ?>"
                                   class="appearance-none block w-full px-4 py-3 border border-gray-300 rounded-lg placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition duration-150 ease-in-out sm:text-sm"
                                   placeholder="Enter your registered email">
                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                <i class="fas fa-at text-gray-400"></i>
                            </div>
                        </div>
                        <p class="mt-2 text-xs text-gray-500">
                            <i class="fas fa-shield-alt mr-1"></i>We'll never share your email with anyone else
                        </p>
                    </div>

                    <div>
                        <button type="submit" 
                                id="submitBtn"
                                class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-semibold rounded-lg text-white bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-amber-500 transition duration-150 ease-in-out disabled:opacity-50 disabled:cursor-not-allowed shadow-lg hover:shadow-xl">
                            <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                                <i id="sendIcon" class="fas fa-paper-plane text-amber-200 group-hover:text-amber-100 transition ease-in-out duration-150"></i>
                                <i id="spinnerIcon" class="hidden fas fa-spinner fa-spin text-amber-200"></i>
                            </span>
                            <span id="buttonText">Send Reset Link</span>
                        </button>
                    </div>
                </form>

                <div class="mt-6">
                    <div class="relative">
                        <div class="absolute inset-0 flex items-center">
                            <div class="w-full border-t border-gray-300"></div>
                        </div>
                        <div class="relative flex justify-center text-sm">
                            <span class="px-2 bg-white text-gray-500">Remember your password?</span>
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
                        All password resets are encrypted and secure
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Form submission handling
        document.getElementById('forgotForm').addEventListener('submit', function(e) {
            const button = document.getElementById('submitBtn');
            const buttonText = document.getElementById('buttonText');
            const sendIcon = document.getElementById('sendIcon');
            const spinnerIcon = document.getElementById('spinnerIcon');
            
            // Disable button and show loading state
            button.disabled = true;
            buttonText.textContent = 'Sending...';
            sendIcon.classList.add('hidden');
            spinnerIcon.classList.remove('hidden');
            
            // Re-enable button after 15 seconds
            setTimeout(() => {
                button.disabled = false;
                buttonText.textContent = 'Send Reset Link';
                sendIcon.classList.remove('hidden');
                spinnerIcon.classList.add('hidden');
            }, 15000);
        });
        
        // Auto-focus on email field
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('email').focus();
        });
    </script>
</body>
</html>
