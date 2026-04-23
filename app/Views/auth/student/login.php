<?= $this->extend('layouts/auth/main_layout') ?>

<?= $this->section('styles') ?>
<style>
    .role-badge {
        background: linear-gradient(135deg, var(--color-info-500), var(--color-primary-500));
        color: white;
        padding: 0.25rem 0.75rem;
        border-radius: 1rem;
        font-size: 0.75rem;
        font-weight: 600;
        margin-bottom: 0.5rem;
        display: inline-block;
    }
    
    .form-input-icon {
        position: relative;
    }
    
    .form-input-icon i {
        position: absolute;
        left: 1rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--color-text-muted);
    }
    
    .form-input-icon .form-input {
        padding-left: 2.75rem;
    }
    
    .forgot-password {
        text-align: right;
        margin-top: 0.5rem;
    }
    
    .forgot-password a {
        color: var(--color-primary-600);
        text-decoration: none;
        font-size: 0.875rem;
        font-weight: 500;
    }
    
    .forgot-password a:hover {
        color: var(--color-primary-700);
        text-decoration: underline;
    }
    
    .divider {
        display: flex;
        align-items: center;
        margin: 1.5rem 0;
        text-align: center;
    }
    
    .divider::before,
    .divider::after {
        content: '';
        flex: 1;
        height: 1px;
        background: var(--color-border);
    }
    
    .divider span {
        padding: 0 1rem;
        color: var(--color-text-muted);
        font-size: 0.875rem;
    }
    
    .demo-credentials {
        background: var(--color-info-50);
        border: 1px solid var(--color-info-200);
        border-radius: 0.5rem;
        padding: 1rem;
        margin-bottom: 1.5rem;
    }
    
    .demo-credentials h4 {
        margin: 0 0 0.5rem 0;
        color: var(--color-info-700);
        font-size: 0.875rem;
        font-weight: 600;
    }
    
    .demo-credentials p {
        margin: 0;
        font-size: 0.75rem;
        color: var(--color-info-600);
    }
    
    .demo-credentials .credentials {
        font-family: 'Courier New', monospace;
        background: white;
        padding: 0.5rem;
        border-radius: 0.25rem;
        margin-top: 0.5rem;
        border: 1px solid var(--color-info-200);
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="role-badge">
    <i class="fi fi-rr-graduation-cap"></i>
    Student Portal
</div>

<!-- Demo Credentials (Remove in production) -->
<div class="demo-credentials">
    <h4><i class="fi fi-rr-info"></i> Demo Credentials</h4>
    <p>Use these credentials for testing:</p>
    <div class="credentials">
        <strong>Email:</strong> student@gsu.edu.ph<br>
        <strong>Password:</strong> student123
    </div>
</div>

<!-- Login Form -->
<form id="studentLoginForm" method="POST">
    <?php /* CSRF disabled globally - csrf_field() removed */ ?>
    
    <div class="form-group">
        <label for="email" class="form-label">
            <i class="fi fi-rr-envelope"></i>
            Student Email
        </label>
        <div class="form-input-icon">
            <i class="fi fi-rr-envelope"></i>
            <input 
                type="email" 
                id="email" 
                name="email" 
                class="form-input" 
                placeholder="Enter your student email"
                value="<?= old('email') ?>"
                required
                autocomplete="email"
            >
        </div>
        <?php if (isset($validation) && $validation->hasError('email')): ?>
            <div class="form-error"><?= $validation->getError('email') ?></div>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="password" class="form-label">
            <i class="fi fi-rr-lock"></i>
            Password
        </label>
        <div class="form-input-icon">
            <i class="fi fi-rr-lock"></i>
            <input 
                type="password" 
                id="password" 
                name="password" 
                class="form-input" 
                placeholder="Enter your password"
                required
                autocomplete="current-password"
            >
        </div>
        <?php if (isset($validation) && $validation->hasError('password')): ?>
            <div class="form-error"><?= $validation->getError('password') ?></div>
        <?php endif; ?>
        <div class="forgot-password">
            <a href="<?= dynamic_base_url('auth/student/forgot-password') ?>">Forgot your password?</a>
        </div>
    </div>

    <div class="form-group">
        <button type="submit" class="btn btn-primary btn-full">
            <i class="fi fi-rr-sign-in-alt"></i>
            Sign In
        </button>
    </div>
</form>

<div class="divider">
    <span>New student?</span>
</div>

<div class="form-group">
    <a href="<?= dynamic_base_url('auth/student/register') ?>" class="btn btn-secondary btn-full">
        <i class="fi fi-rr-user-plus"></i>
        Create Student Account
    </a>
</div>
<?= $this->endSection() ?>

<?= $this->section('footer') ?>
<div style="text-align: center;">
    <p style="margin: 0; font-size: 0.875rem; color: var(--color-text-muted);">
        Having trouble accessing your account?
    </p>
    <p style="margin: 0.5rem 0 0 0;">
        <a href="<?= dynamic_base_url('contact') ?>" style="color: var(--color-primary-600); text-decoration: none; font-weight: 500;">
            Contact Student Support
        </a>
    </p>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('studentLoginForm');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    
    // Email validation
    emailInput.addEventListener('blur', function() {
        const email = this.value.trim();
        if (email && !email.includes('@gsu.edu.ph')) {
            this.classList.add('error');
            showFieldError(this, 'Please use your GSU student email address');
        } else {
            this.classList.remove('error');
            hideFieldError(this);
        }
    });
    
    // Password strength indicator
    passwordInput.addEventListener('input', function() {
        const password = this.value;
        if (password.length > 0 && password.length < 6) {
            this.classList.add('error');
            showFieldError(this, 'Password must be at least 6 characters');
        } else {
            this.classList.remove('error');
            hideFieldError(this);
        }
    });
    
    // Form submission handling with AJAX
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const email = emailInput.value.trim();
        const password = passwordInput.value.trim();
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalBtnText = submitBtn.innerHTML;
        
        // Basic validation
        if (!email || !password) {
            showAlert('Please fill in all required fields', 'error');
            return;
        }
        
        if (!email.includes('@gsu.edu.ph')) {
            showAlert('Please use your official GSU student email address', 'error');
            emailInput.focus();
            return;
        }
        
        // Show loading state
        submitBtn.innerHTML = '<i class="fi fi-rr-spinner animate-spin"></i> Signing In...';
        submitBtn.disabled = true;
        
        try {
            // Create FormData with current base URL
            const formData = new FormData();
            formData.append('email', email);
            formData.append('password', password);
            // CSRF disabled globally - token removed
            
            // Use dynamic base URL for the request
            const currentHost = window.location.protocol + '//' + window.location.host;
            console.log('Making student login request to:', currentHost + '/auth/student/login');
            
            const response = await fetch(currentHost + '/auth/student/login', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            console.log('Student login response status:', response.status);
            
            // Get response text first to debug
            const responseText = await response.text();
            console.log('Student login raw response:', responseText.substring(0, 500));
            
            let data;
            try {
                data = JSON.parse(responseText);
            } catch (parseError) {
                console.error('Student login JSON parse error:', parseError);
                console.error('Full response text:', responseText);
                throw new Error('Server returned invalid JSON response');
            }
            
            if (data.success) {
                showAlert('Login successful! Redirecting to dashboard...', 'success');
                
                // Redirect using dynamic URL
                setTimeout(() => {
                    if (data.redirect) {
                        window.location.href = data.redirect;
                    } else {
                        window.location.href = currentHost + '/student/dashboard';
                    }
                }, 1500);
            } else {
                showAlert(data.message || 'Invalid credentials. Please try again.', 'error');
            }
        } catch (error) {
            console.error('Login error:', error);
            showAlert('Network error. Please check your connection and try again.', 'error');
        } finally {
            // Reset button state
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnText;
        }
    });
    
    // Demo credentials auto-fill
    document.addEventListener('click', function(e) {
        if (e.target.closest('.demo-credentials')) {
            emailInput.value = 'student@gsu.edu.ph';
            passwordInput.value = 'student123';
            emailInput.focus();
        }
    });
});

function showFieldError(field, message) {
    hideFieldError(field);
    const errorDiv = document.createElement('div');
    errorDiv.className = 'form-error';
    errorDiv.textContent = message;
    field.parentNode.insertBefore(errorDiv, field.nextSibling);
}

function hideFieldError(field) {
    const existingError = field.parentNode.querySelector('.form-error');
    if (existingError) {
        existingError.remove();
    }
}

function showAlert(message, type = 'info') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type === 'error' ? 'danger' : type}`;
    alertDiv.innerHTML = `
        <i class="fi fi-rr-${type === 'error' ? 'exclamation-triangle' : 'info'}"></i>
        <span>${message}</span>
    `;
    
    const form = document.getElementById('studentLoginForm');
    form.parentNode.insertBefore(alertDiv, form);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        alertDiv.style.opacity = '0';
        alertDiv.style.transform = 'translateY(-10px)';
        setTimeout(() => {
            alertDiv.remove();
        }, 300);
    }, 5000);
}
</script>
<?= $this->endSection() ?> 