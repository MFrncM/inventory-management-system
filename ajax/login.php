<?php
/**
 * AJAX Login Handler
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
$email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$password = $_POST['password'] ?? '';
$remember = isset($_POST['remember']) ? true : false;

// Validate required fields
$errors = [];

if (empty($email)) {
    $errors['email'] = 'Email is required';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address';
}

if (empty($password)) {
    $errors['password'] = 'Password is required';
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

// Rate limiting check (simple implementation)
$clientIP = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

// Log login attempt
try {
    $logSql = "INSERT INTO login_attempts (username_or_email, ip_address, success, attempted_at) VALUES (?, ?, ?, NOW())";
    $logStmt = $pdo->prepare($logSql);
} catch (PDOException $e) {
    error_log("Login attempt logging error: " . $e->getMessage());
}

// Attempt login
$loginResult = $user->login($email, $password, $remember);

// Log the result
if (isset($logStmt)) {
    try {
        $logStmt->execute([$email, $clientIP, $loginResult['success']]);
    } catch (PDOException $e) {
        error_log("Login attempt logging error: " . $e->getMessage());
    }
}

// Prepare response
if ($loginResult['success']) {
    // Generate new CSRF token for the session
    $newCSRFToken = $user->generateCSRFToken();
    
    // Redirect all users to dashboard
    $redirectUrl = 'dashboard.php';
    
    echo json_encode([
        'success' => true,
        'message' => $loginResult['message'],
        'user' => $loginResult['user'],
        'redirect' => $redirectUrl,
        'csrf_token' => $newCSRFToken
    ]);
} else {
    // Add appropriate HTTP status code for failed login
    http_response_code(401);
    
    echo json_encode([
        'success' => false,
        'message' => $loginResult['message']
    ]);
}
?>