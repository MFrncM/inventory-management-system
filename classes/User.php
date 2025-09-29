<?php
/**
 * User Authentication Class
 * Corporate Authentication System
 * 
 * @author Your Company
 * @version 1.0.0
 */

class User {
    private $pdo;
    private $table = 'users';
    
    public function __construct($database) {
        $this->pdo = $database;
    }
    
    /**
     * Normalize email casing and whitespace
     */
    private function normalizeEmail($email) {
        return strtolower(trim((string)$email));
    }

    /**
     * Determine preferred password algorithm based on environment support
     */
    private function getPreferredPasswordAlgo() {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    }

    /**
     * Hash password using preferred algorithm
     */
    private function hashPassword($password) {
        return password_hash($password, $this->getPreferredPasswordAlgo());
    }

    /**
     * Detect legacy MD5 hash
     */
    private function isMd5Hash($hash) {
        return (bool)preg_match('/^[a-f0-9]{32}$/i', $hash);
    }

    /**
     * Detect legacy SHA1 hash
     */
    private function isSha1Hash($hash) {
        return (bool)preg_match('/^[a-f0-9]{40}$/i', $hash);
    }

    /**
     * Update stored hash for a user
     */
    private function updateUserPasswordHash($userId, $newHash) {
        try {
            $sql = "UPDATE {$this->table} SET password_hash = ?, updated_at = NOW() WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$newHash, $userId]);
        } catch (PDOException $e) {
            error_log("Update User Password Hash Error: " . $e->getMessage());
        }
    }

    /**
     * Verify password against stored hash, supporting legacy formats and migrating if needed
     */
    private function verifyAndMigratePassword($password, $storedHash, $userId) {
        // First try modern verification
        if (is_string($storedHash) && password_get_info($storedHash)['algo'] !== 0) {
            if (password_verify($password, $storedHash)) {
                // Rehash if needed to current preferred algorithm
                if (password_needs_rehash($storedHash, $this->getPreferredPasswordAlgo())) {
                    $newHash = $this->hashPassword($password);
                    if ($newHash) {
                        $this->updateUserPasswordHash($userId, $newHash);
                    }
                }
                return true;
            }
        } else {
            // Legacy formats (plain MD5/SHA1) without password hashing metadata
            if ($this->isMd5Hash($storedHash) && hash_equals($storedHash, md5($password))) {
                $newHash = $this->hashPassword($password);
                if ($newHash) {
                    $this->updateUserPasswordHash($userId, $newHash);
                }
                return true;
            }
            if ($this->isSha1Hash($storedHash) && hash_equals($storedHash, sha1($password))) {
                $newHash = $this->hashPassword($password);
                if ($newHash) {
                    $this->updateUserPasswordHash($userId, $newHash);
                }
                return true;
            }
        }
        return false;
    }

