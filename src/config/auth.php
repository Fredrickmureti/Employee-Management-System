<?php
/**
 * Authentication Middleware
 * 
 * This file provides session-based authentication for protected pages.
 * Include this file in any page that requires user authentication.
 * 
 * How it works:
 * 1. Starts/resumes the PHP session
 * 2. Checks if user is logged in (session contains user_id)
 * 3. If not logged in, redirects to login page
 * 4. If logged in, allows access to continue
 * 
 * Usage: Include at the top of protected pages
 * require 'auth.php';
 */

// Start or resume the PHP session
// Sessions allow us to store user data across multiple page requests
session_start();

/**
 * Authentication Check
 * 
 * We check if the session contains a 'user_id' which is set during login.
 * This is a simple but effective way to verify if a user is authenticated.
 */
if (!isset($_SESSION["user_id"])) {
    /**
     * User is not authenticated - redirect to login page
     * 
     * The header() function sends an HTTP redirect response to the browser.
     * The exit statement ensures no further code executes after the redirect.
     */
    header("Location: login.php");
    exit; // Critical: prevents code execution after redirect
}

/**
 * If execution reaches this point, the user is authenticated
 * and the protected page content will be loaded.
 */

/**
 * Security Notes:
 * 
 * 1. Session Security:
 *    - Sessions are stored server-side (more secure than cookies)
 *    - Session ID is passed via cookie (automatic by PHP)
 *    - Sessions expire when browser closes or after inactivity
 * 
 * 2. Best Practices:
 *    - Always call session_start() before using $_SESSION
 *    - Use exit after header redirects
 *    - Store minimal data in sessions (just user ID, not sensitive data)
 *    - Consider session timeout for enhanced security
 * 
 * 3. Improvements for Production:
 *    - Add session timeout mechanism
 *    - Implement session regeneration on login
 *    - Add CSRF protection for forms
 *    - Use HTTPS to protect session cookies
 */

/**
 * Helper function to check if user is logged in (optional)
 * This can be useful for conditional displays without redirects
 */
function is_logged_in() {
    return isset($_SESSION["user_id"]);
}

/**
 * Helper function to get current user ID (optional)
 */
function get_current_user_id() {
    return $_SESSION["user_id"] ?? null;
}

/**
 * Helper function to get current username (optional)
 */
function get_current_username() {
    return $_SESSION["username"] ?? null;
}
?>
