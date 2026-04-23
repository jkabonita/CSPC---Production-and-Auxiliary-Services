<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'PRODAXSYS - Authentication' ?></title>
    
    <!-- Finalcss Design System -->
    <link rel="stylesheet" href="<?= base_url() ?>/finalcss-main/css/final.css">
    
    <!-- Custom Variables -->
    <style>
        :root {
            /* Primary Colors */
            --color-primary-50: #eff6ff;
            --color-primary-100: #dbeafe;
            --color-primary-200: #bfdbfe;
            --color-primary-300: #93c5fd;
            --color-primary-400: #60a5fa;
            --color-primary-500: #3b82f6;
            --color-primary-600: #2563eb;
            --color-primary-700: #1d4ed8;
            --color-primary-800: #1e40af;
            --color-primary-900: #1e3a8a;
            
            /* Secondary Colors */
            --color-secondary-50: #f8fafc;
            --color-secondary-100: #f1f5f9;
            --color-secondary-200: #e2e8f0;
            --color-secondary-300: #cbd5e1;
            --color-secondary-400: #94a3b8;
            --color-secondary-500: #64748b;
            --color-secondary-600: #475569;
            --color-secondary-700: #334155;
            --color-secondary-800: #1e293b;
            --color-secondary-900: #0f172a;
            
            /* Accent Colors */
            --color-accent-500: #8b5cf6;
            --color-success-500: #10b981;
            --color-warning-500: #f59e0b;
            --color-danger-500: #ef4444;
            --color-info-500: #06b6d4;
            
            /* Text Colors */
            --color-text: #1f2937;
            --color-text-muted: #6b7280;
            --color-text-light: #9ca3af;
            
            /* Background Colors */
            --color-bg: #ffffff;
            --color-bg-muted: #f9fafb;
            --color-bg-secondary: #f3f4f6;
            
            /* Border Colors */
            --color-border: #e5e7eb;
            --color-border-muted: #f3f4f6;
            
            /* Shadows */
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
    </style>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?= base_url() ?>/favicon.ico">
    
    <!-- Additional Styles -->
    <?= $this->renderSection('styles') ?>
</head>
<body class="auth-body">
    <!-- Background Elements -->
    <div class="auth-background">
        <div class="bg-pattern"></div>
        <div class="bg-gradient"></div>
        <div class="floating-shapes">
            <div class="shape shape-1"></div>
            <div class="shape shape-2"></div>
            <div class="shape shape-3"></div>
            <div class="shape shape-4"></div>
            <div class="shape shape-5"></div>
        </div>
    </div>

    <!-- Main Auth Container -->
    <div class="auth-container">
        <!-- Auth Header -->
        <header class="auth-header">
            <div class="auth-brand">
                <img src="<?= base_url() ?>/assets/images/placeholders/logo.svg" alt="PRODAXSYS" class="brand-logo">
                <div class="brand-info">
                    <h1 class="brand-title">PRODAXSYS</h1>
                    <p class="brand-subtitle">Product Access System</p>
                </div>
            </div>
        </header>

        <!-- Auth Content Area -->
        <main class="auth-main">
            <div class="auth-card">
                <div class="auth-card-header">
                    <h2 class="auth-title"><?= $auth_title ?? 'Sign In' ?></h2>
                    <p class="auth-subtitle"><?= $auth_subtitle ?? 'Welcome back! Please sign in to your account.' ?></p>
                </div>
                
                <div class="auth-card-body">
                    <!-- Flash Messages -->
                    <?php if (session()->getFlashdata('error')): ?>
                        <div class="alert alert-danger">
                            <i class="fi fi-rr-exclamation-triangle"></i>
                            <span><?= session()->getFlashdata('error') ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (session()->getFlashdata('success')): ?>
                        <div class="alert alert-success">
                            <i class="fi fi-rr-check-circle"></i>
                            <span><?= session()->getFlashdata('success') ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (session()->getFlashdata('info')): ?>
                        <div class="alert alert-info">
                            <i class="fi fi-rr-info"></i>
                            <span><?= session()->getFlashdata('info') ?></span>
                        </div>
                    <?php endif; ?>

                    <!-- Auth Form Content -->
                    <?= $this->renderSection('content') ?>
                </div>
                
                <?php if (isset($show_footer) && $show_footer): ?>
                <div class="auth-card-footer">
                    <?= $this->renderSection('footer') ?>
                </div>
                <?php endif; ?>
            </div>
        </main>

        <!-- Auth Footer -->
        <footer class="auth-footer">
            <div class="auth-links">
                <a href="<?= base_url() ?>">← Back to Home</a>
                <span class="separator">|</span>
                <a href="<?= base_url() ?>/help">Help</a>
                <span class="separator">|</span>
                <a href="<?= base_url() ?>/contact">Contact</a>
            </div>
            <div class="auth-copyright">
                <p>&copy; <?= date('Y') ?> PRODAXSYS. All rights reserved.</p>
            </div>
        </footer>
    </div>

    <!-- Styles -->
    <style>
        /* Auth Body */
        .auth-body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, var(--color-primary-600) 0%, var(--color-accent-500) 100%);
            min-height: 100vh;
            margin: 0;
            padding: 0;
            position: relative;
            overflow-x: hidden;
        }

        /* Background Elements */
        .auth-background {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 1;
            pointer-events: none;
        }

        .bg-pattern {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                radial-gradient(circle at 25% 25%, rgba(255, 255, 255, 0.1) 1px, transparent 1px),
                radial-gradient(circle at 75% 75%, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 40px 40px;
            background-position: 0 0, 20px 20px;
            animation: patternFloat 20s ease-in-out infinite;
        }

        .bg-gradient {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(
                45deg,
                rgba(59, 130, 246, 0.1) 0%,
                rgba(139, 92, 246, 0.1) 50%,
                rgba(59, 130, 246, 0.1) 100%
            );
            animation: gradientShift 10s ease-in-out infinite alternate;
        }

        .floating-shapes {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
        }

        .shape {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            animation: float 6s ease-in-out infinite;
        }

        .shape-1 {
            width: 80px;
            height: 80px;
            top: 10%;
            left: 10%;
            animation-delay: 0s;
        }

        .shape-2 {
            width: 120px;
            height: 120px;
            top: 20%;
            right: 15%;
            animation-delay: 2s;
        }

        .shape-3 {
            width: 60px;
            height: 60px;
            bottom: 30%;
            left: 20%;
            animation-delay: 4s;
        }

        .shape-4 {
            width: 100px;
            height: 100px;
            bottom: 20%;
            right: 20%;
            animation-delay: 1s;
        }

        .shape-5 {
            width: 40px;
            height: 40px;
            top: 50%;
            left: 50%;
            animation-delay: 3s;
        }

        /* Auth Container */
        .auth-container {
            position: relative;
            z-index: 10;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
        }

        /* Auth Header */
        .auth-header {
            margin-bottom: 2rem;
            text-align: center;
        }

        .auth-brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 0.5rem;
        }

        .brand-logo {
            width: 48px;
            height: 48px;
            filter: brightness(0) invert(1);
        }

        .brand-info {
            text-align: left;
        }

        .brand-title {
            font-size: 1.875rem;
            font-weight: 700;
            color: white;
            margin: 0;
            letter-spacing: -0.025em;
        }

        .brand-subtitle {
            font-size: 0.875rem;
            color: rgba(255, 255, 255, 0.8);
            margin: 0;
            font-weight: 500;
        }

        /* Auth Main */
        .auth-main {
            width: 100%;
            max-width: 400px;
            margin-bottom: 2rem;
        }

        /* Auth Card */
        .auth-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 1rem;
            box-shadow: var(--shadow-xl);
            border: 1px solid rgba(255, 255, 255, 0.2);
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .auth-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.15);
        }

        .auth-card-header {
            padding: 2rem 2rem 1rem;
            text-align: center;
            border-bottom: 1px solid var(--color-border-muted);
        }

        .auth-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--color-text);
            margin: 0 0 0.5rem 0;
        }

        .auth-subtitle {
            font-size: 0.875rem;
            color: var(--color-text-muted);
            margin: 0;
            line-height: 1.5;
        }

        .auth-card-body {
            padding: 2rem;
        }

        .auth-card-footer {
            padding: 1.5rem 2rem;
            background: var(--color-bg-secondary);
            border-top: 1px solid var(--color-border-muted);
            text-align: center;
        }

        /* Alerts */
        .alert {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            border-radius: 0.5rem;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
            font-weight: 500;
        }

        .alert-danger {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .alert-success {
            background: #f0fdf4;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }

        .alert-info {
            background: #f0f9ff;
            color: #0ea5e9;
            border: 1px solid #bae6fd;
        }

        /* Auth Footer */
        .auth-footer {
            text-align: center;
            color: rgba(255, 255, 255, 0.8);
        }

        .auth-links {
            margin-bottom: 1rem;
        }

        .auth-links a {
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
            transition: color 0.2s ease;
        }

        .auth-links a:hover {
            color: white;
        }

        .separator {
            margin: 0 1rem;
            opacity: 0.5;
        }

        .auth-copyright p {
            font-size: 0.75rem;
            opacity: 0.7;
            margin: 0;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--color-text);
            margin-bottom: 0.5rem;
        }

        .form-input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--color-border);
            border-radius: 0.5rem;
            font-size: 0.875rem;
            background: white;
            transition: all 0.2s ease;
            box-sizing: border-box;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--color-primary-500);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .form-input.error {
            border-color: var(--color-danger-500);
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1);
        }

        .form-error {
            font-size: 0.75rem;
            color: var(--color-danger-500);
            margin-top: 0.25rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 0.5rem;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
            box-sizing: border-box;
        }

        .btn-primary {
            background: var(--color-primary-600);
            color: white;
        }

        .btn-primary:hover {
            background: var(--color-primary-700);
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: var(--color-secondary-100);
            color: var(--color-secondary-700);
            border: 1px solid var(--color-border);
        }

        .btn-secondary:hover {
            background: var(--color-secondary-200);
        }

        .btn-full {
            width: 100%;
        }

        .btn-loading {
            opacity: 0.7;
            cursor: not-allowed;
        }

        /* Animations */
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }

        @keyframes patternFloat {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }

        @keyframes gradientShift {
            0% { opacity: 0.8; }
            100% { opacity: 1; }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .auth-container {
                padding: 1rem;
            }
            
            .auth-card-header,
            .auth-card-body,
            .auth-card-footer {
                padding: 1.5rem;
            }
            
            .brand-logo {
                width: 40px;
                height: 40px;
            }
            
            .brand-title {
                font-size: 1.5rem;
            }
            
            .auth-title {
                font-size: 1.25rem;
            }
        }

        @media (max-width: 480px) {
            .auth-main {
                max-width: 100%;
            }
            
            .auth-card-header,
            .auth-card-body,
            .auth-card-footer {
                padding: 1rem;
            }
            
            .auth-brand {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .brand-info {
                text-align: center;
            }
        }
    </style>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Additional Scripts -->
    <?= $this->renderSection('scripts') ?>
    
    <!-- Auth JavaScript -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-hide alerts after 5 seconds
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-10px)';
                    setTimeout(() => {
                        alert.remove();
                    }, 300);
                }, 5000);
            });
            
            // Form validation enhancement
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        submitBtn.classList.add('btn-loading');
                        submitBtn.disabled = true;
                        
                        // Re-enable after 3 seconds (failsafe)
                        setTimeout(() => {
                            submitBtn.classList.remove('btn-loading');
                            submitBtn.disabled = false;
                        }, 3000);
                    }
                });
            });
            
            // Input focus effects
            const inputs = document.querySelectorAll('.form-input');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('focused');
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.classList.remove('focused');
                });
            });
        });
    </script>
</body>
</html> 