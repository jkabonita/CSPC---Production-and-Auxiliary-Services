<!DOCTYPE html>
<html lang="en" class="h-full bg-gradient-to-br from-indigo-50 via-white to-purple-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Login - ProdAxSys</title>
    
    <!-- CSRF Meta Tags - Disabled (CSRF globally disabled) -->
    <?php /* CSRF disabled globally - meta tags commented out
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <meta name="csrf-name" content="<?= csrf_token() ?>"> */ ?>
    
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
        
        .login-card {
            background: white;
            backdrop-filter: blur(10px);
        }
        
        .input-focused {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        
        .role-badge {
            transition: all 0.3s ease;
        }
        
        .role-badge:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body class="h-full">
    <div class="min-h-screen flex flex-col justify-center py-12 sm:px-6 lg:px-8">
        <div class="sm:mx-auto sm:w-full sm:max-w-md">
            <!-- Logo -->
            <div class="flex justify-center mb-6">
                <div class="bg-gradient-to-br from-indigo-600 to-purple-600 rounded-full p-4 shadow-2xl">
                    <svg class="w-12 h-12 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110 4m0-4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110 4m0-4v2m0-6V4"></path>
                    </svg>
                </div>
            </div>
            
            <h2 class="text-center text-3xl font-bold tracking-tight text-gray-900">
                Staff Portal Access
            </h2>
            <p class="mt-2 text-center text-sm text-gray-600">
                Login with your credentials to continue
            </p>
            
            <!-- Role Indicators -->
            <div class="mt-6 flex justify-center gap-3 flex-wrap">
                <span class="role-badge inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                    <i class="fas fa-user-shield mr-1.5"></i>Admin
                </span>
                <span class="role-badge inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                    <i class="fas fa-cash-register mr-1.5"></i>Cashier
                </span>
                <span class="role-badge inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                    <i class="fas fa-building mr-1.5"></i>GSU Admin
                </span>
            </div>
        </div>

        <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
            <!-- Active Session Notice (Dynamic Check) -->
            <?php 
            // Always check for active sessions when page loads
            $sessionManager = \Config\Services::sessionManager();
            $currentActiveSessions = $sessionManager->getActiveSessions();
            $hasActiveSession = !empty($currentActiveSessions);
            ?>
            
            <?php if ($hasActiveSession): ?>
            <div id="activeSessionBanner" class="mb-4 bg-green-50 border border-green-200 rounded-lg p-4">
            <div class="flex items-start">
            <div class="flex-shrink-0">
            <i class="fas fa-check-circle text-green-600 text-xl"></i>
            </div>
            <div class="ml-3 flex-1">
            <h3 class="text-sm font-semibold text-green-900">Active Session Detected</h3>
            <p class="text-xs text-green-700 mt-1">
            You currently have an active session as: 
                <?php 
                    $roles = [];
                foreach ($currentActiveSessions as $sessionId => $data) {
                        $roles[] = ucfirst(str_replace('_', ' ', $data['type'])) . ' (' . $data['name'] . ')';
                        }
                            echo implode(', ', $roles);
                            ?>
                            </p>
                        <p class="text-xs text-green-600 mt-2">
                            Your session is preserved. Logging in again will switch accounts only if different user type.
                        </p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
            
            <div class="login-card rounded-2xl shadow-2xl py-8 px-4 sm:px-10 border border-gray-100">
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
                    <div class="mb-4 bg-blue-50 border border-blue-200 text-blue-700 px-4 py-3 rounded-lg" role="alert">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <i class="fas fa-info-circle text-blue-400 text-lg"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium"><?= session()->getFlashdata('message') ?></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Info Notice -->
                <div class="mb-6 bg-gradient-to-r from-indigo-50 to-purple-50 border border-indigo-200 rounded-lg p-4">
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <i class="fas fa-info-circle text-indigo-600 text-xl"></i>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-semibold text-indigo-900">Automatic Role Detection</h3>
                            <p class="text-xs text-indigo-700 mt-1">
                                Simply enter your credentials. The system will automatically detect your role and redirect you to the appropriate dashboard.
                            </p>
                        </div>
                    </div>
                </div>

                <form class="space-y-6" method="POST" action="<?= site_url('staff/login') ?>" id="loginForm">
                    <?php /* CSRF disabled globally - csrf_field() removed */ ?>
                    
                    <!-- Hidden field to pass current session info to server -->
                    <input type="hidden" id="currentSessions" name="current_sessions" value="<?= htmlspecialchars(json_encode($currentActiveSessions ?? [])) ?>">
                    
                    <div>
                        <label for="username" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-user mr-1 text-gray-400"></i>Username or Email
                        </label>
                        <div class="relative">
                            <input id="username" 
                                   name="username" 
                                   type="text" 
                                   autocomplete="username" 
                                   required 
                                   value="<?= old('username') ?>"
                                   class="appearance-none block w-full px-4 py-3 border border-gray-300 rounded-lg placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition duration-150 ease-in-out sm:text-sm"
                                   placeholder="Enter your username or email">
                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                <i class="fas fa-at text-gray-400"></i>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-lock mr-1 text-gray-400"></i>Password
                        </label>
                        <div class="relative">
                            <input id="password" 
                                   name="password" 
                                   type="password" 
                                   autocomplete="current-password" 
                                   required
                                   class="appearance-none block w-full px-4 py-3 pr-10 border border-gray-300 rounded-lg placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition duration-150 ease-in-out sm:text-sm"
                                   placeholder="Enter your password">
                            <button type="button" 
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 transition-colors" 
                                    onclick="togglePasswordVisibility()">
                                <i id="eyeIcon" class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <input id="remember_me" 
                                   name="remember_me" 
                                   type="checkbox" 
                                   value="1" 
                                   class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded cursor-pointer">
                            <label for="remember_me" class="ml-2 block text-sm text-gray-700 cursor-pointer">
                                Remember me
                            </label>
                        </div>

                        <div class="text-sm">
                            <a href="<?= site_url('staff/forgot-password') ?>" 
                               class="font-medium text-indigo-600 hover:text-indigo-500 transition duration-150 ease-in-out">
                                <i class="fas fa-key mr-1"></i>Forgot password?
                            </a>
                        </div>
                    </div>

                    <div>
                        <button type="submit" 
                                id="loginBtn"
                                class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-semibold rounded-lg text-white bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition duration-150 ease-in-out disabled:opacity-50 disabled:cursor-not-allowed shadow-lg hover:shadow-xl">
                            <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                                <i id="lockIcon" class="fas fa-sign-in-alt text-indigo-300 group-hover:text-indigo-200 transition ease-in-out duration-150"></i>
                                <i id="spinnerIcon" class="hidden fas fa-spinner fa-spin text-indigo-300"></i>
                            </span>
                            <span id="buttonText">Sign In to Dashboard</span>
                        </button>
                    </div>
                </form>

                <div class="mt-6">
                    <div class="relative">
                        <div class="absolute inset-0 flex items-center">
                            <div class="w-full border-t border-gray-300"></div>
                        </div>
                        <div class="relative flex justify-center text-sm">
                            <span class="px-2 bg-white text-gray-500">Need help?</span>
                        </div>
                    </div>

                    <div class="mt-6 text-center space-y-2">
                        <a href="<?= site_url('/') ?>" 
                           class="inline-flex items-center text-indigo-600 hover:text-indigo-500 font-medium transition duration-150 ease-in-out">
                            <i class="fas fa-arrow-left mr-2"></i>Back to Student Portal
                        </a>
                    </div>
                </div>

                <!-- Security Notice -->
                <div class="mt-6 pt-6 border-t border-gray-200">
                    <p class="text-xs text-gray-500 text-center">
                        <i class="fas fa-shield-alt mr-1"></i>
                        Secure login protected by enterprise-grade encryption
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Debug: Log when script loads
        console.log('[STAFF-LOGIN] Script loaded successfully');
        console.log('[STAFF-LOGIN] Form element:', document.getElementById('loginForm'));
        console.log('[STAFF-LOGIN] Form action:', document.getElementById('loginForm')?.action);
        console.log('[STAFF-LOGIN] Form method:', document.getElementById('loginForm')?.method);
        
        // Form submission handling with session blocking
        const loginForm = document.getElementById('loginForm');
        if (!loginForm) {
            console.error('[STAFF-LOGIN] Login form not found!');
        } else {
            // Get initial active sessions from server
            let activeSessions = <?= json_encode($currentActiveSessions ?? []) ?>;
            console.log('[STAFF-LOGIN] Initial active sessions detected:', activeSessions);
            
            // Real-time session polling function
            async function checkActiveSessionsRealTime() {
                try {
                    const response = await fetch('/staff/check-active-sessions', {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Cache-Control': 'no-cache'
                        }
                    });
                    
                    if (response.ok) {
                        const data = await response.json();
                        const newActiveSessions = data.activeSessions || {};
                        
                        // Check if sessions have changed
                        const currentSessionsStr = JSON.stringify(activeSessions);
                        const newSessionsStr = JSON.stringify(newActiveSessions);
                        
                        if (currentSessionsStr !== newSessionsStr) {
                            console.log('[STAFF-LOGIN] Sessions changed!');
                            console.log('[STAFF-LOGIN] Old sessions:', activeSessions);
                            console.log('[STAFF-LOGIN] New sessions:', newActiveSessions);
                            
                            // Update sessions
                            activeSessions = newActiveSessions;
                            
                            // Update the UI
                            updateActiveSessionBanner(activeSessions);
                            
                            // Update hidden form field
                            const hiddenField = document.getElementById('currentSessions');
                            if (hiddenField) {
                                hiddenField.value = JSON.stringify(activeSessions);
                            }
                        }
                    }
                } catch (error) {
                    console.error('[STAFF-LOGIN] Failed to check active sessions:', error);
                }
            }
            
            // Function to update the active session banner
            function updateActiveSessionBanner(sessions) {
                const hasActiveSessions = Object.keys(sessions).length > 0;
                
                // Find or create banner container
                let banner = document.getElementById('activeSessionBanner');
                const formContainer = document.querySelector('.login-card');
                
                if (hasActiveSessions) {
                    // Create banner if it doesn't exist
                    if (!banner) {
                        banner = document.createElement('div');
                        banner.id = 'activeSessionBanner';
                        banner.className = 'mb-4 bg-green-50 border border-green-200 rounded-lg p-4';
                        formContainer.insertBefore(banner, formContainer.firstChild);
                    }
                    
                    // Build session list
                    const roles = [];
                    Object.values(sessions).forEach(data => {
                        const roleType = data.type.replace('_', ' ');
                        roles.push(roleType.charAt(0).toUpperCase() + roleType.slice(1) + ' (' + data.name + ')');
                    });
                    
                    banner.innerHTML = `
                        <div class="flex items-start">
                            <div class="flex-shrink-0">
                                <i class="fas fa-check-circle text-green-600 text-xl"></i>
                            </div>
                            <div class="ml-3 flex-1">
                                <h3 class="text-sm font-semibold text-green-900">Active Session Detected</h3>
                                <p class="text-xs text-green-700 mt-1">
                                    You currently have an active session as: ${roles.join(', ')}
                                </p>
                                <p class="text-xs text-green-600 mt-2">
                                    Your session is preserved. Logging in again will switch accounts only if different user type.
                                </p>
                            </div>
                        </div>
                    `;
                    
                    console.log('[STAFF-LOGIN] Active session banner updated');
                } else {
                    // Remove banner if no active sessions
                    if (banner) {
                        banner.remove();
                        console.log('[STAFF-LOGIN] Active session banner removed');
                    }
                }
            }
            
            // Start polling for session changes every 2 seconds
            setInterval(checkActiveSessionsRealTime, 2000);
            console.log('[STAFF-LOGIN] Real-time session polling started (every 2 seconds)');
            
            loginForm.addEventListener('submit', function(e) {
                console.log('[STAFF-LOGIN] ===== FORM SUBMIT EVENT TRIGGERED =====');
                console.log('[STAFF-LOGIN] Event:', e);
                console.log('[STAFF-LOGIN] Form:', this);
                console.log('[STAFF-LOGIN] Form method:', this.method);
                console.log('[STAFF-LOGIN] Form action:', this.action);
                console.log('[STAFF-LOGIN] Form encoding:', this.enctype);
                
                const formData = new FormData(this);
                const username = formData.get('username');
                
                console.log('[STAFF-LOGIN] Form data entries:');
                for (let [key, value] of formData.entries()) {
                    if (key === 'password') {
                        console.log('  -', key + ':', '[HIDDEN]');
                    } else {
                        console.log('  -', key + ':', value);
                    }
                }
                
                // CLIENT-SIDE SESSION BLOCKING LOGIC (using real-time data)
                console.log('[STAFF-LOGIN] Checking for session conflicts with real-time data...');
                console.log('[STAFF-LOGIN] Current active sessions:', activeSessions);
                console.log('[STAFF-LOGIN] Username attempting login:', username);
                
                // SMART CLIENT-SIDE BLOCKING: Pre-check for potential conflicts
                // We'll make an AJAX call to determine user type before allowing submission
                
                // Check if there are any active sessions that might conflict
                const hasActiveCashier = Object.values(activeSessions).some(session => session.type === 'cashier');
                const hasActiveAdmin = Object.values(activeSessions).some(session => session.type === 'admin');
                const hasActiveGSU = Object.values(activeSessions).some(session => session.type === 'gsu_admin');
                
                console.log('[STAFF-LOGIN] Active session types detected:');
                console.log('  - Cashier active:', hasActiveCashier);
                console.log('  - Admin active:', hasActiveAdmin);
                console.log('  - GSU active:', hasActiveGSU);
                
                if (hasActiveCashier || hasActiveAdmin || hasActiveGSU) {
                    console.log('[STAFF-LOGIN] Active sessions detected - performing pre-check for user type');
                    
                    // Prevent default submission temporarily
                    e.preventDefault();
                    
                    // Make AJAX call to check user type
                    const checkUserType = async () => {
                        try {
                            const response = await fetch('/staff/check-user-type', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/x-www-form-urlencoded',
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                                },
                                body: new URLSearchParams({
                                    'username': username,
                                    [document.querySelector('meta[name="csrf-name"]').content]: document.querySelector('meta[name="csrf-token"]').content
                                })
                            });
                            
                            if (response.ok) {
                                const data = await response.json();
                                const userType = data.userType;
                                const userId = data.userId;
                                
                                console.log('[STAFF-LOGIN] User type detected:', userType, 'ID:', userId);
                                
                                // Check for conflicts based on detected user type
                                let shouldBlock = false;
                                let conflictMessage = '';
                                
                                if (userType === 'cashier' && hasActiveCashier) {
                                    const existingCashier = Object.values(activeSessions).find(session => session.type === 'cashier');
                                    if (existingCashier && existingCashier.id !== userId) {
                                        shouldBlock = true;
                                        conflictMessage = `Another cashier account (${existingCashier.name}) is already logged in on this browser. Please logout first, use a different browser, or open an incognito window.`;
                                    }
                                } else if (userType === 'admin' && hasActiveAdmin) {
                                    const existingAdmin = Object.values(activeSessions).find(session => session.type === 'admin');
                                    if (existingAdmin && existingAdmin.id !== userId) {
                                        shouldBlock = true;
                                        conflictMessage = `Another admin account (${existingAdmin.name}) is already logged in on this browser. Please logout first, use a different browser, or open an incognito window.`;
                                    }
                                } else if (userType === 'gsu_admin' && hasActiveGSU) {
                                    const existingGSU = Object.values(activeSessions).find(session => session.type === 'gsu_admin');
                                    if (existingGSU && existingGSU.id !== userId) {
                                        shouldBlock = true;
                                        conflictMessage = `Another GSU admin account (${existingGSU.name}) is already logged in on this browser. Please logout first, use a different browser, or open an incognito window.`;
                                    }
                                }
                                
                                if (shouldBlock) {
                                    console.log('[STAFF-LOGIN] BLOCKING: Same user type conflict detected');
                                    showSessionConflictModal(conflictMessage);
                                    return false; // Stop submission
                                } else {
                                    console.log('[STAFF-LOGIN] No conflicts detected - allowing login');
                                    // Re-submit the form
                                    submitFormNormally();
                                }
                            } else {
                                console.warn('[STAFF-LOGIN] User type check failed - allowing submission to server');
                                submitFormNormally();
                            }
                        } catch (error) {
                            console.error('[STAFF-LOGIN] Error checking user type:', error);
                            console.log('[STAFF-LOGIN] Error occurred - allowing submission to server');
                            submitFormNormally();
                        }
                    };
                    
                    // Call the async function
                    checkUserType();
                    return false; // Prevent normal submission for now
                    
                } else {
                    console.log('[STAFF-LOGIN] No active sessions - allowing login');
                }
                
                // Function to submit form normally after checks
                function submitFormNormally() {
                    console.log('[STAFF-LOGIN] Submitting form normally after checks');
                    
                    const button = document.getElementById('loginBtn');
                    const buttonText = document.getElementById('buttonText');
                    const lockIcon = document.getElementById('lockIcon');
                    const spinnerIcon = document.getElementById('spinnerIcon');
                    
                    // Disable button and show loading state
                    button.disabled = true;
                    buttonText.textContent = 'Authenticating...';
                    lockIcon.classList.add('hidden');
                    spinnerIcon.classList.remove('hidden');
                    
                    // Submit the form
                    loginForm.submit();
                }
                
                console.log('[STAFF-LOGIN] Session conflict check completed');
                
                const button = document.getElementById('loginBtn');
                const buttonText = document.getElementById('buttonText');
                const lockIcon = document.getElementById('lockIcon');
                const spinnerIcon = document.getElementById('spinnerIcon');
                
                // Disable button and show loading state
                button.disabled = true;
                buttonText.textContent = 'Authenticating...';
                lockIcon.classList.add('hidden');
                spinnerIcon.classList.remove('hidden');
                
                console.log('[STAFF-LOGIN] Button disabled, showing loading state');
                console.log('[STAFF-LOGIN] Form will now submit naturally (no preventDefault)');
                
                // Re-enable button after 10 seconds to prevent permanent lock
                setTimeout(() => {
                    button.disabled = false;
                    buttonText.textContent = 'Sign In to Dashboard';
                    lockIcon.classList.remove('hidden');
                    spinnerIcon.classList.add('hidden');
                    console.log('[STAFF-LOGIN] Button re-enabled after timeout');
                }, 10000);
            });
            
            console.log('[STAFF-LOGIN] Submit event listener with real-time session blocking attached successfully');
        }
        
        // Session conflict modal function
        function showSessionConflictModal(message) {
            const modal = document.createElement('div');
            modal.id = 'sessionConflictModal';
            modal.className = 'fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50';
            modal.innerHTML = `
                <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4 p-6 transform transition-all">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-12 h-12 bg-yellow-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-exclamation-triangle text-yellow-600 text-xl"></i>
                        </div>
                        <h3 class="text-lg font-bold text-gray-900">Session Conflict</h3>
                    </div>
                    <p class="text-gray-600 mb-6">${message}</p>
                    <button onclick="document.getElementById('sessionConflictModal').remove()" 
                            class="w-full px-4 py-3 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors font-semibold">
                        Understood
                    </button>
                </div>
            `;
            document.body.appendChild(modal);
        }

        // Password visibility toggle
        function togglePasswordVisibility() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            }
        }
        
        // Auto-focus on username field
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('username').focus();
        });
        
        // Enhanced input focus effects
        document.querySelectorAll('input[type="text"], input[type="password"]').forEach(input => {
            input.addEventListener('focus', function() {
                this.classList.add('input-focused');
                this.parentElement.classList.add('ring-2', 'ring-indigo-100');
            });
            
            input.addEventListener('blur', function() {
                this.classList.remove('input-focused');
                this.parentElement.classList.remove('ring-2', 'ring-indigo-100');
            });
        });
        
        // Keyboard shortcut: Alt+L to focus on username
        document.addEventListener('keydown', function(e) {
            if (e.altKey && e.key === 'l') {
                e.preventDefault();
                document.getElementById('username').focus();
            }
        });
    </script>
</body>
</html>
