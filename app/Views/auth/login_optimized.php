<!DOCTYPE html>
<html lang="en" class="h-full bg-white">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in - ProdAxSys | CSPC Campus Store</title>
    
    <?php helper('dynamic_url'); ?>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Inter Font -->
    <link rel="stylesheet" href="https://rsms.me/inter/inter.css">
    
    <!-- OPTIMIZED: Latest Firebase SDK with performance improvements -->
    <script type="module">
        import { initializeApp } from 'https://www.gstatic.com/firebasejs/10.12.2/firebase-app.js';
        import { getAuth, GoogleAuthProvider, signInWithPopup } from 'https://www.gstatic.com/firebasejs/10.12.2/firebase-auth.js';
        
        // Store globally for compatibility
        window.firebaseApp = null;
        window.firebaseAuth = null;
        window.googleProvider = null;
        window.firebaseReady = false;
    </script>
    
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
    
    <!-- Performance Monitoring -->
    <script>
        window.perfData = {
            pageStart: performance.now(),
            firebaseInit: null,
            authStart: null,
            authComplete: null,
            redirectStart: null
        };
        
        function logPerformance(event, data = {}) {
            window.perfData[event] = performance.now();
            console.log(`[PERF] ${event}: ${Math.round(window.perfData[event] - window.perfData.pageStart)}ms`, data);
        }
    </script>
    
    <!-- Meta Tags -->
    <meta name="description" content="Sign in to ProdAxSys - CSPC Campus Store. Access your student account securely with Google authentication.">
    <meta name="keywords" content="CSPC, campus store, student login, ProdAxSys">
    <link rel="icon" type="image/png" href="<?= base_url('images/branding/paxs-icon-32.png') ?>">
