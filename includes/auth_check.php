<?php
require_once __DIR__ . '/functions.php';
startSession();

// Check if user is logged in
if (!isLoggedIn()) {
    $_SESSION['toast'] = ['type' => 'error', 'message' => 'Please login to access this page.'];
    redirect('login.php');
}

// Check if user is approved
if (isset($_SESSION['user_status']) && $_SESSION['user_status'] !== 'approved') {
    session_destroy();
    $_SESSION['toast'] = ['type' => 'warning', 'message' => 'Your account is awaiting admin approval.'];
    redirect('login.php');
}
?>
