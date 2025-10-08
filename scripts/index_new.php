<?php
/**
 * Main Entry Point - Redirects to Modern Dashboard
 * 
 * This file maintains backward compatibility by redirecting users
 * to the new modern dashboard interface which provides all the
 * functionality of the original simple employee listing plus
 * advanced features like charts, statistics, and modern UI.
 */

session_start();
require 'db.php';
require 'auth.php'; // ensure the user is authenticated

// Redirect to modern dashboard with enhanced features
header("Location: dashboard.php");
exit;
?>