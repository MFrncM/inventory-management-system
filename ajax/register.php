<?php
/**
 * AJAX Registration Handler
 * Corporate Authentication System
 * 
 * @author Your Company
 * @version 1.0.0
 */

// Set JSON header
header('Content-Type: application/json');

// Initialize application
require_once '../config/config.php';
require_once '../classes/User.php';

// Initialize User class
$user = new User($pdo);

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// CSRF Protection
if (!$user->verifyCSRFToken($_POST['_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid security token']);
    exit;
}

// Get and sanitize input
$data = [
    'first_name' => trim($_POST['first_name'] ?? ''),
    'last_name' => trim($_POST['last_name'] ?? ''),
    'email' => filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL),
    'password' => $_POST['password'] ?? '',
    'confirm_password' => $_POST['confirm_password'] ?? ''
];

// Server-side validation
$errors = [];

// First name validation
if (empty($data['first_name'])) {
    $errors['first_name'] = 'First name is required';
} elseif (strlen($data['first_name']) < 2) {
    $errors['first_name'] = 'First name must be at least 2 characters long';
} elseif (!preg_match('/^[a-zA-Z\s\'-]+$/', $data['first_name'])) {
    $errors['first_name'] = 'First name contains invalid characters';
}

// Last name validation
if (empty($data['last_name'])) {
    $errors['last_name'] = 'Last name is required';
} elseif (strlen($data['last_name']) < 2) {
    $errors['last_name'] = 'Last name must be at least 2 characters long';
} elseif (!preg_match('/^[a-zA-Z\s\'-]+$/', $data['last_name'])) {
    $errors['last_name'] = 'Last name contains invalid characters';
}

// Email validation
if (empty($data['email'])) {
    $errors['email'] = 'Email is required';
} elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address';
}

// Password validation
if (empty($data['password'])) {
    $errors['password'] = 'Password is required';
} elseif (strlen($data['password']) < PASSWORD_MIN_LENGTH) {
    $errors['password'] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long';
} elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]/', $data['password'])) {
    $errors['password'] = 'Password must contain uppercase, lowercase, number, and special character';
}

// Confirm password validation
if (empty($data['confirm_password'])) {
    $errors['confirm_password'] = 'Please confirm your password';
} elseif ($data['password'] !== $data['confirm_password']) {
    $errors['confirm_password'] = 'Passwords do not match';
}

// Check for common passwords (basic implementation)
$commonPasswords = ['password', '123456', '123456789', 'qwerty', 'abc123', 'password123'];
if (in_array(strtolower($data['password']), $commonPasswords)) {
    $errors['password'] = 'Please choose a more secure password';
}

// Terms acceptance (if you want to add this)
if (!isset($_POST['terms'])) {
    $errors['terms'] = 'You must accept the terms and conditions';
}

// Return validation errors
if (!empty($errors)) {
    echo json_encode([
        'success' => false,
        'message' => 'Please correct the errors below',
        'errors' => $errors
    ]);
    exit;
}

// Check rate limiting - prevent too many registration attempts
$clientIP = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$timeFrame = date('Y-m-d H:i:s', strtotime('-1 hour'));

try {
    $rateLimitSql = "SELECT COUNT(*) as attempts FROM login_attempts 
                     WHERE ip_address = ? AND attempted_at > ? AND success = 0";
    $rateLimitStmt = $pdo->prepare($rateLimitSql);
    $rateLimitStmt->execute([$clientIP, $timeFrame]);
    $attempts = $rateLimitStmt->fetch()['attempts'];
    
    if ($attempts > 10) {
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'message' => 'Too many failed attempts. Please try again later.'
        ]);
        exit;
    }
} catch (PDOException $e) {
    error_log("Rate limiting check error: " . $e->getMessage());
}

// Attempt registration
$registrationResult = $user->register($data);

// Log registration attempt
try {
    $logSql = "INSERT INTO login_attempts (email, ip_address, user_agent, success, attempted_at) VALUES (?, ?, ?, ?, NOW())";
    $logStmt = $pdo->prepare($logSql);
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $logStmt->execute([$data['email'], $clientIP, $userAgent, $registrationResult['success']]);
} catch (PDOException $e) {
    error_log("Registration attempt logging error: " . $e->getMessage());
}

// Prepare response
if ($registrationResult['success']) {
    // Here you could send verification email
    // For now, we'll just return success
    
    echo json_encode([
        'success' => true,
        'message' => $registrationResult['message'] . ' You can now log in to your account.',
        'user_id' => $registrationResult['user_id']
    ]);
    
    // Optional: Send welcome email
    // $this->sendWelcomeEmail($data['email'], $data['first_name'], $registrationResult['verification_token']);
    
} else {
    // Registration failed
    if (strpos($registrationResult['message'], 'already registered') !== false) {
        http_response_code(409); // Conflict
    } else {
        http_response_code(400); // Bad Request
    }
    
    echo json_encode([
        'success' => false,
        'message' => $registrationResult['message']
    ]);
}

/**
 * Send welcome email (placeholder function)
 * You can implement this using PHPMailer or similar
 */
function sendWelcomeEmail($email, $firstName, $verificationToken) {
    // Implementation would go here
    // This would typically use PHPMailer or a service like SendGrid
    
    $subject = 'Welcome to ' . APP_NAME;
    $message = "Dear $firstName,\n\n";
    $message .= "Welcome to " . APP_NAME . "!\n\n";
    $message .= "To verify your email address, please click the following link:\n";
    $message .= APP_URL . "/verify-email.php?token=" . $verificationToken . "\n\n";
    $message .= "If you didn't create this account, please ignore this email.\n\n";
    $message .= "Best regards,\n";
    $message .= APP_NAME . " Team";
    
    $headers = "From: " . SMTP_FROM_EMAIL . "\r\n";
    $headers .= "Reply-To: " . SMTP_FROM_EMAIL . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    
    // Using mail() function - in production, use PHPMailer
    return mail($email, $subject, $message, $headers);
}
?>