<?php
/**
 * Account Activity Page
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
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="assets/css/corporate-auth.css">
    
    <!-- Security Headers -->
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta http-equiv="X-Frame-Options" content="DENY">
    <meta http-equiv="X-XSS-Protection" content="1; mode=block">
    <meta http-equiv="Referrer-Policy" content="strict-origin-when-cross-origin">
    
    <style>
        .activity-container {
            min-height: 100vh;
            background: var(--gray-50);
            padding: var(--spacing-8) var(--spacing-4);
        }
        
        .activity-content {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .activity-card {
            background: var(--white);
            border-radius: var(--radius-xl);
            padding: var(--spacing-8);
            box-shadow: var(--shadow-md);
            border: 1px solid var(--gray-200);
            margin-bottom: var(--spacing-6);
        }
        
        .activity-header {
            text-align: center;
            margin-bottom: var(--spacing-8);
            padding-bottom: var(--spacing-6);
            border-bottom: 1px solid var(--gray-200);
        }
        
        .activity-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto var(--spacing-4);
            background: linear-gradient(135deg, var(--info-color), #0ea5e9);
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
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: var(--spacing-4);
            margin-bottom: var(--spacing-8);
        }
        
        .stat-item {
            background: var(--gray-50);
            padding: var(--spacing-4);
            border-radius: var(--radius-lg);
            text-align: center;
        }
        
        .stat-value {
            font-size: var(--font-size-2xl);
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: var(--spacing-1);
        }
        
        .stat-label {
            font-size: var(--font-size-xs);
            color: var(--gray-600);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .activity-list {
            border-radius: var(--radius-lg);
            overflow: hidden;
            border: 1px solid var(--gray-200);
        }
        
        .activity-item {
            display: flex;
            align-items: center;
            padding: var(--spacing-4);
            border-bottom: 1px solid var(--gray-100);
            transition: var(--transition-fast);
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-item:hover {
            background: var(--gray-50);
        }
        
        .activity-item.success {
            border-left: 4px solid var(--success-color);
        }
        
        .activity-item.failed {
            border-left: 4px solid var(--error-color);
        }
        
        .activity-status {
            width: 40px;
            height: 40px;
            border-radius: var(--radius-full);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: var(--spacing-4);
            font-size: var(--font-size-lg);
        }
        
        .activity-status.success {
            background: var(--success-light);
            color: var(--success-color);
        }
        
        .activity-status.failed {
            background: var(--error-light);
            color: var(--error-color);
        }
        
        .activity-details {
            flex: 1;
        }
        
        .activity-main {
            font-weight: 600;
            color: var(--gray-900);
            margin-bottom: var(--spacing-1);
        }
        
        .activity-meta {
            font-size: var(--font-size-xs);
            color: var(--gray-600);
            display: flex;
            gap: var(--spacing-3);
            flex-wrap: wrap;
        }
        
        .activity-time {
            color: var(--gray-500);
            font-size: var(--font-size-xs);
            min-width: 100px;
            text-align: right;
        }
        
        .filter-tabs {
            display: flex;
            gap: var(--spacing-2);
            margin-bottom: var(--spacing-6);
            border-bottom: 1px solid var(--gray-200);
        }
        
        .filter-tab {
            padding: var(--spacing-2) var(--spacing-4);
            border: none;
            background: none;
            color: var(--gray-600);
            cursor: pointer;
            border-bottom: 2px solid transparent;
            transition: var(--transition-fast);
        }
        
        .filter-tab.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
        }
        
        .filter-tab:hover {
            color: var(--primary-color);
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .activity-item {
                flex-direction: column;
                align-items: flex-start;
                gap: var(--spacing-2);
            }
            
            .activity-time {
                text-align: left;
            }
            
            .activity-meta {
                flex-direction: column;
                gap: var(--spacing-1);
            }
        }
    </style>
</head>
<body class="authenticated">
    <div class="activity-container">
        <div class="activity-content">
            <!-- Breadcrumb -->
            <div class="breadcrumb">
                <a href="dashboard.php">← Back to Dashboard</a> / Account Activity
            </div>
            
            <!-- Header -->
            <div class="activity-card fade-in">
                <div class="activity-header">
                    <div class="activity-icon">
                        📊
                    </div>
                    <h1 style="font-size: var(--font-size-2xl); margin-bottom: var(--spacing-2); color: var(--gray-900);">
                        Account Activity
                    </h1>
                    <p style="color: var(--gray-600);">
                        Monitor your login history and security events
                    </p>
                </div>
                
                <!-- Statistics -->
                <div class="stats-grid">
                    <div class="stat-item">
                        <div class="stat-value"><?php echo $stats['total_attempts']; ?></div>
                        <div class="stat-label">Total Attempts</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value" style="color: var(--success-color);"><?php echo $stats['successful_logins']; ?></div>
                        <div class="stat-label">Successful Logins</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value" style="color: var(--error-color);"><?php echo $stats['failed_attempts']; ?></div>
                        <div class="stat-label">Failed Attempts</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?php echo $stats['unique_ips']; ?></div>
                        <div class="stat-label">Unique IPs</div>
                    </div>
                </div>
            </div>
            
            <!-- Activity List -->
            <div class="activity-card">
                <h2 style="margin-bottom: var(--spacing-6); color: var(--gray-900);">
                    Recent Activity
                </h2>
                
                <!-- Filter Tabs -->
                <div class="filter-tabs">
                    <button class="filter-tab active" onclick="filterActivity('all')">All Activity</button>
                    <button class="filter-tab" onclick="filterActivity('success')">Successful Logins</button>
                    <button class="filter-tab" onclick="filterActivity('failed')">Failed Attempts</button>
                </div>
                
                <?php if (empty($loginAttempts)): ?>
                    <div style="text-align: center; padding: var(--spacing-8); color: var(--gray-600);">
                        <div style="font-size: var(--font-size-4xl); margin-bottom: var(--spacing-4);">📋</div>
                        <h3>No Activity Found</h3>
                        <p>No login attempts have been recorded yet.</p>
                    </div>
                <?php else: ?>
                    <div class="activity-list">
                        <?php foreach ($loginAttempts as $attempt): ?>
                            <div class="activity-item <?php echo $attempt['success'] ? 'success' : 'failed'; ?>" 
                                 data-type="<?php echo $attempt['success'] ? 'success' : 'failed'; ?>">
                                <div class="activity-status <?php echo $attempt['success'] ? 'success' : 'failed'; ?>">
                                    <?php echo $attempt['success'] ? '✓' : '✗'; ?>
                                </div>
                                
                                <div class="activity-details">
                                    <div class="activity-main">
                                        <?php if ($attempt['success']): ?>
                                            Successful login
                                        <?php else: ?>
                                            Failed login attempt
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="activity-meta">
                                        <span>
                                            🌐 IP: <?php echo htmlspecialchars($attempt['ip_address']); ?>
                                        </span>
                                        <span>
                                            <?php echo getDeviceType($attempt['user_agent']); ?>
                                        </span>
                                        <span>
                                            🌍 <?php echo getBrowserName($attempt['user_agent']); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="activity-time">
                                    <?php echo formatTimeAgo($attempt['attempted_at']); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Security Actions -->
                <div style="margin-top: var(--spacing-8); padding-top: var(--spacing-6); border-top: 1px solid var(--gray-200);">
                    <h3 style="margin-bottom: var(--spacing-4); color: var(--gray-700);">
                        🛡️ Security Actions
                    </h3>
                    <div style="display: flex; gap: var(--spacing-4); flex-wrap: wrap;">
                        <a href="change-password.php" class="btn btn-secondary">
                            🔐 Change Password
                        </a>
                        <button onclick="clearActivity()" class="btn btn-secondary">
                            🗑️ Clear Activity Log
                        </button>
                        <a href="download-data.php" class="btn btn-secondary">
                            💾 Export Activity
                        </a>
                    </div>
                </div>
                
                <!-- Security Tips -->
                <div style="background: var(--info-light); border: 1px solid var(--info-border); border-radius: var(--radius-lg); padding: var(--spacing-4); margin-top: var(--spacing-6);">
                    <h4 style="color: var(--info-color); margin-bottom: var(--spacing-2); font-size: var(--font-size-sm);">
                        🔍 Security Tips
                    </h4>
                    <ul style="margin: 0; padding-left: var(--spacing-4); font-size: var(--font-size-xs); color: var(--gray-700);">
                        <li>Review your login activity regularly</li>
                        <li>Report any suspicious activity immediately</li>
                        <li>Use different passwords for different accounts</li>
                        <li>Enable notifications for login attempts</li>
                        <li>Log out from public or shared computers</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script src="assets/js/auth.js"></script>
    <script src="assets/js/notifications.js"></script>
    
    <script>
        // Filter activity function
        function filterActivity(type) {
            const items = document.querySelectorAll('.activity-item');
            const tabs = document.querySelectorAll('.filter-tab');
            
            // Update active tab
            tabs.forEach(tab => tab.classList.remove('active'));
            event.target.classList.add('active');
            
            // Show/hide items
            items.forEach(item => {
                if (type === 'all' || item.dataset.type === type) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                }
            });
        }
        
        // Clear activity function
        async function clearActivity() {
            const confirmed = await notify.confirm('Are you sure you want to clear your activity log?', 'Clear Activity Log');
            if (!confirmed) {
                return;
            }
            
            try {
                const response = await fetch('ajax/clear-activity.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: '_token=' + encodeURIComponent('<?php echo $user->generateCSRFToken(); ?>')
                });
                
                const result = await response.json();
                
                if (result.success) {
                    notify.success('Activity log cleared successfully!');
                    setTimeout(() => window.location.reload(), 1500);
                } else {
                    notify.error('Failed to clear activity log: ' + result.message);
                }
            } catch (error) {
                notify.error('An error occurred while clearing activity log.');
                console.error('Error:', error);
            }
        });
        
        // Setup "not available yet" notifications
        makeNavNotReady('a[href="download-data.php"]', 'Data Export');
        makeNavNotReady('a[href="change-password.php"]', 'Password Change');
        
        // Auto-refresh every 5 minutes
        setInterval(() => {
            window.location.reload();
        }, 300000);
        
        // Highlight current session
        document.addEventListener('DOMContentLoaded', function() {
            const currentIP = '<?php echo $_SERVER['REMOTE_ADDR'] ?? 'unknown'; ?>';
            const items = document.querySelectorAll('.activity-item.success');
            
            // Find and highlight current session (most recent successful login from same IP)
            for (let item of items) {
                const ipText = item.querySelector('.activity-meta').textContent;
                if (ipText.includes(currentIP)) {
                    item.style.background = 'var(--primary-lighter)';
                    const badge = document.createElement('span');
                    badge.textContent = 'Current Session';
                    badge.style.cssText = 'background: var(--primary-color); color: white; padding: 2px 6px; border-radius: 4px; font-size: 10px; margin-left: 8px;';
                    item.querySelector('.activity-main').appendChild(badge);
                    break;
                }
            }
        });
    </script>
</body>
</html>