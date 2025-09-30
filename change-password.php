<?php
/**
 * Change Password Page
 * Inventory System
 * 
 * @author Inventory System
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
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="assets/css/inventory-professional.css">
    
    <!-- Security Headers -->
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta http-equiv="X-Frame-Options" content="DENY">
    <meta http-equiv="X-XSS-Protection" content="1; mode=block">
    <meta http-equiv="Referrer-Policy" content="strict-origin-when-cross-origin">
</head>
<body class="inventory-dashboard">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg inventory-nav">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-boxes me-2"></i>Inventory System
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="products.php">
                            <i class="fas fa-box me-1"></i>Products
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="categories.php">
                            <i class="fas fa-tags me-1"></i>Categories
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="suppliers.php">
                            <i class="fas fa-truck me-1"></i>Suppliers
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
                            <div class="user-avatar me-2" style="width: 32px; height: 32px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-user" style="font-size: 14px;"></i>
                            </div>
                            <span><?php echo htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']); ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li class="dropdown-header">
                                <div class="fw-bold"><?php echo htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($currentUser['email']); ?></small>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="edit-profile.php"><i class="fas fa-user-edit me-2"></i>Edit Profile</a></li>
                            <li><a class="dropdown-item active" href="change-password.php"><i class="fas fa-key me-2"></i>Change Password</a></li>
                            <li><a class="dropdown-item" href="account-activity.php"><i class="fas fa-history me-2"></i>Account Activity</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="page-title">Change Password</h1>
                    <p class="page-subtitle">Update your account password for better security</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="security-icon" style="width: 80px; height: 80px; background: linear-gradient(135deg, var(--warning), #f59e0b); border-radius: var(--radius-xl); display: inline-flex; align-items: center; justify-content: center; color: var(--white); font-size: 1.5rem; font-weight: 700; box-shadow: var(--shadow-lg);">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container mt-4">
        <!-- Success/Error Message -->
        <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
            <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
            <?php echo htmlspecialchars($message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card fade-in">
                    <div class="card-header">
                        <h2><i class="fas fa-key me-2"></i>Update Password</h2>
                    </div>
                    <div class="card-content">
                        <form method="POST" id="passwordForm">
                            <input type="hidden" name="_token" value="<?php echo $csrfToken; ?>">
                            
                            <?php if (!defined('ALLOW_PASSWORD_CHANGE_WITHOUT_CURRENT') || !ALLOW_PASSWORD_CHANGE_WITHOUT_CURRENT): ?>
                            <div class="form-group">
                                <label for="current_password" class="form-label">Current Password *</label>
                                <div class="input-group">
                                    <input 
                                        type="password" 
                                        id="current_password" 
                                        name="current_password" 
                                        class="form-control" 
                                        placeholder="Enter your current password"
                                        required
                                    >
                                    <button 
                                        type="button" 
                                        class="btn btn-outline-secondary password-toggle" 
                                        data-target="current_password"
                                        title="Show password"
                                    >
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="form-group">
                                <label for="new_password" class="form-label">New Password *</label>
                                <div class="input-group">
                                    <input 
                                        type="password" 
                                        id="new_password" 
                                        name="new_password" 
                                        class="form-control" 
                                        placeholder="Enter your new password"
                                        required
                                    >
                                    <button 
                                        type="button" 
                                        class="btn btn-outline-secondary password-toggle" 
                                        data-target="new_password"
                                        title="Show password"
                                    >
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button 
                                        type="button" 
                                        class="btn btn-outline-primary" 
                                        onclick="generateSecurePassword()"
                                        title="Generate secure password"
                                    >
                                        <i class="fas fa-magic"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password" class="form-label">Confirm New Password *</label>
                                <div class="input-group">
                                    <input 
                                        type="password" 
                                        id="confirm_password" 
                                        name="confirm_password" 
                                        class="form-control" 
                                        placeholder="Confirm your new password"
                                        required
                                    >
                                    <button 
                                        type="button" 
                                        class="btn btn-outline-secondary password-toggle" 
                                        data-target="confirm_password"
                                        title="Show password"
                                    >
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Submit Buttons -->
                            <div class="d-flex justify-content-end gap-3 mt-4">
                                <a href="dashboard.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Cancel
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-shield-check me-2"></i>Change Password
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Security Tips Card -->
                <div class="card slide-up mt-4">
                    <div class="card-header">
                        <h2><i class="fas fa-shield-alt me-2 text-info"></i>Password Security Tips</h2>
                    </div>
                    <div class="card-content">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="text-success mb-2"><i class="fas fa-check-circle me-1"></i>Strong Password Requirements</h6>
                                <ul class="list-unstyled small text-muted">
                                    <li><i class="fas fa-check text-success me-2"></i>Use at least 8 characters</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Include uppercase and lowercase letters</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Add numbers and special characters (@$!%*?&)</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Avoid using personal information</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Don't reuse passwords from other accounts</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <div class="alert alert-warning">
                                    <h6><i class="fas fa-exclamation-triangle me-1"></i>Security Notice</h6>
                                    <p class="mb-0 small">After changing your password, you may need to log in again on other devices. This is normal security behavior to protect your account.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    
    <script>
        // Password toggle functionality
        document.querySelectorAll('.password-toggle').forEach(button => {
            button.addEventListener('click', function() {
                const targetId = this.dataset.target;
                const targetInput = document.getElementById(targetId);
                const icon = this.querySelector('i');
                
                if (targetInput.type === 'password') {
                    targetInput.type = 'text';
                    icon.className = 'fas fa-eye-slash';
                    this.title = 'Hide password';
                } else {
                    targetInput.type = 'password';
                    icon.className = 'fas fa-eye';
                    this.title = 'Show password';
                }
            });
        });
        
        // Generate secure password
        function generateSecurePassword() {
            const length = 12;
            const uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
            const lowercase = 'abcdefghijklmnopqrstuvwxyz';
            const numbers = '0123456789';
            const symbols = '@$!%*?&';
            
            let password = '';
            
            // Ensure at least one character from each category
            password += uppercase[Math.floor(Math.random() * uppercase.length)];
            password += lowercase[Math.floor(Math.random() * lowercase.length)];
            password += numbers[Math.floor(Math.random() * numbers.length)];
            password += symbols[Math.floor(Math.random() * symbols.length)];
            
            // Fill the rest randomly
            const allChars = uppercase + lowercase + numbers + symbols;
            for (let i = password.length; i < length; i++) {
                password += allChars[Math.floor(Math.random() * allChars.length)];
            }
            
            // Shuffle the password
            password = password.split('').sort(() => 0.5 - Math.random()).join('');
            
            // Set the generated password
            const newPasswordInput = document.getElementById('new_password');
            const confirmPasswordInput = document.getElementById('confirm_password');
            
            newPasswordInput.value = password;
            confirmPasswordInput.value = password;
            
            // Show the password temporarily
            newPasswordInput.type = 'text';
            confirmPasswordInput.type = 'text';
            
            // Update toggle buttons
            document.querySelectorAll('.password-toggle').forEach(btn => {
                const icon = btn.querySelector('i');
                icon.className = 'fas fa-eye-slash';
                btn.title = 'Hide password';
            });
            
            // Hide after 3 seconds
            setTimeout(() => {
                newPasswordInput.type = 'password';
                confirmPasswordInput.type = 'password';
                document.querySelectorAll('.password-toggle').forEach(btn => {
                    const icon = btn.querySelector('i');
                    icon.className = 'fas fa-eye';
                    btn.title = 'Show password';
                });
            }, 3000);
            
            alert('Secure password generated and filled in both fields!');
        }
        
        // Password validation
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('New passwords do not match!');
                return false;
            }
            
            if (newPassword.length < 8) {
                e.preventDefault();
                alert('Password must be at least 8 characters long!');
                return false;
            }
            
            // Basic password strength check
            const hasUpper = /[A-Z]/.test(newPassword);
            const hasLower = /[a-z]/.test(newPassword);
            const hasNumber = /\d/.test(newPassword);
            const hasSpecial = /[@$!%*?&]/.test(newPassword);
            
            if (!hasUpper || !hasLower || !hasNumber || !hasSpecial) {
                const confirm = window.confirm('Your password is weak. It should contain uppercase, lowercase, numbers, and special characters. Continue anyway?');
                if (!confirm) {
                    e.preventDefault();
                    return false;
                }
            }
        });
        
        // Auto-focus first input
        document.addEventListener('DOMContentLoaded', function() {
            const firstInput = document.querySelector('input[type="password"]');
            if (firstInput) {
                firstInput.focus();
            }
            
            // Setup navigation not ready notifications
            const notReadyLinks = ['categories.php', 'suppliers.php', 'reports.php'];
            notReadyLinks.forEach(link => {
                const elements = document.querySelectorAll(`a[href="${link}"]`);
                elements.forEach(el => {
                    el.addEventListener('click', function(e) {
                        e.preventDefault();
                        alert('This feature is not yet available.');
                    });
                });
            });
        });
    </script>
</body>
</html>