    /**
     * Public API to update a user's password (hashes appropriately)
     */
    public function updatePassword($userId, $newPassword) {
        $newHash = $this->hashPassword($newPassword);
        if (!$newHash) {
            return ['success' => false, 'message' => 'Password hashing is not supported on this server configuration.'];
        }
        try {
            $sql = "UPDATE {$this->table} SET password_hash = ?, updated_at = NOW() WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$newHash, $userId]);
            return ['success' => true, 'message' => 'Password updated'];
        } catch (PDOException $e) {
            error_log("Update Password Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to update password'];
        }
    }
    
    /**
     * Register a new user
     */
    public function register($data) {
        // Validate input
        $validation = $this->validateRegistration($data);
        if (!$validation['success']) {
            return $validation;
        }
        
        // Normalize email
        $data['email'] = $this->normalizeEmail($data['email']);

        // Check if email already exists
        if ($this->emailExists($data['email'])) {
            return ['success' => false, 'message' => 'Email address already registered'];
        }
        
        // Hash password
        $hashedPassword = $this->hashPassword($data['password']);
        if (!$hashedPassword) {
            return ['success' => false, 'message' => 'Server configuration does not support secure password hashing.'];
        }
        
        // Generate verification token
        $verificationToken = bin2hex(random_bytes(32));
        
        try {
            // Prefer inserting verified/active users for a smoother first-run dev experience.
            // If the schema lacks some columns (e.g., updated_at or is_verified), fall back to a minimal insert.
            try {
                $sql = "INSERT INTO {$this->table} (first_name, last_name, email, password_hash, is_active, is_verified, verification_token, created_at, updated_at) 
                        VALUES (?, ?, ?, ?, 1, 1, ?, NOW(), NOW())";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([
                    $data['first_name'],
                    $data['last_name'],
                    $data['email'],
                    $hashedPassword,
                    $verificationToken
                ]);
            } catch (PDOException $e1) {
                // Fallback for older/leaner schemas
                $sql = "INSERT INTO {$this->table} (first_name, last_name, email, password_hash, verification_token, created_at) 
                        VALUES (?, ?, ?, ?, ?, NOW())";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([
                    $data['first_name'],
                    $data['last_name'],
                    $data['email'],
                    $hashedPassword,
                    $verificationToken
                ]);
            }

            $userId = (int)$this->pdo->lastInsertId();

            // Best-effort: assign default 'user' role if role tables exist
            try {
                $roleStmt = $this->pdo->prepare("SELECT id FROM user_roles WHERE name = 'user' LIMIT 1");
                $roleStmt->execute();
                $role = $roleStmt->fetch();
                if ($role) {
                    $assignStmt = $this->pdo->prepare("INSERT INTO user_role_assignments (user_id, role_id) VALUES (?, ?)");
                    $assignStmt->execute([$userId, (int)$role['id']]);
                }
            } catch (PDOException $ignored) {
                // Role tables may not exist; ignore silently
            }
            
            return [
                'success' => true, 
                'message' => 'Registration successful. You can now log in to your account.',
                'user_id' => $userId,
                'verification_token' => $verificationToken
            ];
        } catch (PDOException $e) {
            error_log("Registration Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Registration failed. Please try again.'];
        }
    }
    
    /**
     * Login user
     */
    public function login($email, $password, $remember = false) {
        // Check for too many failed attempts
        if ($this->isAccountLocked($email)) {
            return ['success' => false, 'message' => 'Account temporarily locked due to too many failed attempts. Please try again later.'];
        }
        
        try {
            $sql = "SELECT id, first_name, last_name, email, password_hash, is_verified, is_active, failed_attempts 
                    FROM {$this->table} WHERE email = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$this->normalizeEmail($email)]);
            $user = $stmt->fetch();
            
            if (!$user) {
                $this->recordFailedAttempt($email);
                return ['success' => false, 'message' => 'Invalid email or password'];
            }
            
            // Verify password (supports legacy formats and migrates)
            if (!$this->verifyAndMigratePassword($password, $user['password_hash'], $user['id'])) {
                $this->recordFailedAttempt($email);
                return ['success' => false, 'message' => 'Invalid email or password'];
            }
            
            // Check if account is verified
            if (!$user['is_verified']) {
                return ['success' => false, 'message' => 'Please verify your email address before logging in'];
            }
            
            // Check if account is active
            if (!$user['is_active']) {
                return ['success' => false, 'message' => 'Your account has been deactivated. Please contact support.'];
            }
            
            // Reset failed attempts
            $this->resetFailedAttempts($email);
            
            // Update last login
            $this->updateLastLogin($user['id']);
            
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['logged_in'] = true;
            $_SESSION['login_time'] = time();
            
            // Handle remember me
            if ($remember) {
                $this->setRememberToken($user['id']);
            }
            
            return [
                'success' => true, 
                'message' => 'Login successful',
                'user' => [
                    'id' => $user['id'],
                    'name' => $user['first_name'] . ' ' . $user['last_name'],
                    'email' => $user['email']
                ]
            ];
        } catch (PDOException $e) {
            error_log("Login Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Login failed. Please try again.'];
        }
    }
    
    /**
     * Logout user
     */
    public function logout() {
        // Clear remember token if exists
        if (isset($_SESSION['user_id'])) {
            $this->clearRememberToken($_SESSION['user_id']);
        }
        
        // Clear session
        $_SESSION = [];
        session_destroy();
        
        // Clear remember cookie
        if (isset($_COOKIE['remember_token'])) {
            setcookie('remember_token', '', time() - 3600, '/');
        }
        
        return ['success' => true, 'message' => 'Logged out successfully'];
    }
    
    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    /**
     * Get current user data
     */
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        try {
            $sql = "SELECT id, first_name, last_name, email, role, created_at, last_login 
                    FROM {$this->table} WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$_SESSION['user_id']]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Get Current User Error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Validate registration data
     */
    private function validateRegistration($data) {
        $errors = [];
        
        // First name validation
        if (empty($data['first_name']) || strlen(trim($data['first_name'])) < 2) {
            $errors[] = 'First name must be at least 2 characters long';
        }
        
        // Last name validation
        if (empty($data['last_name']) || strlen(trim($data['last_name'])) < 2) {
            $errors[] = 'Last name must be at least 2 characters long';
        }
        
        // Email validation
        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please provide a valid email address';
        }
        
        // Password validation
        if (empty($data['password']) || strlen($data['password']) < PASSWORD_MIN_LENGTH) {
            $errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long';
        }
        
        // Password strength validation
        if (!$this->isPasswordStrong($data['password'])) {
            $errors[] = 'Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character';
        }
        
        // Confirm password
        if ($data['password'] !== $data['confirm_password']) {
            $errors[] = 'Passwords do not match';
        }
        
        return empty($errors) ? ['success' => true] : ['success' => false, 'message' => implode(', ', $errors)];
    }
    
    /**
     * Check if password is strong
     */
    private function isPasswordStrong($password) {
        return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]/', $password);
    }
    
    /**
     * Check if email exists
     */
    private function emailExists($email) {
        try {
            $sql = "SELECT id FROM {$this->table} WHERE email = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$this->normalizeEmail($email)]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Email Check Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Check if account is locked
     */
    private function isAccountLocked($email) {
        try {
            $sql = "SELECT failed_attempts, last_failed_attempt FROM {$this->table} WHERE email = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$this->normalizeEmail($email)]);
            $result = $stmt->fetch();
            
            if ($result && $result['failed_attempts'] >= MAX_LOGIN_ATTEMPTS) {
                $timeDiff = time() - strtotime($result['last_failed_attempt']);
                return $timeDiff < LOGIN_LOCKOUT_TIME;
            }
            
            return false;
        } catch (PDOException $e) {
            error_log("Account Lock Check Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Record failed login attempt
     */
    private function recordFailedAttempt($email) {
        try {
            $sql = "UPDATE {$this->table} SET failed_attempts = failed_attempts + 1, last_failed_attempt = NOW() WHERE email = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$this->normalizeEmail($email)]);
        } catch (PDOException $e) {
            error_log("Record Failed Attempt Error: " . $e->getMessage());
        }
    }
    
    /**
     * Reset failed attempts
     */
    private function resetFailedAttempts($email) {
        try {
            $sql = "UPDATE {$this->table} SET failed_attempts = 0, last_failed_attempt = NULL WHERE email = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$this->normalizeEmail($email)]);
        } catch (PDOException $e) {
            error_log("Reset Failed Attempts Error: " . $e->getMessage());
        }
    }
    
    /**
     * Update last login time
     */
    private function updateLastLogin($userId) {
        try {
            $sql = "UPDATE {$this->table} SET last_login = NOW() WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$userId]);
        } catch (PDOException $e) {
            error_log("Update Last Login Error: " . $e->getMessage());
        }
    }
    
    /**
     * Set remember token
     */
    private function setRememberToken($userId) {
        $token = bin2hex(random_bytes(32));
        $hashedToken = password_hash($token, PASSWORD_DEFAULT);
        
        try {
            $sql = "UPDATE {$this->table} SET remember_token = ? WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$hashedToken, $userId]);
            
            // Set cookie for 30 days
            setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/', '', isset($_SERVER['HTTPS']), true);
        } catch (PDOException $e) {
            error_log("Set Remember Token Error: " . $e->getMessage());
        }
    }
    
    /**
     * Clear remember token
     */
    private function clearRememberToken($userId) {
        try {
            $sql = "UPDATE {$this->table} SET remember_token = NULL WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$userId]);
        } catch (PDOException $e) {
            error_log("Clear Remember Token Error: " . $e->getMessage());
        }
    }
    
    /**
     * Generate CSRF token
     */
    public function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Verify CSRF token
     */
    public function verifyCSRFToken($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Check if current user is admin
     */
    public function isAdmin() {
        if (!$this->isLoggedIn()) {
            return false;
        }
        
        try {
            $sql = "SELECT role FROM {$this->table} WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
            return $user && $user['role'] === 'admin';
        } catch (PDOException $e) {
            error_log("Admin check error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get user roles
     */
    public function getUserRoles($userId = null) {
        $userId = $userId ?? $_SESSION['user_id'] ?? null;
        if (!$userId) return [];
        
        try {
            $sql = "SELECT ur.id, ur.name, ur.description 
                    FROM user_roles ur 
                    JOIN user_role_assignments ura ON ur.id = ura.role_id 
                    WHERE ura.user_id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$userId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get user roles error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get all users (admin only)
     */
    public function getAllUsers($limit = 50, $offset = 0) {
        if (!$this->isAdmin()) {
            throw new Exception('Unauthorized access');
        }
        
        try {
            $sql = "SELECT id, first_name, last_name, email, role, created_at, 
                           last_login, is_verified, is_active, failed_attempts
                    FROM users 
                    ORDER BY created_at DESC 
                    LIMIT ? OFFSET ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$limit, $offset]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get all users error: " . $e->getMessage());
            throw new Exception('Database error occurred');
        }
    }
    /**
     * Update user status (admin only)
     */
    public function updateUserStatus($userId, $isActive, $isVerified = null) {
        if (!$this->isAdmin()) {
            throw new Exception('Unauthorized access');
        }
        
        try {
            if ($isVerified !== null) {
                $sql = "UPDATE users SET is_active = ?, is_verified = ?, updated_at = NOW() WHERE id = ?";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([$isActive, $isVerified, $userId]);
            } else {
                $sql = "UPDATE users SET is_active = ?, updated_at = NOW() WHERE id = ?";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([$isActive, $userId]);
            }
            
            return ['success' => true, 'message' => 'User status updated successfully'];
        } catch (PDOException $e) {
            error_log("Update user status error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to update user status'];
        }
    }
    
    /**
     * Get system statistics (admin only)
     */
    public function getSystemStats() {
        if (!$this->isAdmin()) {
            throw new Exception('Unauthorized access');
        }
        
        try {
            $stats = [];
            
            // Total users
            $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM users");
            $stats['total_users'] = $stmt->fetch()['count'];
            
            // Active users
            $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1");
            $stats['active_users'] = $stmt->fetch()['count'];
            
            // Verified users
            $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM users WHERE is_verified = 1");
            $stats['verified_users'] = $stmt->fetch()['count'];
            
            // New users this week
            $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
            $stats['new_users_week'] = $stmt->fetch()['count'];
            
            // Total login attempts
            $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM login_attempts");
            $stats['total_login_attempts'] = $stmt->fetch()['count'];
            
            // Failed login attempts today
            $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM login_attempts WHERE success = 0 AND attempted_at >= CURDATE()");
            $stats['failed_attempts_today'] = $stmt->fetch()['count'];
            
            return $stats;
        } catch (PDOException $e) {
            error_log("Get system stats error: " . $e->getMessage());
            throw new Exception('Database error occurred');
        }
    }
    
    /**
     * Create new user (admin only)
     */
    public function createUser($userData) {
        if (!$this->isAdmin()) {
            throw new Exception('Unauthorized access');
        }
        
        // Validate input
        $errors = [];
        
        if (empty($userData['first_name'])) $errors[] = 'First name is required';
        if (empty($userData['last_name'])) $errors[] = 'Last name is required';
        if (empty($userData['email']) || !filter_var($userData['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required';
        }
        if (empty($userData['password']) || strlen($userData['password']) < PASSWORD_MIN_LENGTH) {
            $errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long';
        }
        if (!in_array($userData['role'], ['admin', 'user'])) {
            $errors[] = 'Invalid role selected';
        }
        
        if (!empty($errors)) {
            return ['success' => false, 'message' => implode(', ', $errors)];
        }
        
        // Check if email exists
        if ($this->emailExists($userData['email'])) {
            return ['success' => false, 'message' => 'Email address already exists'];
        }
        
        try {
            $hashedPassword = $this->hashPassword($userData['password']);
            if (!$hashedPassword) {
                return ['success' => false, 'message' => 'Password hashing failed'];
            }
            
            $sql = "INSERT INTO users (first_name, last_name, email, password_hash, role, is_active, is_verified, created_at) 
                    VALUES (?, ?, ?, ?, ?, 1, 1, NOW())";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                $userData['first_name'],
                $userData['last_name'],
                $userData['email'],
                $hashedPassword,
                $userData['role']
            ]);
            
            return ['success' => true, 'message' => 'User created successfully', 'user_id' => $this->pdo->lastInsertId()];
        } catch (PDOException $e) {
            error_log("Create user error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to create user'];
        }
    }
    
    /**
     * Update user information (admin only)
     */
    public function updateUserInfo($userId, $userData) {
        if (!$this->isAdmin()) {
            throw new Exception('Unauthorized access');
        }
        
        try {
            $sql = "UPDATE users SET first_name = ?, last_name = ?, email = ?, role = ?, is_active = ?, updated_at = NOW() WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                $userData['first_name'],
                $userData['last_name'],
                $userData['email'],
                $userData['role'],
                $userData['is_active'] ? 1 : 0,
                $userId
            ]);
            
            return ['success' => true, 'message' => 'User information updated successfully'];
        } catch (PDOException $e) {
            error_log("Update user info error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to update user information'];
        }
    }
    
    /**
     * Change user password (admin only)
     */
    public function changeUserPassword($userId, $newPassword) {
        if (!$this->isAdmin()) {
            throw new Exception('Unauthorized access');
        }
        
        if (strlen($newPassword) < PASSWORD_MIN_LENGTH) {
            return ['success' => false, 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long'];
        }
        
        try {
            $hashedPassword = $this->hashPassword($newPassword);
            if (!$hashedPassword) {
                return ['success' => false, 'message' => 'Password hashing failed'];
            }
            
            $sql = "UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$hashedPassword, $userId]);
            
            return ['success' => true, 'message' => 'Password changed successfully'];
        } catch (PDOException $e) {
            error_log("Change user password error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to change password'];
        }
    }
    
    /**
     * Get user by ID (admin only)
     */
    public function getUserById($userId) {
        if (!$this->isAdmin()) {
            throw new Exception('Unauthorized access');
        }
        
        try {
            $sql = "SELECT id, first_name, last_name, email, role, is_active, is_verified, 
                           failed_attempts, last_login, created_at, updated_at 
                    FROM users WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$userId]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Get user by ID error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Delete user (admin only)
     */
    public function deleteUser($userId) {
        if (!$this->isAdmin()) {
            throw new Exception('Unauthorized access');
        }
        
        // Prevent admin from deleting their own account
        if ($userId == $_SESSION['user_id']) {
            return ['success' => false, 'message' => 'Cannot delete your own account'];
        }
        
        try {
            $sql = "DELETE FROM users WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$userId]);
            
            return ['success' => true, 'message' => 'User deleted successfully'];
        } catch (PDOException $e) {
            error_log("Delete user error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to delete user'];
        }
    }
}
?>
