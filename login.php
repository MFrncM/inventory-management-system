<?php
/**
 * Login Page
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
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']) ? true : false;
    
    if ($user->verifyCSRFToken($_POST['_token'] ?? '')) {
        $loginResult = $user->login($email, $password, $remember);
        
        if ($loginResult['success']) {
            // Redirect to dashboard
            header('Location: dashboard.php');
            exit;
        } else {
            $errorMessage = $loginResult['message'];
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
    <title>Login - <?php echo APP_NAME; ?></title>
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="assets/css/corporate-auth.css">
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="Secure login to <?php echo APP_NAME; ?> - Corporate Authentication System">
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
        <div class="auth-card fade-in">
            <!-- Header -->
            <div class="auth-header">
                <div class="auth-logo">
                    🏢
                </div>
                <h1 class="auth-title">Welcome Back</h1>
                <p class="auth-subtitle">Sign in to your account to continue</p>
            </div>
            
            <!-- Error Message (fallback for non-AJAX) -->
            <?php if (isset($errorMessage)): ?>
                <div class="alert alert-error">
                    <span>⚠️</span> <?php echo htmlspecialchars($errorMessage); ?>
                </div>
            <?php endif; ?>
            
            <!-- Login Form -->
            <form id="loginForm" method="POST" novalidate>
                <!-- CSRF Token -->
                <input type="hidden" name="_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                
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
                            placeholder="Enter your password"
                            required 
                            autocomplete="current-password"
                            aria-describedby="password-error"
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
                </div>
                
                <!-- Remember Me & Forgot Password -->
                <div class="flex justify-between items-center mb-6">
                    <div class="form-check">
                        <input 
                            type="checkbox" 
                            id="remember" 
                            name="remember" 
                            class="form-check-input"
                            <?php echo (isset($_POST['remember']) ? 'checked' : ''); ?>
                        >
                        <label for="remember" class="form-check-label">Remember me</label>
                    </div>
                    
                    <a href="forgot-password.php" class="text-primary text-sm">
                        Forgot password?
                    </a>
                </div>
                
                <!-- Submit Button -->
                <button type="submit" class="btn btn-primary btn-full">
                    Sign In
                </button>
            </form>
            
            <!-- Register Link -->
            <div class="text-center mt-6">
                <p class="text-gray-600 text-sm">
                    Don't have an account? 
                    <a href="register.php" class="text-primary font-semibold">
                        Create one here
                    </a>
                </p>
            </div>
            
            <!-- Security Notice -->
            <div class="text-center mt-8">
                <p class="text-xs text-gray-500">
                    🔒 Your connection is secure and encrypted
                </p>
            </div>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script src="assets/js/auth.js"></script>
    
    <!-- Additional Scripts for Login Page -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Focus on email field
            const emailField = document.getElementById('email');
            if (emailField && !emailField.value) {
                emailField.focus();
            }
            
            // Handle Enter key in password field
            const passwordField = document.getElementById('password');
            if (passwordField) {
                passwordField.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        document.getElementById('loginForm').dispatchEvent(new Event('submit'));
                    }
                });
            }
            
            // Auto-fill demo credentials (remove in production)
            <?php if (APP_DEBUG): ?>
            const addDemoButton = () => {
                const demoBtn = document.createElement('button');
                demoBtn.type = 'button';
                demoBtn.className = 'btn btn-secondary btn-full mt-4';
                demoBtn.textContent = '🔧 Use Demo Credentials (Admin)';
                demoBtn.style.fontSize = '0.875rem';
                demoBtn.onclick = () => {
                    document.getElementById('email').value = 'admin@yourcompany.com';
                    document.getElementById('password').value = 'Admin123!';
                };
                
                const form = document.getElementById('loginForm');
                form.parentNode.insertBefore(demoBtn, form.nextSibling);
            };
            
            // Add demo button after a short delay
            setTimeout(addDemoButton, 1000);
            <?php endif; ?>
        });
    </script>
</body>
</html>