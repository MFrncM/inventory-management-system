<?php
/**
 * Index Page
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Corporate Authentication System</title>
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="assets/css/corporate-auth.css">
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="<?php echo APP_NAME; ?> - Secure corporate authentication and user management system">
    <meta name="robots" content="index, follow">
    
    <!-- Security Headers -->
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta http-equiv="X-Frame-Options" content="DENY">
    <meta http-equiv="X-XSS-Protection" content="1; mode=block">
    <meta http-equiv="Referrer-Policy" content="strict-origin-when-cross-origin">
    
    <!-- Landing page specific styles -->
    <style>
        .landing-container {
            min-height: 100vh;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: var(--spacing-4);
            position: relative;
        }
        
        .landing-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="1"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
            opacity: 0.3;
        }
        
        .landing-content {
            background: var(--white);
            border-radius: var(--radius-xl);
            padding: var(--spacing-12);
            box-shadow: var(--shadow-xl);
            text-align: center;
            max-width: 600px;
            width: 100%;
            position: relative;
            z-index: 1;
        }
        
        .landing-logo {
            width: 120px;
            height: 120px;
            margin: 0 auto var(--spacing-6);
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            border-radius: var(--radius-full);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: var(--font-size-4xl);
            font-weight: bold;
        }
        
        .landing-title {
            font-size: var(--font-size-4xl);
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: var(--spacing-4);
        }
        
        .landing-subtitle {
            font-size: var(--font-size-xl);
            color: var(--gray-600);
            margin-bottom: var(--spacing-8);
        }
        
        .landing-features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: var(--spacing-6);
            margin: var(--spacing-8) 0;
        }
        
        .feature {
            padding: var(--spacing-4);
            border-radius: var(--radius-lg);
            border: 1px solid var(--gray-200);
        }
        
        .feature-icon {
            font-size: var(--font-size-2xl);
            margin-bottom: var(--spacing-2);
        }
        
        .feature-title {
            font-weight: 600;
            color: var(--gray-900);
            margin-bottom: var(--spacing-1);
        }
        
        .feature-description {
            color: var(--gray-600);
            font-size: var(--font-size-sm);
        }
        
        .landing-actions {
            display: flex;
            gap: var(--spacing-4);
            justify-content: center;
            flex-wrap: wrap;
        }
        
        @media (max-width: 640px) {
            .landing-content {
                padding: var(--spacing-8);
            }
            
            .landing-title {
                font-size: var(--font-size-3xl);
            }
            
            .landing-subtitle {
                font-size: var(--font-size-lg);
            }
            
            .landing-actions {
                flex-direction: column;
            }
            
            .landing-features {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="landing-container">
        <div class="landing-content fade-in">
            <!-- Logo -->
            <div class="landing-logo">
                🏢
            </div>
            
            <!-- Main Content -->
            <h1 class="landing-title"><?php echo APP_NAME; ?></h1>
            <p class="landing-subtitle">
                Secure, professional authentication system for your enterprise
            </p>
            
            <!-- Features -->
            <div class="landing-features">
                <div class="feature">
                    <div class="feature-icon">🔐</div>
                    <div class="feature-title">Enterprise Security</div>
                    <div class="feature-description">
                        Advanced security with CSRF protection, rate limiting, and secure sessions
                    </div>
                </div>
                
                <div class="feature">
                    <div class="feature-icon">📱</div>
                    <div class="feature-title">Responsive Design</div>
                    <div class="feature-description">
                        Modern, mobile-first design that works on all devices
                    </div>
                </div>
                
                <div class="feature">
                    <div class="feature-icon">⚡</div>
                    <div class="feature-title">Easy Integration</div>
                    <div class="feature-description">
                        Ready-to-use authentication system for your PHP projects
                    </div>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="landing-actions">
                <a href="login.php" class="btn btn-primary" style="padding: var(--spacing-4) var(--spacing-8); font-size: var(--font-size-lg);">
                    Sign In
                </a>
                
                <a href="register.php" class="btn btn-secondary" style="padding: var(--spacing-4) var(--spacing-8); font-size: var(--font-size-lg);">
                    Create Account
                </a>
            </div>
            
            <!-- Additional Information -->
            <div style="margin-top: var(--spacing-8); padding-top: var(--spacing-8); border-top: 1px solid var(--gray-200);">
                <h3 style="color: var(--gray-900); margin-bottom: var(--spacing-4);">What's Included:</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--spacing-4); text-align: left;">
                    <div>
                        <h4 style="color: var(--primary-color); margin-bottom: var(--spacing-2);">🛡️ Security Features</h4>
                        <ul style="color: var(--gray-600); font-size: var(--font-size-sm); line-height: 1.6;">
                            <li>Password hashing with Argon2ID</li>
                            <li>CSRF protection</li>
                            <li>Session management</li>
                            <li>Rate limiting</li>
                            <li>SQL injection prevention</li>
                        </ul>
                    </div>
                    
                    <div>
                        <h4 style="color: var(--primary-color); margin-bottom: var(--spacing-2);">💼 Professional Features</h4>
                        <ul style="color: var(--gray-600); font-size: var(--font-size-sm); line-height: 1.6;">
                            <li>Corporate-grade design</li>
                            <li>User dashboard</li>
                            <li>Profile management</li>
                            <li>Activity logging</li>
                            <li>Remember me functionality</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <!-- Footer -->
            <div style="margin-top: var(--spacing-8); text-align: center; color: var(--gray-500); font-size: var(--font-size-xs);">
                <p>Version <?php echo APP_VERSION; ?> • Built with PHP & Modern Web Standards</p>
                <p>© <?php echo date('Y'); ?> Marco Franco M. Monecillo (Franc0). All rights reserved.</p>
            </div>
        </div>
    </div>
</body>
</html>