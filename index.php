<?php
/**
 * Index Page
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
    <title><?php echo APP_NAME; ?> - Inventory Management</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="assets/css/inventory-auth.css">
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="<?php echo APP_NAME; ?> - Secure inventory management and tracking system">
    <meta name="robots" content="index, follow">
    
    <!-- Security Headers -->
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta http-equiv="X-Frame-Options" content="DENY">
    <meta http-equiv="X-XSS-Protection" content="1; mode=block">
    <meta http-equiv="Referrer-Policy" content="strict-origin-when-cross-origin">
    
    <!-- Professional Landing Page Styles -->
    <style>
        :root {
            --primary: #1e40af;
            --primary-light: #3b82f6;
            --primary-dark: #1e3a8a;
            --secondary: #6366f1;
            --accent: #0ea5e9;
            --success: #10b981;
            --white: #ffffff;
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --gray-700: #374151;
            --gray-800: #1f2937;
            --gray-900: #111827;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }
        
        .landing-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
            position: relative;
            background: linear-gradient(135deg, #1e40af 0%, #3730a3 50%, #7c3aed 100%);
        }
        
        .landing-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: radial-gradient(circle at 2px 2px, rgba(255,255,255,0.15) 1px, transparent 0);
            background-size: 40px 40px;
            opacity: 0.4;
        }
        
        .landing-content {
            background: var(--white);
            border-radius: 1.5rem;
            padding: 3rem;
            box-shadow: var(--shadow-xl);
            text-align: center;
            max-width: 900px;
            width: 100%;
            position: relative;
            z-index: 1;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .landing-header {
            margin-bottom: 3rem;
        }
        
        .landing-logo {
            width: 100px;
            height: 100px;
            margin: 0 auto 1.5rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: 2.5rem;
            font-weight: 700;
            box-shadow: var(--shadow-lg);
            position: relative;
        }
        
        .landing-logo::after {
            content: '';
            position: absolute;
            inset: -2px;
            border-radius: 2rem;
            padding: 2px;
            background: linear-gradient(45deg, var(--primary), var(--secondary), var(--accent));
            mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            mask-composite: xor;
            -webkit-mask-composite: xor;
        }
        
        .landing-title {
            font-size: 3.5rem;
            font-weight: 800;
            color: var(--gray-900);
            margin-bottom: 1rem;
            background: linear-gradient(135deg, var(--gray-900), var(--gray-700));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -0.02em;
        }
        
        .landing-subtitle {
            font-size: 1.25rem;
            color: var(--gray-600);
            margin-bottom: 2rem;
            font-weight: 400;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .landing-features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            margin: 3rem 0;
        }
        
        .feature {
            padding: 2rem;
            border-radius: 1rem;
            background: var(--gray-50);
            border: 1px solid var(--gray-200);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .feature::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
        }
        
        .feature:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary-light);
        }
        
        .feature-icon {
            font-size: 2rem;
            margin-bottom: 1rem;
            display: block;
        }
        
        .feature-title {
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 0.75rem;
            font-size: 1.25rem;
        }
        
        .feature-description {
            color: var(--gray-600);
            font-size: 0.95rem;
            line-height: 1.6;
        }
        
        .landing-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
            margin: 3rem 0 2rem;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 1rem 2rem;
            border: none;
            border-radius: 0.75rem;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            min-height: 56px;
            position: relative;
            overflow: hidden;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: var(--white);
            box-shadow: var(--shadow-md);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
        }
        
        .btn-secondary {
            background: var(--white);
            color: var(--gray-700);
            border: 2px solid var(--gray-300);
            box-shadow: var(--shadow-sm);
        }
        
        .btn-secondary:hover {
            background: var(--gray-50);
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-top: 3rem;
            padding-top: 3rem;
            border-top: 1px solid var(--gray-200);
        }
        
        .features-section h3 {
            color: var(--gray-900);
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        
        .feature-category {
            text-align: left;
        }
        
        .feature-category h4 {
            color: var(--primary);
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .feature-category ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .feature-category li {
            color: var(--gray-600);
            font-size: 0.95rem;
            padding: 0.5rem 0;
            border-bottom: 1px solid var(--gray-100);
            position: relative;
            padding-left: 1.5rem;
        }
        
        .feature-category li:before {
            content: '✓';
            position: absolute;
            left: 0;
            color: var(--success);
            font-weight: bold;
        }
        
        .feature-category li:last-child {
            border-bottom: none;
        }
        
        .landing-footer {
            margin-top: 3rem;
            padding-top: 2rem;
            border-top: 1px solid var(--gray-200);
            text-align: center;
            color: var(--gray-500);
            font-size: 0.875rem;
        }
        
        .version-info {
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        
        @media (max-width: 768px) {
            .landing-content {
                padding: 2rem;
                margin: 1rem;
            }
            
            .landing-title {
                font-size: 2.5rem;
            }
            
            .landing-subtitle {
                font-size: 1.1rem;
            }
            
            .landing-actions {
                flex-direction: column;
            }
            
            .landing-features {
                grid-template-columns: 1fr;
            }
            
            .features-grid {
                grid-template-columns: 1fr;
            }
            
            .feature {
                padding: 1.5rem;
            }
        }
        
        @media (max-width: 480px) {
            .landing-container {
                padding: 1rem;
            }
            
            .landing-content {
                padding: 1.5rem;
            }
            
            .landing-title {
                font-size: 2rem;
            }
            
            .btn {
                width: 100%;
                min-height: 48px;
            }
        }
        
        .fade-in {
            animation: fadeInUp 0.8s ease-out;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <div class="landing-container">
        <div class="landing-content fade-in">
            <!-- Header Section -->
            <div class="landing-header">
                <div class="landing-logo">
                    📦
                </div>
                
                <h1 class="landing-title"><?php echo APP_NAME; ?></h1>
                <p class="landing-subtitle">
                    Enterprise-grade inventory management system designed for modern businesses.
                    Streamline your operations with real-time tracking, analytics, and seamless workflow automation.
                </p>
            </div>
            
            <!-- Core Features -->
            <div class="landing-features">
                <div class="feature">
                    <div class="feature-icon">📊</div>
                    <div class="feature-title">Advanced Analytics</div>
                    <div class="feature-description">
                        Real-time inventory insights with comprehensive reporting, low stock alerts, and predictive analytics to optimize your supply chain.
                    </div>
                </div>
                
                <div class="feature">
                    <div class="feature-icon">🔒</div>
                    <div class="feature-title">Enterprise Security</div>
                    <div class="feature-description">
                        Bank-level security with Argon2ID encryption, multi-factor authentication, and comprehensive audit trails for complete data protection.
                    </div>
                </div>
                
                <div class="feature">
                    <div class="feature-icon">⚡</div>
                    <div class="feature-title">Seamless Integration</div>
                    <div class="feature-description">
                        Modern API architecture with responsive design, enabling smooth integration with your existing business systems and workflows.
                    </div>
                </div>
            </div>
            
            <!-- Call to Action -->
            <div class="landing-actions">
                <a href="login.php" class="btn btn-primary">
                    <span>Sign In to Dashboard</span>
                </a>
                
                <a href="register.php" class="btn btn-secondary">
                    <span>Start Free Trial</span>
                </a>
            </div>
            
            <!-- Detailed Features Section -->
            <div class="features-section">
                <h3>Complete Business Solution</h3>
                <div class="features-grid">
                    <div class="feature-category">
                        <h4>🛡️ Security & Compliance</h4>
                        <ul>
                            <li>Argon2ID password hashing</li>
                            <li>CSRF & XSS protection</li>
                            <li>Advanced session management</li>
                            <li>Rate limiting & IP blocking</li>
                            <li>SQL injection prevention</li>
                            <li>Comprehensive audit logs</li>
                        </ul>
                    </div>
                    
                    <div class="feature-category">
                        <h4>📋 Inventory Management</h4>
                        <ul>
                            <li>Multi-location inventory tracking</li>
                            <li>Automated stock level monitoring</li>
                            <li>Category & product organization</li>
                            <li>Supplier relationship management</li>
                            <li>Stock movement history</li>
                            <li>Barcode scanning support</li>
                        </ul>
                    </div>
                    
                    <div class="feature-category">
                        <h4>📈 Analytics & Reporting</h4>
                        <ul>
                            <li>Real-time dashboard metrics</li>
                            <li>Custom report generation</li>
                            <li>Inventory valuation reports</li>
                            <li>Sales trend analysis</li>
                            <li>Export capabilities (PDF, Excel)</li>
                            <li>Automated alert notifications</li>
                        </ul>
                    </div>
                    
                    <div class="feature-category">
                        <h4>🚀 Performance & Scalability</h4>
                        <ul>
                            <li>Optimized database architecture</li>
                            <li>Mobile-responsive interface</li>
                            <li>Multi-user access control</li>
                            <li>API-first design</li>
                            <li>Cloud-ready deployment</li>
                            <li>High-performance caching</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <!-- Footer -->
            <div class="landing-footer">
                <p class="version-info">
                    Version <?php echo APP_VERSION; ?> • Built with PHP & Modern Web Standards
                </p>
                <p>© <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. All rights reserved.</p>
            </div>
        </div>
    </div>
</body>
</html>