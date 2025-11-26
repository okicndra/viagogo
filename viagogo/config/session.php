<?php
// Session Configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
function isUserLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'user';
}

// Check if admin is logged in
function isAdminLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

// Require user login
function requireUserLogin() {
    if (!isUserLoggedIn()) {
        header('Location: /viagogo/login.php');
        exit();
    }
}

// Require admin login
function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header('Location: /viagogo/admin/login.php');
        exit();
    }
}

// Get current user ID
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// Get current user type
function getCurrentUserType() {
    return $_SESSION['user_type'] ?? null;
}

// Logout
function logout() {
    $user_type = $_SESSION['user_type'] ?? null;
    session_unset();
    session_destroy();
    
    // Redirect based on user type
    if ($user_type === 'admin') {
        header('Location: /viagogo/admin/login.php');
    } else {
        header('Location: /viagogo/index.php');
    }
    exit();
}
?>

