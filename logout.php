<?php
require_once 'includes/functions.php';
startSession();

// Log the logout activity if user was logged in
if (isset($_SESSION['user_id'])) {
    logActivity($_SESSION['user_id'], 'User logged out', 'Session ended');
}

// Clear all session data
$_SESSION = array();

// Destroy session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destroy session
session_destroy();

// Redirect to home page
$_SESSION['toast'] = ['type' => 'success', 'message' => 'You have been logged out successfully.'];
redirect('index.php');
?>
