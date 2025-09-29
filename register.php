<?php
/**
 * Registration Page
 * Corporate Authentication System
 * 
 * @author Your Company
 * @version 1.0.0
 */

// Initialize application
require_once 'config/config.php';
require_once 'classes/User.php';

// Initialize User class
$user = new User($pdo);

// Redirect if already logged in
if ($user->isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

// Generate CSRF token
$csrfToken = $user->generateCSRFToken();

// Handle non-AJAX form submission (fallback)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    $data = [
        'first_name' => trim($_POST['first_name'] ?? ''),
        'last_name' => trim($_POST['last_name'] ?? ''),
        'email' => filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL),
        'password' => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? ''
    ];
    
    if ($user->verifyCSRFToken($_POST['_token'] ?? '')) {
        $registerResult = $user->register($data);
        
        if ($registerResult['success']) {
            $successMessage = $registerResult['message'];
        } else {
            $errorMessage = $registerResult['message'];
        }
    } else {
        $errorMessage = 'Invalid security token';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?php echo APP_NAME; ?></title>
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="assets/css/corporate-auth.css">
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="Create your account for <?php echo APP_NAME; ?> - Corporate Authentication System">
    <meta name="robots" content="noindex, nofollow">
    
    <!-- Security Headers -->
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta http-equiv="X-Frame-Options" content="DENY">
    <meta http-equiv="X-XSS-Protection" content="1; mode=block">
    <meta http-equiv="Referrer-Policy" content="strict-origin-when-cross-origin">
    
    <!-- Preload critical assets -->
    <link rel="preload" href="assets/css/corporate-auth.css" as="style">
    <link rel="preload" href="assets/js/auth.js" as="script">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-card fade-in" style="max-width: 450px;">
            <!-- Header -->
            <div class="auth-header">
                <div class="auth-logo">
                    🏢
                </div>
                <h1 class="auth-title">Create Account</h1>
                <p class="auth-subtitle">Join us today and get started</p>
            </div>
            
            <!-- Success Message (fallback for non-AJAX) -->
            <?php if (isset($successMessage)): ?>
                <div class="alert alert-success">
                    <span>✓</span> <?php echo htmlspecialchars($successMessage); ?>
                    <br><br>
                    <a href="login.php" class="text-primary font-semibold">Click here to login</a>
                </div>
            <?php endif; ?>
            
            <!-- Error Message (fallback for non-AJAX) -->
            <?php if (isset($errorMessage)): ?>
                <div class="alert alert-error">
                    <span>⚠️</span> <?php echo htmlspecialchars($errorMessage); ?>
                </div>
            <?php endif; ?>
            
            <!-- Registration Form -->
            <form id="registerForm" method="POST" novalidate>
                <!-- CSRF Token -->
                <input type="hidden" name="_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                
                <!-- Name Fields Row -->
                <div style="display: flex; gap: 1rem; margin-bottom: 1.5rem;">
                    <!-- First Name Field -->
                    <div class="form-group" style="flex: 1; margin-bottom: 0;">
                        <label for="first_name" class="form-label">First Name</label>
                        <input 
                            type="text" 
                            id="first_name" 
                            name="first_name" 
                            class="form-input" 
                            placeholder="First name"
                            value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>"
                            required 
                            autocomplete="given-name"
                            aria-describedby="first-name-error"
                        >
                    </div>
                    
                    <!-- Last Name Field -->
                    <div class="form-group" style="flex: 1; margin-bottom: 0;">
                        <label for="last_name" class="form-label">Last Name</label>
                        <input 
                            type="text" 
                            id="last_name" 
                            name="last_name" 
                            class="form-input" 
                            placeholder="Last name"
                            value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>"
                            required 
                            autocomplete="family-name"
                            aria-describedby="last-name-error"
                        >
                    </div>
                </div>
                
                <!-- Email Field -->
                <div class="form-group">
                    <label for="email" class="form-label">Email Address</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        class="form-input" 
                        placeholder="Enter your email address"
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                        required 
                        autocomplete="email"
                        aria-describedby="email-error"
                    >
                </div>
                
                <!-- Password Field -->
                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <div style="position: relative;">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-input" 
                            placeholder="Create a strong password"
                            required 
                            autocomplete="new-password"
                            aria-describedby="password-error password-strength"
                            style="padding-right: 45px;"
                        >
                        <button 
                            type="button" 
                            class="password-toggle" 
                            data-target="password"
                            style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; font-size: 18px;"
                            title="Show password"
                            aria-label="Toggle password visibility"
                        >👁️</button>
                    </div>
                    <!-- Password Strength Indicator -->
                    <div id="password-strength" class="password-strength" style="display: none;">
                        Password strength will appear here
                    </div>
                </div>
                
                <!-- Confirm Password Field -->
                <div class="form-group">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <div style="position: relative;">
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            class="form-input" 
                            placeholder="Confirm your password"
                            required 
                            autocomplete="new-password"
                            aria-describedby="confirm-password-error"
                            style="padding-right: 45px;"
                        >
                        <button 
                            type="button" 
                            class="password-toggle" 
                            data-target="confirm_password"
                            style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; font-size: 18px;"
                            title="Show password"
                            aria-label="Toggle password visibility"
                        >👁️</button>
                    </div>
                </div>
                
                <!-- Terms and Conditions -->
                <div class="form-check mb-6">
                    <input 
                        type="checkbox" 
                        id="terms" 
                        name="terms" 
                        class="form-check-input"
                        required
                        <?php echo (isset($_POST['terms']) ? 'checked' : ''); ?>
                    >
                    <label for="terms" class="form-check-label">
                        I agree to the 
                        <a href="#" class="text-primary" onclick="showTerms(); return false;">Terms of Service</a> 
                        and 
                        <a href="#" class="text-primary" onclick="showPrivacy(); return false;">Privacy Policy</a>
                    </label>
                </div>
                
                <!-- Password Requirements Notice -->
                <div class="alert alert-info mb-6" style="font-size: 0.75rem;">
                    <span>ℹ️</span>
                    Password must contain:
                    <ul style="margin: 0.5rem 0 0 1.5rem; padding: 0;">
                        <li>At least 8 characters</li>
                        <li>One uppercase letter (A-Z)</li>
                        <li>One lowercase letter (a-z)</li>
                        <li>One number (0-9)</li>
                        <li>One special character (@$!%*?&)</li>
                    </ul>
                </div>
                
                <!-- Submit Button -->
                <button type="submit" class="btn btn-primary btn-full">
                    Create Account
                </button>
            </form>
            
            <!-- Login Link -->
            <div class="text-center mt-6">
                <p class="text-gray-600 text-sm">
                    Already have an account? 
                    <a href="login.php" class="text-primary font-semibold">
                        Sign in here
                    </a>
                </p>
            </div>
            
            <!-- Security Notice -->
            <div class="text-center mt-8">
                <p class="text-xs text-gray-500">
                    🔒 Your information is secure and encrypted
                </p>
            </div>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script src="assets/js/auth.js"></script>
    
    <!-- Additional Scripts for Registration Page -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Focus on first name field
            const firstNameField = document.getElementById('first_name');
            if (firstNameField && !firstNameField.value) {
                firstNameField.focus();
            }
            
            // Auto-generate password suggestion
            const addPasswordGenerator = () => {
                const passwordField = document.getElementById('password');
                const generateBtn = document.createElement('button');
                generateBtn.type = 'button';
                generateBtn.className = 'text-primary text-xs cursor-pointer';
                generateBtn.style.background = 'none';
                generateBtn.style.border = 'none';
                generateBtn.style.padding = '0';
                generateBtn.style.marginTop = '0.25rem';
                generateBtn.textContent = '🎲 Generate secure password';
                generateBtn.onclick = () => {
                    if (typeof AuthUtils !== 'undefined') {
                        const newPassword = AuthUtils.generatePassword(12);
                        passwordField.value = newPassword;
                        document.getElementById('confirm_password').value = newPassword;
                        
                        // Trigger password strength check
                        passwordField.dispatchEvent(new Event('input'));
                        
                        // Show password temporarily
                        passwordField.type = 'text';
                        setTimeout(() => {
                            passwordField.type = 'password';
                        }, 3000);
                    }
                };
                
                passwordField.parentNode.appendChild(generateBtn);
            };
            
            setTimeout(addPasswordGenerator, 500);
        });
        
        // Terms and Privacy modals (simple implementation)
        function showTerms() {
            alert('Terms of Service\\n\\nThis is a demo application. In production, you would show your actual terms of service here.');
        }
        
        function showPrivacy() {
            alert('Privacy Policy\\n\\nThis is a demo application. In production, you would show your actual privacy policy here.');
        }
        
        // Real-time email availability check (optional enhancement)
        let emailCheckTimeout;
        document.getElementById('email').addEventListener('input', function(e) {
            clearTimeout(emailCheckTimeout);
            const email = e.target.value.trim();
            
            if (email && email.includes('@')) {
                emailCheckTimeout = setTimeout(async () => {
                    try {
                        const response = await fetch('ajax/check-email.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: 'email=' + encodeURIComponent(email)
                        });
                        const result = await response.json();
                        
                        if (!result.available) {
                            window.authSystem.showFieldError(e.target, 'Email address is already registered');
                        }
                    } catch (error) {
                        // Silently fail - don't interrupt user experience
                        console.log('Email check failed:', error);
                    }
                }, 1000);
            }
        });
    </script>
</body>
</html>