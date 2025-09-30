<?php
/**
 * Edit Profile Page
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
                            <li><a class="dropdown-item active" href="edit-profile.php"><i class="fas fa-user-edit me-2"></i>Edit Profile</a></li>
                            <li><a class="dropdown-item" href="change-password.php"><i class="fas fa-key me-2"></i>Change Password</a></li>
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
                    <h1 class="page-title">Edit Profile</h1>
                    <p class="page-subtitle">Update your personal information and account details</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="profile-avatar-large" style="width: 80px; height: 80px; background: linear-gradient(135deg, var(--primary), var(--secondary)); border-radius: var(--radius-xl); display: inline-flex; align-items: center; justify-content: center; color: var(--white); font-size: 1.5rem; font-weight: 700; box-shadow: var(--shadow-lg);">
                        <?php echo strtoupper(substr($currentUser['first_name'], 0, 1) . substr($currentUser['last_name'], 0, 1)); ?>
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
        
        <div class="row">
            <!-- Profile Form -->
            <div class="col-lg-8">
                <div class="card fade-in">
                    <div class="card-header">
                        <h2><i class="fas fa-user-edit me-2"></i>Personal Information</h2>
                    </div>
                    <div class="card-content">
                        <form method="POST">
                            <input type="hidden" name="_token" value="<?php echo $csrfToken; ?>">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="first_name" class="form-label">First Name *</label>
                                        <input 
                                            type="text" 
                                            id="first_name" 
                                            name="first_name" 
                                            class="form-control" 
                                            value="<?php echo htmlspecialchars($currentUser['first_name']); ?>"
                                            required
                                        >
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="last_name" class="form-label">Last Name *</label>
                                        <input 
                                            type="text" 
                                            id="last_name" 
                                            name="last_name" 
                                            class="form-control" 
                                            value="<?php echo htmlspecialchars($currentUser['last_name']); ?>"
                                            required
                                        >
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="email" class="form-label">Email Address *</label>
                                <input 
                                    type="email" 
                                    id="email" 
                                    name="email" 
                                    class="form-control" 
                                    value="<?php echo htmlspecialchars($currentUser['email']); ?>"
                                    required
                                >
                                <div class="form-text text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Note: Changing your email address may require re-verification
                                </div>
                            </div>
                            
                            <!-- Submit Buttons -->
                            <div class="d-flex justify-content-end gap-3 mt-4">
                                <a href="dashboard.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Cancel
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Account Information Sidebar -->
            <div class="col-lg-4">
                <div class="card slide-up">
                    <div class="card-header">
                        <h2><i class="fas fa-info-circle me-2"></i>Account Information</h2>
                    </div>
                    <div class="card-content">
                        <div class="mb-4">
                            <h6 class="text-primary mb-2">Member Since</h6>
                            <p class="mb-0"><?php echo date('F j, Y', strtotime($currentUser['created_at'])); ?></p>
                        </div>
                        
                        <div class="mb-4">
                            <h6 class="text-primary mb-2">Last Login</h6>
                            <p class="mb-0"><?php echo isset($currentUser['last_login']) && $currentUser['last_login'] ? date('M j, Y \a\t g:i A', strtotime($currentUser['last_login'])) : 'Never'; ?></p>
                        </div>
                        
                        <div class="mb-4">
                            <h6 class="text-primary mb-2">Account Status</h6>
                            <span class="badge badge-success">
                                <i class="fas fa-check-circle me-1"></i>Active
                            </span>
                        </div>
                        
                        <div class="mb-4">
                            <h6 class="text-primary mb-2">Email Status</h6>
                            <span class="badge badge-success">
                                <i class="fas fa-shield-check me-1"></i>Verified
                            </span>
                        </div>
                        
                        <hr>
                        
                        <!-- Quick Actions -->
                        <h6 class="text-primary mb-3">Additional Actions</h6>
                        <div class="d-flex flex-column gap-2">
                            <a href="change-password.php" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-key me-2"></i>Change Password
                            </a>
                            <a href="account-activity.php" class="btn btn-outline-info btn-sm">
                                <i class="fas fa-history me-2"></i>View Activity
                            </a>
                            <button onclick="downloadData()" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-download me-2"></i>Download Data
                            </button>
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
        function downloadData() {
            alert('Data download functionality will be available soon!');
        }
        
        // Auto-focus first input
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('first_name').focus();
            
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