<?php
/**
 * Clean Database Setup
 * Authentication System Only
 * 
 * @author Your Company
 * @version 1.0.0
 */

require_once 'config/config.php';

echo "<h1>Clean Authentication System Setup</h1>";

try {
    // Drop and recreate database
    $pdo_admin = new PDO("mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET, DB_USER, DB_PASS);
    $pdo_admin->exec("DROP DATABASE IF EXISTS " . DB_NAME);
    $pdo_admin->exec("CREATE DATABASE " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo_admin = null;

    echo "<p>✓ Database recreated successfully</p>";

    // Reconnect to new database
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
    ]);

    // Create users table
    $pdo->exec("
        CREATE TABLE users (
            id INT PRIMARY KEY AUTO_INCREMENT,
            username VARCHAR(50) UNIQUE NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            first_name VARCHAR(50) NOT NULL,
            last_name VARCHAR(50) NOT NULL,
            role ENUM('admin', 'user') DEFAULT 'user',
            is_active BOOLEAN DEFAULT TRUE,
            is_verified BOOLEAN DEFAULT TRUE,
            verification_token VARCHAR(64) NULL,
            failed_attempts INT DEFAULT 0,
            last_failed_attempt DATETIME NULL,
            remember_token VARCHAR(255) NULL,
            last_login DATETIME NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            INDEX idx_username (username),
            INDEX idx_email (email),
            INDEX idx_role (role),
            INDEX idx_is_active (is_active),
            INDEX idx_verification_token (verification_token)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    echo "<p>✓ Users table created</p>";

    // Create user sessions table for session management
    $pdo->exec("
        CREATE TABLE user_sessions (
            session_id VARCHAR(128) PRIMARY KEY,
            user_id INT NOT NULL,
            ip_address VARCHAR(45),
            user_agent TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            last_activity DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_id (user_id),
            INDEX idx_last_activity (last_activity)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    echo "<p>✓ User sessions table created</p>";

    // Create login attempts table for security
    $pdo->exec("
        CREATE TABLE login_attempts (
            id INT PRIMARY KEY AUTO_INCREMENT,
            username_or_email VARCHAR(100),
            ip_address VARCHAR(45),
            success BOOLEAN DEFAULT FALSE,
            attempted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            
            INDEX idx_username_email (username_or_email),
            INDEX idx_ip_address (ip_address),
            INDEX idx_attempted_at (attempted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    echo "<p>✓ Login attempts table created</p>";

    // Create default admin user
    $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
    $pdo->exec("
        INSERT INTO users (email, password_hash, first_name, last_name, role) 
        VALUES ('admin@company.com', '$admin_password', 'System', 'Administrator', 'admin')
    ");

    echo "<p>✓ Default admin user created (admin/admin123)</p>";

    // Create default regular user
    $user_password = password_hash('user123', PASSWORD_DEFAULT);
    $pdo->exec("
        INSERT INTO users (email, password_hash, first_name, last_name, role) 
        VALUES ('user@company.com', '$user_password', 'Test', 'User', 'user')
    ");

    echo "<p>✓ Default regular user created (user/user123)</p>";

    echo "<h2 style='color: green;'>✓ Setup Complete!</h2>";
    echo "<p><strong>Database:</strong> " . DB_NAME . "</p>";
    echo "<p><strong>Admin Login:</strong> admin@company.com / admin123</p>";
    echo "<p><strong>User Login:</strong> user@company.com / user123</p>";
    echo "<p><a href='login.php'>Go to Login Page</a></p>";

} catch (Exception $e) {
    echo "<h2 style='color: red;'>❌ Setup Failed</h2>";
    echo "<p>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>