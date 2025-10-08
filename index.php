<?php
/**
 * Employee Management System
 * Main Entry Point
 * 
 * @author Fredrick Mureti
 * @version 2.0
 * @since 2025
 */

// Start session and include authentication
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Redirect to login page
    header('Location: src/pages/login.php');
    exit;
}

// If logged in, redirect to dashboard
header('Location: src/pages/dashboard.php');
exit;
?>
