<?php


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 * @return bool True if user is logged in, false otherwise
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']) && isset($_SESSION['role']);
}

/**
 * Check if user has admin role
 * @return bool True if user is admin, false otherwise
 */
function isAdmin() {
    return isLoggedIn() && $_SESSION['role'] === 'admin';
}

/**
 * Check if user has employee role
 * @return bool True if user is employee, false otherwise
 */
function isEmployee() {
    return isLoggedIn() && $_SESSION['role'] === 'employee';
}


function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ../login.php');
        exit();
    }
}


function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ../dashboard.php');
        exit();
    }
}

function requireEmployee() {
    requireLogin();
    if (!isEmployee()) {
        header('Location: ../dashboard.php');
        exit();
    }
}


function redirectByRole() {
    if (isAdmin()) {
        header('Location: dashboard.php');
    } elseif (isEmployee()) {
        header('Location: dashboard.php');
    } else {
        header('Location: login.php');
    }
    exit();
}
?>