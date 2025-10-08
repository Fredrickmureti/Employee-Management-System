<?php
/**
 * Legacy Index Page - Now Redirects to Modern Dashboard
 * 
 * This file maintains backward compatibility by redirecting users
 * to the new modern dashboard interface which provides all the
 * functionality of the original index.php plus much more.
 */

require 'db.php';
require 'auth.php'; // ensure the user is authenticated

// Redirect to modern dashboard
header("Location: dashboard.php");
exit;
?>