<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <title><?= $title ?? 'ProdAxSys - Production and Auxiliary System' ?></title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    
    <!-- Heroicons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/heroicons@2.0.18/24/outline/style.css">
    
    <!-- Tailwind Configuration -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            300: '#93c5fd',
                            400: '#60a5fa',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                            950: '#172554'
                        },
                        gray: {
                            50: '#f9fafb',
                            100: '#f3f4f6',
                            200: '#e5e7eb',
                            300: '#d1d5db',
                            400: '#9ca3af',
                            500: '#6b7280',
                            600: '#4b5563',
                            700: '#374151',
                            800: '#1f2937',
                            900: '#111827',
                            950: '#030712'
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif']
                    },
                    animation: {
                        'fade-in': 'fadeIn 0.3s ease-in-out',
                        'slide-in': 'slideIn 0.3s ease-out',
                        'gradient': 'gradient 3s ease infinite'
                    },
                    keyframes: {
                        fadeIn: {
                            '0%': { opacity: '0' },
                            '100%': { opacity: '1' }
                        },
                        slideIn: {
                            '0%': { transform: 'translateY(-10px)', opacity: '0' },
                            '100%': { transform: 'translateY(0)', opacity: '1' }
                        },
                        gradient: {
                            '0%, 100%': { backgroundPosition: '0% 50%' },
                            '50%': { backgroundPosition: '100% 50%' }
                        }
                    }
                }
            }
        }
    </script>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- PrebuiltUI Compatible Styles -->
    <style>
        /* Custom component styles following PrebuiltUI patterns */
        .btn {
            @apply inline-flex items-center justify-center px-4 py-2 text-sm font-medium transition-all duration-200 border border-transparent rounded-lg focus:outline-none focus:ring-2 focus:ring-offset-2;
        }
        
        .btn-primary {
            @apply bg-primary-600 text-white hover:bg-primary-700 focus:ring-primary-500;
        }
        
        .btn-secondary {
            @apply bg-gray-600 text-white hover:bg-gray-700 focus:ring-gray-500;
        }
        
        .btn-outline {
            @apply border-gray-300 text-gray-700 bg-white hover:bg-gray-50 focus:ring-primary-500;
        }
        
        .btn-ghost {
            @apply text-gray-600 hover:text-gray-900 hover:bg-gray-100 focus:ring-gray-500;
        }
        
        .btn-sm {
            @apply px-3 py-1.5 text-xs;
        }
        
        .btn-lg {
            @apply px-6 py-3 text-base;
        }
        
        .input {
            @apply w-full px-3 py-2 border border-gray-300 rounded-lg text-sm placeholder-gray-500 transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500;
        }
        
        .input:focus {
            @apply ring-2 ring-primary-500 border-primary-500;
        }
        
        .select-trigger {
            @apply w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500;
        }
        
        .checkbox {
            @apply w-4 h-4 text-primary-600 bg-white border-gray-300 rounded focus:ring-primary-500 focus:ring-2;
        }
        
        .radio {
            @apply w-4 h-4 text-primary-600 bg-white border-gray-300 focus:ring-primary-500 focus:ring-2;
        }
        
        .badge {
            @apply inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium;
        }
        
        .badge-default {
            @apply bg-primary-100 text-primary-800;
        }
        
        .badge-secondary {
            @apply bg-gray-100 text-gray-800;
        }
        
        .badge-success {
            @apply bg-green-100 text-green-800;
        }
        
        .badge-warning {
            @apply bg-yellow-100 text-yellow-800;
        }
        
        .badge-danger {
            @apply bg-red-100 text-red-800;
        }
        
        /* Profile Photo Gradient Border */
        .profile-photo-wrapper {
            position: relative;
            display: inline-block;
            border-radius: 50%;
            background: linear-gradient(45deg, #3b82f6, #8b5cf6, #ec4899, #f59e0b, #10b981);
            background-size: 400% 400%;
            animation: gradient 3s ease infinite;
            box-sizing: border-box;
        }
        
        /* Navigation bar profile photos (40px) */
        .navbar .profile-photo-wrapper {
            width: 46px;
            height: 46px;
            padding: 3px;
        }
        
        /* Dropdown profile photos (48px) */
        .dropdown-menu .profile-photo-wrapper {
            width: 56px;
            height: 56px;
            padding: 4px;
        }
        
        /* Large profile page photos (96px) */
        .profile-page .profile-photo-wrapper {
            width: 108px;
            height: 108px;
            padding: 6px;
        }
        
        .profile-photo {
            display: block;
            border-radius: 50%;
            border: 2px solid white;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            object-fit: cover;
            width: 100%;
            height: 100%;
        }
        
        @keyframes gradient {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }
        
        /* Card Hover Effects */
        .card-hover {
            transition: all 0.3s ease;
        }
        
        .card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        
        /* Loading States */
        .loading-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(2px);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .loading-spinner {
            width: 2rem;
            height: 2rem;
            border: 2px solid #3b82f6;
            border-top-color: transparent;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* Custom scrollbar */
        .custom-scrollbar {
            scrollbar-width: thin;
            scrollbar-color: #6b7280 transparent;
        }
        
        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
        }
        
        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }
        
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: #6b7280;
            border-radius: 3px;
        }
        
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background-color: #4b5563;
        }
        
        /* Modal backdrop */
        .modal-backdrop {
            @apply fixed inset-0 bg-black bg-opacity-50 backdrop-blur-sm z-40;
        }
        
        .modal-content {
            @apply bg-white rounded-xl shadow-2xl;
        }
        
        /* Table styles */
        .table {
            @apply w-full text-sm text-left text-gray-900;
        }
        
        .table-header {
            @apply text-xs text-gray-500 uppercase bg-gray-50;
        }
        
        .table-head {
            @apply px-6 py-3 font-medium;
        }
        
        .table-body {
            @apply bg-white divide-y divide-gray-200;
        }
        
        .table-row {
            @apply hover:bg-gray-50 transition-colors duration-150;
        }
        
        .table-cell {
            @apply px-6 py-4 whitespace-nowrap;
        }
        
        /* Glass effect */
        .glass-effect {
            backdrop-filter: blur(16px);
            background: rgba(255, 255, 255, 0.95);
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .card-hover:hover {
                transform: none;
            }
            
            .btn:hover {
                transform: none;
            }
        }
        
        /* Form validation states */
        .input:invalid {
            @apply border-red-300 focus:border-red-500 focus:ring-red-500;
        }
        
        .input:valid {
            @apply border-green-300 focus:border-green-500 focus:ring-green-500;
        }
        
        /* Navigation hover effects */
        .nav-link {
            @apply transition-colors duration-200;
        }
        
        /* Dropdown menu styles */
        .dropdown-menu {
            @apply bg-white border border-gray-200 rounded-lg shadow-lg py-1 min-w-48;
        }
        
        .dropdown-item {
            @apply block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 transition-colors duration-150;
        }
        
        /* Alert styles */
        .alert {
            @apply p-4 rounded-lg border-l-4;
        }
        
        .alert-success {
            @apply bg-green-50 border-green-400 text-green-800;
        }
        
        .alert-error {
            @apply bg-red-50 border-red-400 text-red-800;
        }
        
        .alert-warning {
            @apply bg-yellow-50 border-yellow-400 text-yellow-800;
        }
        
        .alert-info {
            @apply bg-blue-50 border-blue-400 text-blue-800;
        }
    </style>
    
    <!-- Additional styles -->
    <?= $this->renderSection('styles') ?>
    <link rel="icon" type="image/png" href="<?= base_url('images/branding/paxs-icon-32.png') ?>">
