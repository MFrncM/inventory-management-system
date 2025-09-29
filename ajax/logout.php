<?php
/**
 * AJAX Logout Handler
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

// Check if user is logged in
if (!$user->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Perform logout
$logoutResult = $user->logout();

// Return result
echo json_encode($logoutResult);
?>