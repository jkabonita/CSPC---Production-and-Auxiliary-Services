<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <title><?= $this->renderSection('page_title') ?> - PRODAXSYS</title>
    
    <!-- App Configuration for JavaScript -->
    <script>
        window.APP_CONFIG = {
            baseUrl: '<?= base_url() ?>',
            csrfToken: '<?= csrf_hash() ?>',
            csrfTokenName: '<?= csrf_token() ?>'
        };
    </script>
    
    <!-- Inter Font for modern UI -->
    <link rel="stylesheet" href="https://rsms.me/inter/inter.css" />
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Tailwind Configuration with modern ecommerce theme -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif']
                    },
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
                    animation: {
                        'fade-in': 'fadeIn 0.3s ease-in-out',
                        'slide-in': 'slideIn 0.3s ease-out',
                        'scale-in': 'scaleIn 0.2s ease-out'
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
                        scaleIn: {
                            '0%': { transform: 'scale(0.95)', opacity: '0' },
                            '100%': { transform: 'scale(1)', opacity: '1' }
                        }
                    }
                }
            }
        }
    </script>
    
    <!-- Additional styles from sections -->
    <?= $this->renderSection('page_styles') ?>

    <!-- Modern theme management -->
    <script>
        // Enhanced theme management
        const initializeTheme = () => {
            const htmlElement = document.documentElement;
            const savedTheme = localStorage.getItem('site-theme') || 'light';
            htmlElement.setAttribute('data-theme', savedTheme);
            
            if (savedTheme === 'dark') {
                htmlElement.classList.add('dark');
            }
        };
        
        const toggleTheme = () => {
            const htmlElement = document.documentElement;
            const currentTheme = htmlElement.getAttribute('data-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            
            htmlElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('site-theme', newTheme);
            
            if (newTheme === 'dark') {
                htmlElement.classList.add('dark');
            } else {
                htmlElement.classList.remove('dark');
            }
        };
        
        // Initialize theme on load
        document.addEventListener('DOMContentLoaded', initializeTheme);
    </script>
    <link rel="icon" type="image/png" href="<?= base_url('images/branding/paxs-icon-32.png') ?>">
</head>
<body <?= session()->get('student_logged_in') ? 'data-student-id="' . session()->get('student_id') . '"' : '' ?> class="bg-gray-50 font-sans antialiased">
    <!-- Modern Loading Indicator -->
    <div id="loading-indicator" class="fixed inset-0 bg-white/80 backdrop-blur-sm z-50 hidden">
        <div class="flex items-center justify-center h-full">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary-600"></div>
        </div>
    </div>
    
    <!-- Header Section -->
    <?= $this->renderSection('header') ?>
    
    <!-- Main Content -->
    <main class="min-h-screen">
        <?= $this->renderSection('content') ?>
    </main>
    
    <!-- Footer Section -->
    <?= $this->renderSection('footer') ?>
    
    <!-- Notification Container -->
    <div id="notification-container" class="fixed top-4 right-4 z-50 space-y-2"></div>
    
    <!-- Global Scripts -->
    <script>
        // Global notification system
        window.showNotification = (message, type = 'info', duration = 4000) => {
            const container = document.getElementById('notification-container');
            const notification = document.createElement('div');
            
            const typeClasses = {
                success: 'bg-green-600 text-white',
                error: 'bg-red-600 text-white',
                warning: 'bg-yellow-600 text-white',
                info: 'bg-blue-600 text-white'
            };
            
            notification.className = `px-4 py-3 rounded-lg shadow-lg ${typeClasses[type]} animate-slide-in`;
            notification.innerHTML = `
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium">${message}</span>
                    <button onclick="this.parentElement.parentElement.remove()" class="ml-3 text-white/80 hover:text-white">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
            
            container.appendChild(notification);
            
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.style.opacity = '0';
                    notification.style.transform = 'translateX(100%)';
                    setTimeout(() => notification.remove(), 300);
                }
            }, duration);
        };
        
        // Global loading management
        window.showLoading = () => {
            document.getElementById('loading-indicator').classList.remove('hidden');
        };
        
        window.hideLoading = () => {
            document.getElementById('loading-indicator').classList.add('hidden');
        };
    </script>
    
    <!-- Additional scripts from sections -->
    <?= $this->renderSection('page_scripts') ?>
</body>
</html> 