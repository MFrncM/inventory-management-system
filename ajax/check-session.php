<?php
/**
 * AJAX Session Check Handler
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

// Check session validity
$isValid = $user->isLoggedIn();
$currentUser = null;

if ($isValid) {
    $currentUser = $user->getCurrentUser();
    
    // Additional checks
    if (!$currentUser) {
        $isValid = false;
    } else {
        // Check if session has expired (optional additional check)
        $sessionTimeout = 3600; // 1 hour in seconds
        if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > $sessionTimeout) {
            $user->logout();
            $isValid = false;
        }
    }
}

// Prepare response
$response = [
    'valid' => $isValid,
    'timestamp' => date('c'),
];

if ($isValid && $currentUser) {
    $response['user'] = [
        'id' => $currentUser['id'],
        'name' => $currentUser['first_name'] . ' ' . $currentUser['last_name'],
        'email' => $currentUser['email'],
        'last_login' => $currentUser['last_login']
    ];
}

echo json_encode($response);
?>