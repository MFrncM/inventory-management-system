<?php
/**
 * Edit Profile Page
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
        $data = [
            'first_name' => trim($_POST['first_name'] ?? ''),
            'last_name' => trim($_POST['last_name'] ?? ''),
            'email' => filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL)
        ];
        
        // Validation
        $errors = [];
        
        if (empty($data['first_name']) || strlen($data['first_name']) < 2) {
            $errors[] = 'First name must be at least 2 characters long';
        }
        
        if (empty($data['last_name']) || strlen($data['last_name']) < 2) {
            $errors[] = 'Last name must be at least 2 characters long';
        }
        
        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please provide a valid email address';
        }
        
        // Check if email is already taken (by another user)
        if ($data['email'] !== $currentUser['email']) {
            try {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$data['email'], $currentUser['id']]);
                if ($stmt->rowCount() > 0) {
                    $errors[] = 'Email address is already in use by another account';
                }
            } catch (PDOException $e) {
                $errors[] = 'Database error occurred';
            }
        }
        
        if (empty($errors)) {
            // Update user profile
            try {
                $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$data['first_name'], $data['last_name'], $data['email'], $currentUser['id']]);
                
                // Update session data
                $_SESSION['user_email'] = $data['email'];
                $_SESSION['user_name'] = $data['first_name'] . ' ' . $data['last_name'];
                
                $message = 'Profile updated successfully!';
                $messageType = 'success';
                
                // Refresh current user data
                $currentUser = $user->getCurrentUser();
                
            } catch (PDOException $e) {
                $message = 'Failed to update profile. Please try again.';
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
    <title>Edit Profile - <?php echo APP_NAME; ?></title>
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="assets/css/corporate-auth.css">
    
    <!-- Security Headers -->
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta http-equiv="X-Frame-Options" content="DENY">
    <meta http-equiv="X-XSS-Protection" content="1; mode=block">
    <meta http-equiv="Referrer-Policy" content="strict-origin-when-cross-origin">
    
    <style>
        .profile-container {
            min-height: 100vh;
            background: var(--gray-50);
            padding: var(--spacing-8) var(--spacing-4);
        }
        
        .profile-content {
            max-width: 600px;
            margin: 0 auto;
        }
        
        .profile-card {
            background: var(--white);
            border-radius: var(--radius-xl);
            padding: var(--spacing-8);
            box-shadow: var(--shadow-md);
            border: 1px solid var(--gray-200);
        }
        
        .profile-header {
            text-align: center;
            margin-bottom: var(--spacing-8);
            padding-bottom: var(--spacing-6);
            border-bottom: 1px solid var(--gray-200);
        }
        
        .profile-avatar {
            width: 80px;
            height: 80px;
            margin: 0 auto var(--spacing-4);
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            border-radius: var(--radius-full);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: var(--font-size-2xl);
            font-weight: bold;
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
    </style>
</head>
<body class="authenticated">
    <div class="profile-container">
        <div class="profile-content">
            <!-- Breadcrumb -->
            <div class="breadcrumb">
                <a href="dashboard.php">← Back to Dashboard</a> / Edit Profile
            </div>
            
            <div class="profile-card fade-in">
                <!-- Header -->
                <div class="profile-header">
                    <div class="profile-avatar">
                        <?php echo strtoupper(substr($currentUser['first_name'], 0, 1) . substr($currentUser['last_name'], 0, 1)); ?>
                    </div>
                    <h1 style="font-size: var(--font-size-2xl); margin-bottom: var(--spacing-2); color: var(--gray-900);">
                        Edit Profile
                    </h1>
                    <p style="color: var(--gray-600);">
                        Update your personal information and account details
                    </p>
                </div>
                
                <!-- Success/Error Message -->
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?> fade-in">
                        <span><?php echo $messageType === 'success' ? '✓' : '⚠️'; ?></span>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Profile Form -->
                <form method="POST" novalidate>
                    <!-- CSRF Token -->
                    <input type="hidden" name="_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    
                    <!-- Name Fields Row -->
                    <div style="display: flex; gap: 1rem; margin-bottom: 1.5rem;">
                        <div class="form-group" style="flex: 1; margin-bottom: 0;">
                            <label for="first_name" class="form-label">First Name</label>
                            <input 
                                type="text" 
                                id="first_name" 
                                name="first_name" 
                                class="form-input" 
                                value="<?php echo htmlspecialchars($currentUser['first_name']); ?>"
                                required 
                                autocomplete="given-name"
                            >
                        </div>
                        
                        <div class="form-group" style="flex: 1; margin-bottom: 0;">
                            <label for="last_name" class="form-label">Last Name</label>
                            <input 
                                type="text" 
                                id="last_name" 
                                name="last_name" 
                                class="form-input" 
                                value="<?php echo htmlspecialchars($currentUser['last_name']); ?>"
                                required 
                                autocomplete="family-name"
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
                            value="<?php echo htmlspecialchars($currentUser['email']); ?>"
                            required 
                            autocomplete="email"
                        >
                        <div style="font-size: var(--font-size-xs); color: var(--gray-600); margin-top: var(--spacing-1);">
                            Note: Changing your email address may require re-verification
                        </div>
                    </div>
                    
                    <!-- Account Information (Read-only) -->
                    <div style="background: var(--gray-50); padding: var(--spacing-4); border-radius: var(--radius-lg); margin: var(--spacing-6) 0;">
                        <h3 style="margin-bottom: var(--spacing-3); color: var(--gray-700); font-size: var(--font-size-base);">
                            Account Information
                        </h3>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: var(--spacing-4); font-size: var(--font-size-sm);">
                            <div>
                                <strong style="color: var(--gray-700);">Member Since:</strong><br>
                                <span style="color: var(--gray-600);">
                                    <?php echo date('M j, Y', strtotime($currentUser['created_at'])); ?>
                                </span>
                            </div>
                            <div>
                                <strong style="color: var(--gray-700);">Last Login:</strong><br>
                                <span style="color: var(--gray-600);">
                                    <?php echo $currentUser['last_login'] ? date('M j, Y \a\t g:i A', strtotime($currentUser['last_login'])) : 'Never'; ?>
                                </span>
                            </div>
                            <div>
                                <strong style="color: var(--gray-700);">Account Status:</strong><br>
                                <span style="color: var(--success-color);">Active</span>
                            </div>
                            <div>
                                <strong style="color: var(--gray-700);">Email Status:</strong><br>
                                <span style="color: var(--success-color);">Verified</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Form Actions -->
                    <div style="display: flex; gap: var(--spacing-4); justify-content: flex-end; margin-top: var(--spacing-8);">
                        <a href="dashboard.php" class="btn btn-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            💾 Save Changes
                        </button>
                    </div>
                </form>
                
                <!-- Additional Actions -->
                <div style="margin-top: var(--spacing-8); padding-top: var(--spacing-6); border-top: 1px solid var(--gray-200);">
                    <h3 style="margin-bottom: var(--spacing-4); color: var(--gray-700);">
                        Additional Actions
                    </h3>
                    <div style="display: flex; gap: var(--spacing-4); flex-wrap: wrap;">
                        <a href="change-password.php" class="btn btn-secondary">
                            🔐 Change Password
                        </a>
                        <a href="account-activity.php" class="btn btn-secondary">
                            📊 View Activity
                        </a>
                        <a href="download-data.php" class="btn btn-secondary">
                            💾 Download Data
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script src="assets/js/auth.js"></script>
    
    <script>
        // Add form validation
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            const inputs = form.querySelectorAll('input[required]');
            
            inputs.forEach(input => {
                input.addEventListener('blur', function() {
                    if (this.value.trim().length < 2 && this.type !== 'email') {
                        this.style.borderColor = 'var(--error-color)';
                    } else if (this.type === 'email' && !this.value.includes('@')) {
                        this.style.borderColor = 'var(--error-color)';
                    } else {
                        this.style.borderColor = 'var(--success-color)';
                    }
                });
            });
        });
    </script>
</body>
</html>