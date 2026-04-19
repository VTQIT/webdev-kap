<?php
require_once '../includes/functions.php';
startSession();

// Log the logout activity
if (isset($_SESSION['admin_id'])) {
    logActivity(null, 'Admin logged out', "Admin {$_SESSION['admin_username']} logged out");
}

// Clear all session data
$_SESSION = array();

// Destroy session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destroy session
session_destroy();

// Redirect to admin login
$_SESSION['toast'] = ['type' => 'success', 'message' => 'You have been logged out.'];
redirect('login.php');
?>