</head>
<body class="h-full">
    <div class="flex min-h-full flex-col justify-center px-6 py-12 lg:px-8">
        <div class="sm:mx-auto sm:w-full sm:max-w-sm">
            <!-- Logo -->
            <div class="flex justify-center mb-6">
                <img src="<?= base_url('images/branding/paxs-logo.png') ?>" alt="PAXS — Production and Auxiliary Services"
                     width="96" height="96" class="h-24 w-24 object-contain" fetchpriority="high">
            </div>

            <!-- Header -->
            <h2 class="mt-10 text-center text-2xl/9 font-bold tracking-tight text-gray-900">Sign in to your account</h2>
            <p class="mt-2 text-center text-sm text-gray-600">
                Welcome to ProdAxSys - CSPC Campus Store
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
                                <h3 class="text-sm font-medium text-red-800">Authentication Error</h3>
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
            </div>

            <!-- OPTIMIZED: Google Sign In Button with Performance Tracking -->
            <div class="mb-6">
                <button id="googleSignInBtn" type="button" disabled 
                        class="flex w-full justify-center items-center gap-3 rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 disabled:opacity-50 disabled:cursor-not-allowed transition-all duration-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                    </svg>
                    <span id="googleBtnText">Continue with Google</span>
                    <span id="googleLoader" class="hidden">
                        <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </span>
                </button>
                
                <!-- OPTIMIZED: Performance indicator -->
                <div id="perfIndicator" class="mt-2 text-xs text-gray-500 text-center hidden">
                    <span id="perfText">Optimizing login performance...</span>
                </div>
            </div>

            <!-- Divider -->
            <div class="relative mb-6">
                <div class="absolute inset-0 flex items-center">
                    <div class="w-full border-t border-gray-300"></div>
                </div>
                <div class="relative flex justify-center text-sm">
                    <span class="bg-white px-2 text-gray-500">Or continue with email</span>
                </div>
            </div>

            <!-- Login Method Tabs -->
            <div class="mb-6">
                <div class="flex space-x-1 rounded-lg bg-gray-100 p-1">
                    <button type="button" id="passwordTab" class="flex-1 rounded-md bg-white py-2 px-3 text-sm font-medium text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300">
                        Password Login
                    </button>
                    <button type="button" id="emailCodeTab" class="flex-1 rounded-md py-2 px-3 text-sm font-medium text-gray-700 hover:text-gray-900">
                        Email Code Login
                    </button>
                </div>
            </div>

            <!-- Traditional Password Form -->
            <form id="passwordForm" method="POST" class="space-y-6">
                <?php /* CSRF disabled globally - csrf_field() removed */ ?>
                <div>
                    <label for="email" class="block text-sm/6 font-medium text-gray-900">Email address</label>
                    <div class="mt-2">
                        <input id="email" type="email" name="email" required autocomplete="email" 
                               class="block w-full rounded-md bg-white px-3 py-1.5 text-base text-gray-900 outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-600 sm:text-sm/6" 
                               placeholder="Enter your email" />
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between">
                        <label for="password" class="block text-sm/6 font-medium text-gray-900">Password</label>
                        <div class="text-sm">
                            <a href="<?= dynamic_site_url('forgot-password') ?>" class="font-semibold text-indigo-600 hover:text-indigo-500">Forgot password?</a>
                        </div>
                    </div>
                    <div class="mt-2">
                        <input id="password" type="password" name="password" required autocomplete="current-password" 
                               class="block w-full rounded-md bg-white px-3 py-1.5 text-base text-gray-900 outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-600 sm:text-sm/6" 
                               placeholder="Enter your password" />
                    </div>
                </div>

                <div>
                    <button type="submit" 
                            class="flex w-full justify-center rounded-md bg-indigo-600 px-3 py-1.5 text-sm/6 font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                        Sign in with Password
                    </button>
                </div>
            </form>

            <!-- Email Verification Code Form -->
            <form id="emailCodeForm" method="POST" class="space-y-6 hidden">
                <?php /* CSRF disabled globally - csrf_field() removed */ ?>
                <div>
                    <label for="emailCode" class="block text-sm/6 font-medium text-gray-900">Email address</label>
                    <div class="mt-2">
                        <input id="emailCode" type="email" name="email" required autocomplete="email" 
                               class="block w-full rounded-md bg-white px-3 py-1.5 text-base text-gray-900 outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-600 sm:text-sm/6" 
                               placeholder="Enter your email" />
                    </div>
                    <p class="mt-2 text-sm text-gray-600">
                        We'll send a 6-digit verification code to your email
                    </p>
                </div>

                <div>
                    <button type="submit" id="sendCodeBtn"
                            class="flex w-full justify-center items-center gap-2 rounded-md bg-green-600 px-3 py-1.5 text-sm/6 font-semibold text-white shadow-sm hover:bg-green-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-600 disabled:opacity-50 disabled:cursor-not-allowed">
                        <span id="sendCodeText">Send Verification Code</span>
                        <span id="sendCodeLoader" class="hidden">
                            <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </span>
                    </button>
                </div>
            </form>






        </div>
    </div>

    <!-- OPTIMIZED: Firebase Configuration and Authentication -->
    <script type="module">
        import { initializeApp } from 'https://www.gstatic.com/firebasejs/10.12.2/firebase-app.js';
        import { getAuth, GoogleAuthProvider, signInWithPopup } from 'https://www.gstatic.com/firebasejs/10.12.2/firebase-auth.js';

        // OPTIMIZED: Initialize Firebase immediately
        const firebaseConfig = {
            apiKey: <?= json_encode((string) env('FIREBASE_API_KEY', ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            authDomain: <?= json_encode((string) env('FIREBASE_AUTH_DOMAIN', ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            projectId: <?= json_encode((string) env('FIREBASE_PROJECT_ID', ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            storageBucket: <?= json_encode((string) env('FIREBASE_STORAGE_BUCKET', ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            messagingSenderId: <?= json_encode((string) env('FIREBASE_MESSAGING_SENDER_ID', ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            appId: <?= json_encode((string) env('FIREBASE_APP_ID', ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            measurementId: <?= json_encode((string) env('FIREBASE_MEASUREMENT_ID', ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
        };

        try {
            if (!firebaseConfig.apiKey || !firebaseConfig.authDomain || !firebaseConfig.projectId) {
                throw new Error('Google sign-in is not configured.');
            }
            logPerformance('firebaseInitStart');
            
            // Initialize Firebase
            const app = initializeApp(firebaseConfig);
            const auth = getAuth(app);
            
            // Setup Google provider with optimized configuration
            const provider = new GoogleAuthProvider();
            provider.addScope('email');
            provider.addScope('profile');
            provider.setCustomParameters({
                'prompt': 'select_account',
                'include_granted_scopes': 'true'
            });

            // Store globally for legacy compatibility
            window.firebaseApp = app;
            window.firebaseAuth = auth;
            window.googleProvider = provider;
            window.firebaseReady = true;
            
            logPerformance('firebaseInitComplete');
            
            // Enable Google Sign-in button
            const googleBtn = document.getElementById('googleSignInBtn');
            if (googleBtn) {
                googleBtn.disabled = false;
                googleBtn.addEventListener('click', handleGoogleSignIn);
            }

        } catch (error) {
            const googleBtn = document.getElementById('googleSignInBtn');
            if (googleBtn) {
                googleBtn.disabled = true;
                googleBtn.title = 'Google sign-in is currently unavailable. Use your email and password.';
            }
            if (error.message !== 'Google sign-in is not configured.') {
                console.error('Firebase initialization error:', error);
                showAlert('Google sign-in is currently unavailable. You can still sign in with your password.', 'error');
            }
        }

        // OPTIMIZED: Fast Google Sign-in Handler
        async function handleGoogleSignIn() {
            if (!window.firebaseReady) {
                showAlert('Authentication service not ready. Please try again.', 'error');
                return;
            }

            const button = document.getElementById('googleSignInBtn');
            const buttonText = document.getElementById('googleBtnText');
            const loader = document.getElementById('googleLoader');
            const perfIndicator = document.getElementById('perfIndicator');
            const perfText = document.getElementById('perfText');
            
            // Show loading state with performance tracking
            button.disabled = true;
            buttonText.classList.add('hidden');
            loader.classList.remove('hidden');
            perfIndicator.classList.remove('hidden');
            
            logPerformance('authStart');
            clearAlerts();

            try {
                perfText.textContent = 'Authenticating with Google...';
                
                // OPTIMIZED: Use the already initialized auth
                const result = await signInWithPopup(window.firebaseAuth, window.googleProvider);
                const user = result.user;
                
                logPerformance('googleAuthComplete');
                perfText.textContent = 'Verifying credentials...';
                
                const idToken = await user.getIdToken(true);
                
                // OPTIMIZED: Minimal data sent to backend for faster processing
                const authData = {
                    uid: user.uid,
                    email: user.email,
                    displayName: user.displayName,
                    photoURL: user.photoURL,
                    emailVerified: user.emailVerified,
                    idToken: idToken,
                    signInProvider: result.credential?.providerId || 'google.com',
                    authTime: result.user.metadata.lastSignInTime,
                    fastLogin: true // Flag for optimized processing
                };
                
                logPerformance('backendRequestStart');
                perfText.textContent = 'Creating secure session...';
                
                // Send to optimized backend endpoint
                const response = await fetch('<?= str_replace(['http://', 'https://'], '//', dynamic_site_url("auth/firebaseAuth")) ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': '<?= csrf_hash() ?>',
                        'Authorization': `Bearer ${idToken}`,
                        'X-Fast-Login': 'true'
                    },
                    body: JSON.stringify(authData)
                });
                
                logPerformance('backendResponseReceived');
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const responseText = await response.text();
                let data;
                
                try {
                    data = JSON.parse(responseText);
                } catch (parseError) {
                    console.error('JSON parse error:', parseError);
                    throw new Error('Invalid JSON response from server');
                }
                
                logPerformance('authComplete');
                
                if (data.success) {
                    perfText.textContent = 'Login successful! Redirecting...';
                    
                    // OPTIMIZED: Immediate redirect, profile enhancement happens in background
                    showAlert('Welcome! Redirecting to your dashboard...', 'success');
                    
                    logPerformance('redirectStart');
                    
                    // Enhanced setup handling
                    if (data.setup_required && data.setup_required.length > 0) {
                        window.studentSetupRequired = data.setup_required;
                        
                        const redirectUrl = new URL(data.redirect || '<?= dynamic_site_url("dashboard") ?>');
                        redirectUrl.searchParams.set('setup', data.setup_required.join(','));
                        
                        setTimeout(() => {
                            window.location.href = redirectUrl.toString();
                        }, 800); // Faster redirect
                    } else {
                        setTimeout(() => {
                            window.location.href = data.redirect || '<?= dynamic_site_url("dashboard") ?>';
                        }, 800); // Faster redirect
                    }
                    
                    // Log final performance
                    const totalTime = Math.round(performance.now() - window.perfData.pageStart);
                    console.log(`[PERF] Total login time: ${totalTime}ms`);
                    
                } else {
                    throw new Error(data.message || 'Authentication failed');
                }
                
            } catch (error) {
                console.error('Authentication error:', error);
                logPerformance('authError', { error: error.message });
                
                perfIndicator.classList.add('hidden');
                
                let errorMessage = 'Sign-in failed. Please try again.';
                
                if (error.code) {
                    switch (error.code) {
                        case 'auth/popup-closed-by-user':
                            errorMessage = 'Sign-in cancelled by user';
                            break;
                        case 'auth/popup-blocked':
                            errorMessage = 'Pop-up blocked. Please allow pop-ups and try again.';
                            break;
                        case 'auth/network-request-failed':
                            errorMessage = 'Network error. Please check your internet connection.';
                            break;
                        case 'auth/too-many-requests':
                            errorMessage = 'Too many failed attempts. Please try again later.';
                            break;
                        default:
                            errorMessage = error.message || errorMessage;
                    }
                } else {
                    errorMessage = error.message || errorMessage;
                }
                
                showAlert(errorMessage, 'error');
                
            } finally {
                // Reset button state
                button.disabled = false;
                buttonText.classList.remove('hidden');
                loader.classList.add('hidden');
                perfIndicator.classList.add('hidden');
            }
        }
    </script>

    <!-- Remaining JavaScript (unchanged for compatibility) -->
    <script>
        // Alert Functions
        function showAlert(message, type = 'info') {
            clearAlerts();
            
            const alertContainer = document.getElementById('alertContainer');
            const alertDiv = document.createElement('div');
            
            const colors = {
                error: 'bg-red-50 text-red-800 border-red-200',
                success: 'bg-green-50 text-green-800 border-green-200',
                info: 'bg-blue-50 text-blue-800 border-blue-200'
            };
            
            const icons = {
                error: `<svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                         <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" />
                       </svg>`,
                success: `<svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                           <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.236 4.53L8.53 10.53a.75.75 0 00-1.06 1.061l2.03 2.03a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
                         </svg>`,
                info: `<svg class="h-5 w-5 text-blue-400" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                      </svg>`
            };
            
            alertDiv.className = `rounded-md p-4 mb-6 border ${colors[type]}`;
            alertDiv.innerHTML = `
                <div class="flex">
                    <div class="flex-shrink-0">
                        ${icons[type]}
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium">${type === 'error' ? 'Error' : type === 'success' ? 'Success' : 'Information'}</h3>
                        <div class="mt-1 text-sm">
                            <p>${message}</p>
                        </div>
                    </div>
                </div>
            `;
            
            alertContainer.appendChild(alertDiv);
            
            // Auto-remove success messages
            if (type === 'success') {
                setTimeout(() => {
                    if (alertDiv.parentNode) {
                        alertDiv.remove();
                    }
                }, 3000);
            }
        }

        function clearAlerts() {
            const alertContainer = document.getElementById('alertContainer');
            const dynamicAlerts = alertContainer.querySelectorAll('.rounded-md:not([class*="flash"])');
            dynamicAlerts.forEach(alert => {
                if (!alert.innerHTML.includes('session()->getFlashdata')) {
                    alert.remove();
                }
            });
        }

        // Tab switching functionality (unchanged)
        const passwordTab = document.getElementById('passwordTab');
        const emailCodeTab = document.getElementById('emailCodeTab');
        const passwordForm = document.getElementById('passwordForm');
        const emailCodeForm = document.getElementById('emailCodeForm');

        function switchToPasswordTab() {
            passwordTab.classList.add('bg-white', 'shadow-sm', 'ring-1', 'ring-inset', 'ring-gray-300', 'text-gray-900');
            passwordTab.classList.remove('text-gray-700', 'hover:text-gray-900');
            emailCodeTab.classList.remove('bg-white', 'shadow-sm', 'ring-1', 'ring-inset', 'ring-gray-300', 'text-gray-900');
            emailCodeTab.classList.add('text-gray-700', 'hover:text-gray-900');
            passwordForm.classList.remove('hidden');
            emailCodeForm.classList.add('hidden');
        }

        function switchToEmailCodeTab() {
            emailCodeTab.classList.add('bg-white', 'shadow-sm', 'ring-1', 'ring-inset', 'ring-gray-300', 'text-gray-900');
            emailCodeTab.classList.remove('text-gray-700', 'hover:text-gray-900');
            passwordTab.classList.remove('bg-white', 'shadow-sm', 'ring-1', 'ring-inset', 'ring-gray-300', 'text-gray-900');
            passwordTab.classList.add('text-gray-700', 'hover:text-gray-900');
            emailCodeForm.classList.remove('hidden');
            passwordForm.classList.add('hidden');
        }

        passwordTab.addEventListener('click', switchToPasswordTab);
        emailCodeTab.addEventListener('click', switchToEmailCodeTab);

        // Traditional password form handling (unchanged for compatibility)
        passwordForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value.trim();
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn.innerHTML;
            
            if (!email || !password) {
                showAlert('Please enter both email and password.', 'error');
                return;
            }
            
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<svg class="animate-spin h-4 w-4 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>Signing In...';
            
            clearAlerts();
            
            try {
                const formData = new FormData();
                formData.append('email', email);
                formData.append('password', password);
                formData.append('login_method', 'traditional');
                formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');
                
                const currentHost = window.location.protocol + '//' + window.location.host;
                
                const response = await fetch(currentHost + '/attempt-login', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                
                const responseText = await response.text();
                let data;
                
                try {
                    data = JSON.parse(responseText);
                } catch (parseError) {
                    throw new Error('Server returned invalid JSON response');
                }
                
                if (data.success) {
                    showAlert('Login successful! Redirecting...', 'success');
                    setTimeout(() => {
                        window.location.href = data.redirect || currentHost + '/dashboard';
                    }, 1000);
                } else {
                    showAlert(data.message || 'Invalid email or password. Please try again.', 'error');
                }
                
            } catch (error) {
                console.error('Login error:', error);
                showAlert('Network error. Please check your connection and try again.', 'error');
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
            }
        });

        // Email code form handling (unchanged for compatibility)
        emailCodeForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('sendCodeBtn');
            const submitText = document.getElementById('sendCodeText');
            const submitLoader = document.getElementById('sendCodeLoader');
            const emailInput = document.getElementById('emailCode');
            
            submitBtn.disabled = true;
            submitText.classList.add('hidden');
            submitLoader.classList.remove('hidden');
            
            clearAlerts();
            
            try {
                const formData = new FormData();
                formData.append('email', emailInput.value.trim());
                formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');
                
                const currentHost = window.location.protocol + '//' + window.location.host;
                
                const response = await fetch(currentHost + '/attempt-email-login', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                
                const responseText = await response.text();
                let data;
                
                try {
                    data = JSON.parse(responseText);
                } catch (parseError) {
                    throw new Error('Server returned invalid JSON response');
                }
                
                if (data.success) {
                    showAlert('Verification code sent to your email. Check your inbox and spam folder.', 'success');
                    setTimeout(() => {
                        window.location.href = data.redirect || currentHost + '/verify-email-code';
                    }, 2000);
                } else {
                    showAlert(data.message || 'Failed to send verification code. Please try again.', 'error');
                }
                
            } catch (error) {
                console.error('Email code request error:', error);
                showAlert('Network error. Please check your connection and try again.', 'error');
            } finally {
                submitBtn.disabled = false;
                submitText.classList.remove('hidden');
                submitLoader.classList.add('hidden');
            }
        });

        // Enhanced form interactions
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        const emailCodeInput = document.getElementById('emailCode');
        
        // Real-time email validation
        emailInput?.addEventListener('input', function() {
            const email = this.value;
            const isValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
            
            if (email && !isValid) {
                this.classList.add('outline-red-500');
                this.classList.remove('outline-gray-300');
            } else {
                this.classList.remove('outline-red-500');
                this.classList.add('outline-gray-300');
            }
        });

        // Enhanced focus states
        [emailInput, passwordInput, emailCodeInput].forEach(input => {
            if (input) {
                input.addEventListener('focus', function() {
                    this.classList.add('outline-indigo-600', 'outline-2', '-outline-offset-2');
                    this.classList.remove('outline-gray-300', 'outline-1', '-outline-offset-1');
                });
                
                input.addEventListener('blur', function() {
                    if (!this.classList.contains('outline-red-500')) {
                        this.classList.remove('outline-indigo-600', 'outline-2', '-outline-offset-2');
                        this.classList.add('outline-gray-300', 'outline-1', '-outline-offset-1');
                    }
                });
            }
        });

        // Performance monitoring on page load
        document.addEventListener('DOMContentLoaded', function() {
            logPerformance('domReady');
        });

        // Log page fully loaded
        window.addEventListener('load', function() {
            logPerformance('pageFullyLoaded');
            
            // Show performance summary after load
            setTimeout(() => {
                const totalTime = Math.round(performance.now() - window.perfData.pageStart);
                console.log(`[PERF] Page initialization complete: ${totalTime}ms`);
            }, 100);
        });
    </script>
</body>
</html>