</head>
<body class="bg-gray-50 font-sans antialiased">
    <!-- Navigation -->
    <?= $this->include('components/navigation') ?>
    
    <!-- Flash Messages -->
    <?php if (session()->getFlashdata('error')): ?>
        <div class="container mx-auto px-4">
            <div class="alert alert-error mt-3 relative" role="alert">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <div>
                        <strong class="font-semibold">Error!</strong>
                        <span class="ml-1"><?= session()->getFlashdata('error') ?></span>
                    </div>
                    <button type="button" class="ml-auto -mr-1.5 -mt-1.5 p-1.5 inline-flex h-8 w-8 rounded-lg focus:ring-2 focus:ring-red-400 hover:bg-red-200" onclick="this.parentElement.parentElement.remove()">
                        <i class="fas fa-times text-red-500"></i>
                    </button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="container mx-auto px-4">
            <div class="alert alert-success mt-3 relative" role="alert">
                <div class="flex items-center">
                    <i class="fas fa-check-circle mr-2"></i>
                    <div>
                        <strong class="font-semibold">Success!</strong>
                        <span class="ml-1"><?= session()->getFlashdata('success') ?></span>
                    </div>
                    <button type="button" class="ml-auto -mr-1.5 -mt-1.5 p-1.5 inline-flex h-8 w-8 rounded-lg focus:ring-2 focus:ring-green-400 hover:bg-green-200" onclick="this.parentElement.parentElement.remove()">
                        <i class="fas fa-times text-green-500"></i>
                    </button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('info')): ?>
        <div class="container mx-auto px-4">
            <div class="alert alert-info mt-3 relative" role="alert">
                <div class="flex items-center">
                    <i class="fas fa-info-circle mr-2"></i>
                    <div>
                        <strong class="font-semibold">Information!</strong>
                        <span class="ml-1"><?= session()->getFlashdata('info') ?></span>
                    </div>
                    <button type="button" class="ml-auto -mr-1.5 -mt-1.5 p-1.5 inline-flex h-8 w-8 rounded-lg focus:ring-2 focus:ring-blue-400 hover:bg-blue-200" onclick="this.parentElement.parentElement.remove()">
                        <i class="fas fa-times text-blue-500"></i>
                    </button>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Main Content -->
    <main>
        <?= $this->renderSection('content') ?>
    </main>
    
    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    
    <!-- Floating UI for better dropdowns and tooltips -->
    <script src="https://cdn.jsdelivr.net/npm/@floating-ui/dom@1.5.1/dist/floating-ui.dom.min.js"></script>
    
    <!-- Global Cart Modal Script -->
    <script src="<?= base_url('js/global-cart.js') ?>"></script>
    
    <!-- Global JavaScript utilities -->
    <script>
        // Global utility functions
        window.ProdAxSys = {
            // Show toast notification with Tailwind styling
            showToast: function(message, type = 'info', duration = 5000) {
                const toastContainer = document.getElementById('toast-container') || this.createToastContainer();
                
                const toastId = 'toast-' + Date.now();
                const typeConfig = {
                    error: { icon: 'fa-exclamation-circle', color: 'red', title: 'Error' },
                    success: { icon: 'fa-check-circle', color: 'green', title: 'Success' },
                    warning: { icon: 'fa-exclamation-triangle', color: 'yellow', title: 'Warning' },
                    info: { icon: 'fa-info-circle', color: 'blue', title: 'Information' }
                };
                
                const config = typeConfig[type] || typeConfig.info;
                
                const toastHTML = `
                    <div id="${toastId}" class="bg-white border-l-4 border-${config.color}-400 rounded-lg shadow-lg p-4 mb-4 transform transition-all duration-300 translate-x-full opacity-0">
                        <div class="flex items-start">
                            <div class="flex-shrink-0">
                                <i class="fas ${config.icon} text-${config.color}-500 text-lg"></i>
                            </div>
                            <div class="ml-3 flex-1">
                                <h3 class="text-sm font-medium text-gray-900">${config.title}</h3>
                                <div class="mt-1 text-sm text-gray-700">${message}</div>
                            </div>
                            <div class="ml-4 flex-shrink-0">
                                <button class="inline-flex text-gray-400 hover:text-gray-500 focus:outline-none focus:text-gray-500 transition ease-in-out duration-150" onclick="this.closest('.transform').remove()">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `;
                
                toastContainer.insertAdjacentHTML('beforeend', toastHTML);
                
                const toastElement = document.getElementById(toastId);
                
                // Animate in
                setTimeout(() => {
                    toastElement.classList.remove('translate-x-full', 'opacity-0');
                }, 100);
                
                // Auto remove
                setTimeout(() => {
                    toastElement.classList.add('translate-x-full', 'opacity-0');
                    setTimeout(() => toastElement.remove(), 300);
                }, duration);
            },
            
            createToastContainer: function() {
                const container = document.createElement('div');
                container.id = 'toast-container';
                container.className = 'fixed top-4 right-4 z-50 space-y-4 w-96';
                document.body.appendChild(container);
                return container;
            },
            
            // Loading state helper
            setLoading: function(element, loading = true) {
                if (loading) {
                    element.disabled = true;
                    element.dataset.originalText = element.innerHTML;
                    element.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Loading...';
                } else {
                    element.disabled = false;
                    element.innerHTML = element.dataset.originalText || element.innerHTML;
                }
            },
            
            // Format currency
            formatCurrency: function(amount) {
                return new Intl.NumberFormat('en-PH', {
                    style: 'currency',
                    currency: 'PHP'
                }).format(amount);
            },
            
            // Confirm dialog using modern modal
            confirm: function(message, callback, title = 'Confirm Action') {
                const modalId = 'confirm-modal-' + Date.now();
                const modalHTML = `
                    <div class="modal-backdrop fixed inset-0 bg-black bg-opacity-50 backdrop-blur-sm z-50" id="${modalId}">
                        <div class="fixed inset-0 flex items-center justify-center p-4">
                            <div class="modal-content bg-white rounded-xl shadow-2xl w-full max-w-md transform transition-all duration-300 scale-95 opacity-0" id="${modalId}-content">
                                <div class="p-6">
                                    <div class="flex items-center justify-between mb-4">
                                        <h3 class="text-lg font-semibold text-gray-900">${title}</h3>
                                        <button type="button" class="text-gray-400 hover:text-gray-600 focus:outline-none" onclick="ProdAxSys.closeModal('${modalId}')">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                    <div class="mb-6">
                                        <p class="text-sm text-gray-700">${message}</p>
                                    </div>
                                    <div class="flex justify-end space-x-3">
                                        <button type="button" class="btn btn-outline" onclick="ProdAxSys.closeModal('${modalId}')">Cancel</button>
                                        <button type="button" class="btn btn-primary" id="${modalId}-confirm">Confirm</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                
                document.body.insertAdjacentHTML('beforeend', modalHTML);
                const modalElement = document.getElementById(modalId);
                const modalContent = document.getElementById(modalId + '-content');
                
                // Animate in
                setTimeout(() => {
                    modalContent.classList.remove('scale-95', 'opacity-0');
                    modalContent.classList.add('scale-100', 'opacity-100');
                }, 50);
                
                document.getElementById(modalId + '-confirm').addEventListener('click', () => {
                    this.closeModal(modalId);
                    callback();
                });
                
                // Close on backdrop click
                modalElement.addEventListener('click', (e) => {
                    if (e.target === modalElement) {
                        this.closeModal(modalId);
                    }
                });
            },
            
            closeModal: function(modalId) {
                const modalElement = document.getElementById(modalId);
                const modalContent = document.getElementById(modalId + '-content');
                
                if (modalContent) {
                    modalContent.classList.add('scale-95', 'opacity-0');
                    modalContent.classList.remove('scale-100', 'opacity-100');
                }
                
                setTimeout(() => {
                    if (modalElement) {
                        modalElement.remove();
                    }
                }, 300);
            },
            
            // Cart Management
            cart: {
                // Load cart items for modal or dropdown
                loadItems: function() {
                    return fetch(base_url + '/api/cart')
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                return data;
                            } else {
                                throw new Error(data.message || 'Failed to load cart');
                            }
                        });
                },
                
                // Add item to cart
                addItem: function(productId, quantity = 1) {
                    return fetch(base_url + '/api/cart/add', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrf_token
                        },
                        body: JSON.stringify({ 
                            product_id: productId,
                            quantity: quantity
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            this.updateCartBadge(data.cart_count);
                            ProdAxSys.showToast('Item added to cart', 'success');
                            return data;
                        } else {
                            throw new Error(data.message || 'Failed to add item');
                        }
                    });
                },
                
                // Remove item from cart
                removeItem: function(productId) {
                    return fetch(base_url + '/api/cart/remove', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrf_token
                        },
                        body: JSON.stringify({ product_id: productId })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            this.updateCartBadge(data.cart_count);
                            ProdAxSys.showToast('Item removed from cart', 'success');
                            return data;
                        } else {
                            throw new Error(data.message || 'Failed to remove item');
                        }
                    });
                },
                
                // Update cart badge
                updateCartBadge: function(count) {
                    const badge = document.querySelector('.cart-badge');
                    if (badge) {
                        if (count > 0) {
                            badge.textContent = count;
                            badge.style.display = 'inline-block';
                        } else {
                            badge.style.display = 'none';
                        }
                    }
                }
            }
        };
        
        // Global variables
        window.csrf_token = '<?= csrf_hash() ?>';
        window.base_url = '<?= base_url() ?>';
        
        // Auto-sync Google photo check
        function checkAndSyncGooglePhoto() {
            const studentPhoto = '<?= session()->get('student_photo') ?>';
            const googlePhoto = '<?= session()->get('google_photo') ?>';
            const googleId = '<?= session()->get('google_id') ?>';
            
            if (googlePhoto && googleId && !studentPhoto) {
                fetch(base_url + '/profile/sync-google-photo', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrf_token
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        console.log('Google photo synced successfully');
                        // Update navigation photo
                        const navPhoto = document.querySelector('.navbar .profile-photo');
                        if (navPhoto && data.photo_url) {
                            navPhoto.src = data.photo_url;
                            setTimeout(() => applyDynamicGradient(navPhoto), 200);
                        }
                    }
                })
                .catch(error => {
                    console.log('Photo sync skipped:', error);
                });
            }
        }
        
        // Apply dynamic gradient to profile photos
        function applyDynamicGradient(img) {
            try {
                if (img.dataset.gradientApplied) return;
                
                const wrapper = img.closest('.profile-photo-wrapper');
                if (!wrapper) return;
                
                const isGooglePhoto = img.src.includes('googleusercontent.com');
                
                if (isGooglePhoto) {
                    const googleGradients = [
                        'linear-gradient(45deg, #667eea, #764ba2)',
                        'linear-gradient(45deg, #f093fb, #f5576c)', 
                        'linear-gradient(45deg, #4facfe, #00f2fe)',
                        'linear-gradient(45deg, #43e97b, #38f9d7)',
                        'linear-gradient(45deg, #fa709a, #fee140)'
                    ];
                    
                    const email = '<?= session()->get('student_email') ?? '' ?>';
                    const hash = email.split('').reduce((a, b) => {
                        a = ((a << 5) - a) + b.charCodeAt(0);
                        return a & a;
                    }, 0);
                    const gradientIndex = Math.abs(hash) % googleGradients.length;
                    
                    wrapper.style.background = googleGradients[gradientIndex];
                    wrapper.style.backgroundSize = '400% 400%';
                }
                
                img.dataset.gradientApplied = 'true';
            } catch (error) {
                console.log('Error applying gradient:', error);
            }
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Apply gradients to profile photos
            document.querySelectorAll('.profile-photo').forEach(photo => {
                if (photo.complete) {
                    applyDynamicGradient(photo);
                } else {
                    photo.onload = () => applyDynamicGradient(photo);
                }
            });
            
            <?php if (session()->get('student_logged_in') && session()->get('google_photo') && session()->get('google_id')): ?>
            setTimeout(checkAndSyncGooglePhoto, 1000);
            <?php endif; ?>
        });
    </script>
    
    <!-- Additional scripts -->
    <?= $this->renderSection('scripts') ?>
</body>
</html>