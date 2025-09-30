<?php
/**
 * Admin System Settings Page
 * Inventory System
 * 
 * @author Inventory System
 * @version 1.0.0
 */

require_once 'config/config.php';
require_once 'classes/User.php';

// Initialize User class
$user = new User($pdo);

// Check if user is logged in and is admin
if (!$user->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

if (!$user->isAdmin()) {
    header('Location: dashboard.php');
    exit;
}

// Get current user data
$currentUser = $user->getCurrentUser();
$displayName = $currentUser['first_name'] . ' ' . $currentUser['last_name'];

// Get system statistics
try {
    $systemStats = $user->getSystemStats();
    
    // Get database info
    $stmt = $pdo->query("SELECT VERSION() as version");
    $dbVersion = $stmt->fetch()['version'];
    
    // Get database size
    $stmt = $pdo->query("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 1) AS size_mb FROM information_schema.tables WHERE table_schema = '" . DB_NAME . "'");
    $dbSize = $stmt->fetch()['size_mb'] ?? 0;
    
} catch (Exception $e) {
    $systemStats = [];
    $dbVersion = 'Unknown';
    $dbSize = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - Inventory System</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Stylesheets -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/inventory-professional.css" rel="stylesheet">
</head>
<body class="inventory-dashboard">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg inventory-nav">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-boxes me-2"></i>Inventory System
            </a>
            
            <div class="collapse navbar-collapse">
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
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle active" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-cog me-1"></i>Admin
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="admin-users.php">
                                <i class="fas fa-users me-2"></i>User Management
                            </a></li>
                            <li><a class="dropdown-item active" href="admin-settings.php">
                                <i class="fas fa-cogs me-2"></i>System Settings
                            </a></li>
                        </ul>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
                            <span><?php echo htmlspecialchars($displayName); ?></span>
                            <span class="badge bg-warning text-dark ms-2">ADMIN</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="dashboard.php">Dashboard</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <div class="container-fluid">
        <div class="page-header">
            <div class="container">
                <h1 class="page-title">System Settings</h1>
                <p class="page-subtitle">System configuration and information</p>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container mt-4">
        <!-- System Information -->
        <div class="data-table-container slide-up">
            <div class="table-header">
                <h2 class="table-title">
                    <i class="fas fa-info-circle text-primary me-2"></i>System Information
                </h2>
            </div>
            <div class="row p-4">
                <div class="col-md-6">
                    <h5 class="mb-3">Application Details</h5>
                    <table class="table table-borderless">
                        <tr>
                            <td><strong>Application Name:</strong></td>
                            <td><?php echo APP_NAME; ?></td>
                        </tr>
                        <tr>
                            <td><strong>Version:</strong></td>
                            <td><?php echo APP_VERSION; ?></td>
                        </tr>
                        <tr>
                            <td><strong>Debug Mode:</strong></td>
                            <td>
                                <?php if (APP_DEBUG): ?>
                                <span class="badge badge-warning">Enabled</span>
                                <?php else: ?>
                                <span class="badge badge-success">Disabled</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Environment:</strong></td>
                            <td>
                                <?php if (APP_DEBUG): ?>
                                <span class="text-warning">Development</span>
                                <?php else: ?>
                                <span class="text-success">Production</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Timezone:</strong></td>
                            <td><?php echo date_default_timezone_get(); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Current Time:</strong></td>
                            <td><?php echo date('M j, Y \a\t g:i:s A'); ?></td>
                        </tr>
                    </table>
                </div>
                
                <div class="col-md-6">
                    <h5 class="mb-3">Database Information</h5>
                    <table class="table table-borderless">
                        <tr>
                            <td><strong>Database Host:</strong></td>
                            <td><?php echo DB_HOST; ?></td>
                        </tr>
                        <tr>
                            <td><strong>Database Name:</strong></td>
                            <td><?php echo DB_NAME; ?></td>
                        </tr>
                        <tr>
                            <td><strong>MySQL Version:</strong></td>
                            <td><?php echo htmlspecialchars($dbVersion); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Database Size:</strong></td>
                            <td><?php echo $dbSize; ?> MB</td>
                        </tr>
                        <tr>
                            <td><strong>Charset:</strong></td>
                            <td><?php echo DB_CHARSET; ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Security Settings -->
        <div class="data-table-container slide-up">
            <div class="table-header">
                <h2 class="table-title">
                    <i class="fas fa-shield-alt text-success me-2"></i>Security Configuration
                </h2>
            </div>
            <div class="row p-4">
                <div class="col-md-6">
                    <h5 class="mb-3">Authentication Settings</h5>
                    <table class="table table-borderless">
                        <tr>
                            <td><strong>Password Min Length:</strong></td>
                            <td><?php echo PASSWORD_MIN_LENGTH; ?> characters</td>
                        </tr>
                        <tr>
                            <td><strong>Max Login Attempts:</strong></td>
                            <td><?php echo MAX_LOGIN_ATTEMPTS; ?> attempts</td>
                        </tr>
                        <tr>
                            <td><strong>Lockout Duration:</strong></td>
                            <td><?php echo LOGIN_LOCKOUT_TIME / 60; ?> minutes</td>
                        </tr>
                        <tr>
                            <td><strong>Session Lifetime:</strong></td>
                            <td><?php echo session_get_cookie_params()['lifetime'] / 60; ?> minutes</td>
                        </tr>
                        <tr>
                            <td><strong>CSRF Protection:</strong></td>
                            <td><span class="badge badge-success">Enabled</span></td>
                        </tr>
                    </table>
                </div>
                
                <div class="col-md-6">
                    <h5 class="mb-3">System Statistics</h5>
                    <table class="table table-borderless">
                        <tr>
                            <td><strong>Total Users:</strong></td>
                            <td><?php echo number_format($systemStats['total_users'] ?? 0); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Active Users:</strong></td>
                            <td><?php echo number_format($systemStats['active_users'] ?? 0); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Total Login Attempts:</strong></td>
                            <td><?php echo number_format($systemStats['total_login_attempts'] ?? 0); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Failed Attempts Today:</strong></td>
                            <td>
                                <?php if (($systemStats['failed_attempts_today'] ?? 0) > 0): ?>
                                <span class="text-warning"><?php echo number_format($systemStats['failed_attempts_today']); ?></span>
                                <?php else: ?>
                                <span class="text-success">0</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Server Information -->
        <div class="data-table-container slide-up">
            <div class="table-header">
                <h2 class="table-title">
                    <i class="fas fa-server text-info me-2"></i>Server Environment
                </h2>
            </div>
            <div class="row p-4">
                <div class="col-md-6">
                    <h5 class="mb-3">PHP Information</h5>
                    <table class="table table-borderless">
                        <tr>
                            <td><strong>PHP Version:</strong></td>
                            <td><?php echo PHP_VERSION; ?></td>
                        </tr>
                        <tr>
                            <td><strong>Memory Limit:</strong></td>
                            <td><?php echo ini_get('memory_limit'); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Max Upload Size:</strong></td>
                            <td><?php echo ini_get('upload_max_filesize'); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Max Execution Time:</strong></td>
                            <td><?php echo ini_get('max_execution_time'); ?> seconds</td>
                        </tr>
                    </table>
                </div>
                
                <div class="col-md-6">
                    <h5 class="mb-3">System Information</h5>
                    <table class="table table-borderless">
                        <tr>
                            <td><strong>Operating System:</strong></td>
                            <td><?php echo PHP_OS; ?></td>
                        </tr>
                        <tr>
                            <td><strong>Web Server:</strong></td>
                            <td><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></td>
                        </tr>
                        <tr>
                            <td><strong>Document Root:</strong></td>
                            <td><small><?php echo $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown'; ?></small></td>
                        </tr>
                        <tr>
                            <td><strong>Server Time:</strong></td>
                            <td><?php echo date('c'); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="data-table-container slide-up">
            <div class="table-header">
                <h2 class="table-title">
                    <i class="fas fa-tools text-warning me-2"></i>System Maintenance
                </h2>
            </div>
            <div class="p-4">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    System maintenance features will be available here in future updates.
                </div>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <div class="card border-primary h-100">
                            <div class="card-body text-center">
                                <i class="fas fa-database fa-2x text-primary mb-3"></i>
                                <h6>Database Backup</h6>
                                <p class="text-muted small">Create system backup</p>
                                <button class="btn btn-outline-primary btn-sm" disabled>
                                    Coming Soon
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <div class="card border-warning h-100">
                            <div class="card-body text-center">
                                <i class="fas fa-broom fa-2x text-warning mb-3"></i>
                                <h6>Clear Cache</h6>
                                <p class="text-muted small">Clear system cache</p>
                                <button class="btn btn-outline-warning btn-sm" disabled>
                                    Coming Soon
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <div class="card border-info h-100">
                            <div class="card-body text-center">
                                <i class="fas fa-chart-line fa-2x text-info mb-3"></i>
                                <h6>System Logs</h6>
                                <p class="text-muted small">View system logs</p>
                                <button class="btn btn-outline-info btn-sm" disabled>
                                    Coming Soon
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/notifications.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Setup "not available yet" notifications
            // Navigation links that don't have pages yet
            makeNavNotReady('a[href="categories.php"]', 'Categories');
            makeNavNotReady('a[href="suppliers.php"]', 'Suppliers');
            makeNavNotReady('a[href="reports.php"]', 'Reports');
            
            // Convert disabled buttons to "not available" buttons
            makeButtonNotReady('button[disabled]', 'This maintenance feature');
        });
    </script>
</body>
</html>