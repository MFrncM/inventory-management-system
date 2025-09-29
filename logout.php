<?php
/**
 * Logout Page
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

// Perform logout if user is logged in
if ($user->isLoggedIn()) {
    $user->logout();
}

// Always redirect to login page
header('Location: login.php?logout=1');
exit;
