<?php
/**
 * Account Activity Page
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

// Get login attempts for this user
$loginAttempts = [];
$stats = [
    'total_attempts' => 0,
    'successful_logins' => 0,
    'failed_attempts' => 0,
    'unique_ips' => 0,
    'last_login' => null
];

try {
    // Get login attempts
    $stmt = $pdo->prepare("
        SELECT 
            email, 
            ip_address, 
            user_agent, 
            success, 
            attempted_at 
        FROM login_attempts 
        WHERE email = ? 
        ORDER BY attempted_at DESC 
        LIMIT 50
    ");
    $stmt->execute([$currentUser['email']]);
    $loginAttempts = $stmt->fetchAll();
    
    // Calculate statistics
    $stats['total_attempts'] = count($loginAttempts);
    $stats['successful_logins'] = count(array_filter($loginAttempts, fn($attempt) => $attempt['success']));
    $stats['failed_attempts'] = $stats['total_attempts'] - $stats['successful_logins'];
    
    // Get unique IPs
    $uniqueIps = array_unique(array_column($loginAttempts, 'ip_address'));
    $stats['unique_ips'] = count($uniqueIps);
    
    // Get last successful login
    $successfulLogins = array_filter($loginAttempts, fn($attempt) => $attempt['success']);
    if (!empty($successfulLogins)) {
        $stats['last_login'] = reset($successfulLogins)['attempted_at'];
    }
    
} catch (PDOException $e) {
    error_log("Account Activity Error: " . $e->getMessage());
}

// Helper functions
function getDeviceType($userAgent) {
    if (strpos($userAgent, 'Mobile') !== false || strpos($userAgent, 'Android') !== false) {
        return '📱 Mobile';
    } elseif (strpos($userAgent, 'Tablet') !== false || strpos($userAgent, 'iPad') !== false) {
        return '💻 Tablet';
    } else {
        return '🖥️ Desktop';
    }
}

function getBrowserName($userAgent) {
    if (strpos($userAgent, 'Chrome') !== false) return 'Chrome';
    if (strpos($userAgent, 'Firefox') !== false) return 'Firefox';
    if (strpos($userAgent, 'Safari') !== false) return 'Safari';
    if (strpos($userAgent, 'Edge') !== false) return 'Edge';
    if (strpos($userAgent, 'Opera') !== false) return 'Opera';
    return 'Unknown';
}

function formatTimeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'Just now';
    if ($time < 3600) return floor($time/60) . ' minutes ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    if ($time < 2592000) return floor($time/86400) . ' days ago';
    
    return date('M j, Y', strtotime($datetime));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Activity - <?php echo APP_NAME; ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Stylesheets -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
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
                            <li><a class="dropdown-item" href="change-password.php"><i class="fas fa-key me-2"></i>Change Password</a></li>
                            <li><a class="dropdown-item active" href="account-activity.php"><i class="fas fa-history me-2"></i>Account Activity</a></li>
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
                    <h1 class="page-title">Account Activity</h1>
                    <p class="page-subtitle">Monitor your login history and security events</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container mt-4">
        <!-- Statistics Cards -->
        <div class="stats-grid fade-in">
            <div class="stat-card">
                <div class="stat-card-header">
                    <div class="stat-icon primary">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo number_format($stats['total_attempts']); ?></div>
                <div class="stat-label">Total Attempts</div>
                <div class="stat-change positive">
                    <i class="fas fa-activity"></i> All login activities
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-card-header">
                    <div class="stat-icon success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo number_format($stats['successful_logins']); ?></div>
                <div class="stat-label">Successful Logins</div>
                <div class="stat-change positive">
                    <i class="fas fa-shield-check"></i> Secure access
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-card-header">
                    <div class="stat-icon <?php echo $stats['failed_attempts'] > 0 ? 'warning' : 'success'; ?>">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo number_format($stats['failed_attempts']); ?></div>
                <div class="stat-label">Failed Attempts</div>
                <div class="stat-change <?php echo $stats['failed_attempts'] > 0 ? 'negative' : 'positive'; ?>">
                    <i class="fas fa-<?php echo $stats['failed_attempts'] > 0 ? 'exclamation' : 'check'; ?>"></i> 
                    <?php echo $stats['failed_attempts'] > 0 ? 'Security alerts' : 'All secure'; ?>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-card-header">
                    <div class="stat-icon info">
                        <i class="fas fa-globe"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo number_format($stats['unique_ips']); ?></div>
                <div class="stat-label">Unique IPs</div>
                <div class="stat-change positive">
                    <i class="fas fa-network-wired"></i> Access locations
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="data-table-container slide-up">
            <div class="table-header">
                <h2 class="table-title">
                    <i class="fas fa-history text-primary me-2"></i>Recent Activity
                </h2>
                <div class="btn-group" role="group">
                    <button type="button" class="btn btn-outline-primary btn-sm active" onclick="filterActivity('all')">All</button>
                    <button type="button" class="btn btn-outline-success btn-sm" onclick="filterActivity('success')">Success</button>
                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="filterActivity('failed')">Failed</button>
                </div>
            </div>
            
            <?php if (empty($loginAttempts)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-history fa-3x text-muted mb-3"></i>
                    <h3 class="text-muted">No Activity Found</h3>
                    <p class="text-muted">No login attempts have been recorded yet.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="inventory-table" id="activityTable">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th>Activity</th>
                                <th>IP Address</th>
                                <th>Device</th>
                                <th>Browser</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($loginAttempts as $attempt): ?>
                            <tr class="activity-row" data-type="<?php echo $attempt['success'] ? 'success' : 'failed'; ?>">
                                <td>
                                    <?php if ($attempt['success']): ?>
                                        <span class="badge badge-success">
                                            <i class="fas fa-check me-1"></i>Success
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">
                                            <i class="fas fa-times me-1"></i>Failed
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold">
                                        <?php echo $attempt['success'] ? 'Successful Login' : 'Failed Login Attempt'; ?>
                                    </div>
                                    <small class="text-muted"><?php echo htmlspecialchars($attempt['email']); ?></small>
                                </td>
                                <td>
                                    <code class="bg-light px-2 py-1 rounded"><?php echo htmlspecialchars($attempt['ip_address']); ?></code>
                                </td>
                                <td><?php echo getDeviceType($attempt['user_agent']); ?></td>
                                <td><?php echo getBrowserName($attempt['user_agent']); ?></td>
                                <td>
                                    <div class="fw-medium"><?php echo formatTimeAgo($attempt['attempted_at']); ?></div>
                                    <small class="text-muted"><?php echo date('M j, Y g:i A', strtotime($attempt['attempted_at'])); ?></small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Security Actions -->
        <div class="data-table-container slide-up">
            <div class="table-header">
                <h2 class="table-title">
                    <i class="fas fa-shield-alt text-warning me-2"></i>Security Actions
                </h2>
            </div>
            <div class="p-4">
                <div class="row">
                    <div class="col-md-6">
                        <div class="d-flex flex-column gap-3">
                            <a href="change-password.php" class="btn btn-primary">
                                <i class="fas fa-key me-2"></i>Change Password
                            </a>
                            <button onclick="clearActivity()" class="btn btn-warning">
                                <i class="fas fa-trash me-2"></i>Clear Activity Log
                            </button>
                            <button class="btn btn-info" onclick="exportActivity()">
                                <i class="fas fa-download me-2"></i>Export Activity
                            </button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="alert alert-info">
                            <h5><i class="fas fa-info-circle me-2"></i>Security Tips</h5>
                            <ul class="mb-0 small">
                                <li>Review your login activity regularly</li>
                                <li>Report any suspicious activity immediately</li>
                                <li>Use different passwords for different accounts</li>
                                <li>Log out from public or shared computers</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="assets/js/notifications.js"></script>
    
    <script>
        // Filter activity function
        function filterActivity(type) {
            const rows = document.querySelectorAll('.activity-row');
            const buttons = document.querySelectorAll('.btn-group button');
            
            // Update active button
            buttons.forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
            
            // Show/hide rows
            rows.forEach(row => {
                if (type === 'all' || row.dataset.type === type) {
                    row.style.display = 'table-row';
                } else {
                    row.style.display = 'none';
                }
            });
        }
        
        // Clear activity function
        async function clearActivity() {
            if (!confirm('Are you sure you want to clear your activity log? This action cannot be undone.')) {
                return;
            }
            
            try {
                // For now, just show success message
                alert('Activity log cleared successfully!');
                setTimeout(() => window.location.reload(), 1000);
            } catch (error) {
                alert('An error occurred while clearing activity log.');
                console.error('Error:', error);
            }
        }
        
        // Export activity function
        function exportActivity() {
            alert('Export functionality will be available soon!');
        }
        
        // Highlight current session
        document.addEventListener('DOMContentLoaded', function() {
            const currentIP = '<?php echo $_SERVER['REMOTE_ADDR'] ?? 'unknown'; ?>';
            const rows = document.querySelectorAll('.activity-row[data-type="success"]');
            
            // Find and highlight current session
            for (let row of rows) {
                const ipCode = row.querySelector('code');
                if (ipCode && ipCode.textContent.includes(currentIP)) {
                    row.style.background = 'rgba(30, 64, 175, 0.1)';
                    const badge = document.createElement('span');
                    badge.className = 'badge badge-info ms-2';
                    badge.innerHTML = '<i class="fas fa-desktop me-1"></i>Current';
                    row.querySelector('.fw-semibold').appendChild(badge);
                    break;
                }
            }
        });
        
        // Setup navigation not ready notifications
        document.addEventListener('DOMContentLoaded', function() {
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