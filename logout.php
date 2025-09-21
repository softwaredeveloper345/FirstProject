<?php
require_once 'includes/config.php';

// Check if user is logged in
if (isset($_SESSION['user_id'])) {
    // Log the logout activity
    $user = new User();
    $user->logActivity($_SESSION['user_id'], 'logout', 'User logged out');
    
    // Destroy session
    session_destroy();
}

// Redirect to login page
header('Location: login.php?logged_out=1');
exit();
?>