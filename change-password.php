<?php
/**
 * Change Password Page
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

// Check if user is logged in
if (!$user->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Get current user data
$currentUser = $user->getCurrentUser();

if (!$currentUser) {
    $user->logout();
    header('Location: login.php');
    exit;
}

// Generate CSRF token
$csrfToken = $user->generateCSRFToken();

$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($user->verifyCSRFToken($_POST['_token'] ?? '')) {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Validation
        $errors = [];
        
        // Verify current password (skip check when allowed)
        if (!defined('ALLOW_PASSWORD_CHANGE_WITHOUT_CURRENT') || !ALLOW_PASSWORD_CHANGE_WITHOUT_CURRENT) {
            if (empty($currentPassword)) {
                $errors[] = 'Current password is required';
            } else {
                // Check current password
                try {
                    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
                    $stmt->execute([$currentUser['id']]);
                    $userData = $stmt->fetch();
                    
                    if (!$userData || !password_verify($currentPassword, $userData['password'])) {
                        $errors[] = 'Current password is incorrect';
                    }
                } catch (PDOException $e) {
                    $errors[] = 'Database error occurred';
                }
            }
        }
        
        // Validate new password
        if (empty($newPassword)) {
            $errors[] = 'New password is required';
        } elseif (strlen($newPassword) < PASSWORD_MIN_LENGTH) {
            $errors[] = 'New password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long';
        } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]/', $newPassword)) {
            $errors[] = 'New password must contain uppercase, lowercase, number, and special character';
        }
        
        // Check password confirmation
        if ($newPassword !== $confirmPassword) {
            $errors[] = 'New passwords do not match';
        }
        
        // Check if new password is same as current
        if (!empty($currentPassword) && $currentPassword === $newPassword) {
            $errors[] = 'New password must be different from current password';
        }
        
            if (empty($errors)) {
                // Update password using User API (handles hashing and compatibility)
                $update = $user->updatePassword($currentUser['id'], $newPassword);
                if ($update['success']) {
                    try {
                        // Log the password change
                        $logStmt = $pdo->prepare("INSERT INTO login_attempts (email, ip_address, user_agent, success, attempted_at) VALUES (?, ?, ?, ?, NOW())");
                        $logStmt->execute([
                            $currentUser['email'],
                            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                            $_SERVER['HTTP_USER_AGENT'] ?? '',
                            true
                        ]);
                    } catch (PDOException $e) {
                        // non-fatal
                        error_log("Password change log error: " . $e->getMessage());
                    }

                    $message = 'Password changed successfully! For security, please log in again with your new password.';
                    $messageType = 'success';
                } else {
                    $message = $update['message'];
                    $messageType = 'error';
                }
            } else {
                $message = implode(', ', $errors);
                $messageType = 'error';
            }
    } else {
        $message = 'Invalid security token';
        $messageType = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - <?php echo APP_NAME; ?></title>
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="assets/css/corporate-auth.css">
    
    <!-- Security Headers -->
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta http-equiv="X-Frame-Options" content="DENY">
    <meta http-equiv="X-XSS-Protection" content="1; mode=block">
    <meta http-equiv="Referrer-Policy" content="strict-origin-when-cross-origin">
    
    <style>
        .password-container {
            min-height: 100vh;
            background: var(--gray-50);
            padding: var(--spacing-8) var(--spacing-4);
        }
        
        .password-content {
            max-width: 500px;
            margin: 0 auto;
        }
        
        .password-card {
            background: var(--white);
            border-radius: var(--radius-xl);
            padding: var(--spacing-8);
            box-shadow: var(--shadow-md);
            border: 1px solid var(--gray-200);
        }
        
        .password-header {
            text-align: center;
            margin-bottom: var(--spacing-8);
            padding-bottom: var(--spacing-6);
            border-bottom: 1px solid var(--gray-200);
        }
        
        .password-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto var(--spacing-4);
            background: linear-gradient(135deg, var(--warning-color), #f59e0b);
            border-radius: var(--radius-full);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: var(--font-size-2xl);
        }
        
        .breadcrumb {
            margin-bottom: var(--spacing-6);
            color: var(--gray-600);
            font-size: var(--font-size-sm);
        }
        
        .breadcrumb a {
            color: var(--primary-color);
            text-decoration: none;
        }
        
        .breadcrumb a:hover {
            text-decoration: underline;
        }
        
        .security-tips {
            background: var(--info-light);
            border: 1px solid var(--info-border);
            border-radius: var(--radius-lg);
            padding: var(--spacing-4);
            margin: var(--spacing-6) 0;
        }
        
        .security-tips h4 {
            color: var(--info-color);
            margin-bottom: var(--spacing-2);
            font-size: var(--font-size-sm);
        }
        
        .security-tips ul {
            margin: 0;
            padding-left: var(--spacing-4);
            font-size: var(--font-size-xs);
            color: var(--gray-700);
        }
        
        .security-tips li {
            margin-bottom: var(--spacing-1);
        }
    </style>
</head>
<body class="authenticated">
    <div class="password-container">
        <div class="password-content">
            <!-- Breadcrumb -->
            <div class="breadcrumb">
                <a href="dashboard.php">← Back to Dashboard</a> / Change Password
            </div>
            
            <div class="password-card fade-in">
                <!-- Header -->
                <div class="password-header">
                    <div class="password-icon">
                        🔐
                    </div>
                    <h1 style="font-size: var(--font-size-2xl); margin-bottom: var(--spacing-2); color: var(--gray-900);">
                        Change Password
                    </h1>
                    <p style="color: var(--gray-600);">
                        Update your account password for better security
                    </p>
                </div>
                
                <!-- Success/Error Message -->
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?> fade-in">
                        <span><?php echo $messageType === 'success' ? '✓' : '⚠️'; ?></span>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Password Change Form -->
                <form method="POST" novalidate id="changePasswordForm">
                    <!-- CSRF Token -->
                    <input type="hidden" name="_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    
                    <!-- Current Password -->
                    <div class="form-group">
                        <label for="current_password" class="form-label">Current Password</label>
                        <div style="position: relative;">
                            <input 
                                type="password" 
                                id="current_password" 
                                name="current_password" 
                                class="form-input" 
                                placeholder="<?php echo (defined('ALLOW_PASSWORD_CHANGE_WITHOUT_CURRENT') && ALLOW_PASSWORD_CHANGE_WITHOUT_CURRENT) ? 'Disabled in debug mode' : 'Enter your current password'; ?>"
                                <?php echo (defined('ALLOW_PASSWORD_CHANGE_WITHOUT_CURRENT') && ALLOW_PASSWORD_CHANGE_WITHOUT_CURRENT) ? '' : 'required'; ?>
                                autocomplete="current-password"
                                style="padding-right: 45px;"
                            >
                            <button 
                                type="button" 
                                class="password-toggle" 
                                data-target="current_password"
                                style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; font-size: 18px;"
                                title="Show password"
                            >👁️</button>
                        </div>
                    </div>
                    
                    <!-- New Password -->
                    <div class="form-group">
                        <label for="new_password" class="form-label">New Password</label>
                        <div style="position: relative;">
                            <input 
                                type="password" 
                                id="new_password" 
                                name="new_password" 
                                class="form-input" 
                                placeholder="Enter your new password"
                                required 
                                autocomplete="new-password"
                                style="padding-right: 45px;"
                            >
                            <button 
                                type="button" 
                                class="password-toggle" 
                                data-target="new_password"
                                style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; font-size: 18px;"
                                title="Show password"
                            >👁️</button>
                        </div>
                        <!-- Password Strength Indicator -->
                        <div id="password-strength" class="password-strength" style="display: none;">
                            Password strength will appear here
                        </div>
                    </div>
                    
                    <!-- Confirm New Password -->
                    <div class="form-group">
                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                        <div style="position: relative;">
                            <input 
                                type="password" 
                                id="confirm_password" 
                                name="confirm_password" 
                                class="form-input" 
                                placeholder="Confirm your new password"
                                required 
                                autocomplete="new-password"
                                style="padding-right: 45px;"
                            >
                            <button 
                                type="button" 
                                class="password-toggle" 
                                data-target="confirm_password"
                                style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; font-size: 18px;"
                                title="Show password"
                            >👁️</button>
                        </div>
                    </div>
                    
                    <!-- Security Tips -->
                    <div class="security-tips">
                        <h4>🛡️ Password Security Tips</h4>
                        <ul>
                            <li>Use at least <?php echo PASSWORD_MIN_LENGTH; ?> characters</li>
                            <li>Include uppercase and lowercase letters</li>
                            <li>Add numbers and special characters (@$!%*?&)</li>
                            <li>Avoid using personal information</li>
                            <li>Don't reuse passwords from other accounts</li>
                        </ul>
                    </div>
                    
                    <!-- Form Actions -->
                    <div style="display: flex; gap: var(--spacing-4); justify-content: flex-end; margin-top: var(--spacing-8);">
                        <a href="dashboard.php" class="btn btn-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            🔐 Change Password
                        </button>
                    </div>
                </form>
                
                <!-- Security Information -->
                <div style="margin-top: var(--spacing-8); padding-top: var(--spacing-6); border-top: 1px solid var(--gray-200); font-size: var(--font-size-xs); color: var(--gray-600);">
                    <h4 style="color: var(--gray-700); margin-bottom: var(--spacing-2);">🔒 Security Notice</h4>
                    <p>After changing your password, you may need to log in again on other devices. This is normal security behavior to protect your account.</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script src="assets/js/auth.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const newPasswordField = document.getElementById('new_password');
            const confirmPasswordField = document.getElementById('confirm_password');
            const form = document.getElementById('changePasswordForm');
            const ALLOW_NO_CURRENT = <?php echo (defined('ALLOW_PASSWORD_CHANGE_WITHOUT_CURRENT') && ALLOW_PASSWORD_CHANGE_WITHOUT_CURRENT) ? 'true' : 'false'; ?>;
            
            // Password strength checking
            if (newPasswordField && window.authSystem) {
                newPasswordField.addEventListener('input', function() {
                    window.authSystem.checkPasswordStrength(this.value);
                    
                    // Also check confirm password if it has a value
                    if (confirmPasswordField.value) {
                        validatePasswordMatch();
                    }
                });
            }
            
            // Confirm password validation
            if (confirmPasswordField && window.authSystem) {
                confirmPasswordField.addEventListener('input', validatePasswordMatch);
            }
            
            function validatePasswordMatch() {
                const newPassword = newPasswordField.value;
                const confirmPassword = confirmPasswordField.value;
                
                // Clear previous validation
                window.authSystem.clearFieldErrors(confirmPasswordField);
                
                if (confirmPassword && newPassword !== confirmPassword) {
                    window.authSystem.showFieldError(confirmPasswordField, 'Passwords do not match');
                } else if (confirmPassword) {
                    window.authSystem.showFieldSuccess(confirmPasswordField);
                }
            }
            
            // Form submission validation
            form.addEventListener('submit', function(e) {
                const newPassword = newPasswordField.value;
                const confirmPassword = confirmPasswordField.value;
                const currentPassword = document.getElementById('current_password').value;
                
                if (!ALLOW_NO_CURRENT && !currentPassword) {
                    e.preventDefault();
                    window.authSystem.showFieldError(document.getElementById('current_password'), 'Current password is required');
                    return false;
                }
                
                if (newPassword.length < <?php echo PASSWORD_MIN_LENGTH; ?>) {
                    e.preventDefault();
                    window.authSystem.showFieldError(newPasswordField, 'New password must be at least <?php echo PASSWORD_MIN_LENGTH; ?> characters long');
                    return false;
                }
                
                if (newPassword !== confirmPassword) {
                    e.preventDefault();
                    window.authSystem.showFieldError(confirmPasswordField, 'Passwords do not match');
                    return false;
                }
                
                if (currentPassword === newPassword) {
                    e.preventDefault();
                    window.authSystem.showFieldError(newPasswordField, 'New password must be different from current password');
                    return false;
                }
            });
            
            // Add password generator button
            setTimeout(() => {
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
                        newPasswordField.value = newPassword;
                        confirmPasswordField.value = newPassword;
                        
                        // Trigger validations
                        newPasswordField.dispatchEvent(new Event('input'));
                        confirmPasswordField.dispatchEvent(new Event('input'));
                        
                        // Show passwords temporarily
                        newPasswordField.type = 'text';
                        confirmPasswordField.type = 'text';
                        setTimeout(() => {
                            newPasswordField.type = 'password';
                            confirmPasswordField.type = 'password';
                        }, 5000);
                    }
                };
                
                newPasswordField.parentNode.appendChild(generateBtn);
            }, 500);
        });
    </script>
</body>
</html>