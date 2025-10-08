<?php
/**
 * Flash Message System
 * 
 * Flash messages provide user feedback for actions (success, error, info).
 * They are stored in the session and displayed once, then automatically cleared.
 * This follows the "PRG" (Post-Redirect-Get) pattern for better user experience.
 * 
 * Usage:
 * - set_flash('success', 'Employee created successfully!');
 * - display_flash(); // Shows and clears the message
 */

// Ensure session is started for flash message storage
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Set a flash message to be displayed on the next page load
 * 
 * @param string $type    Message type ('success', 'error', 'info', 'warning')
 * @param string $message The message text to display
 */
function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Display flash message if it exists, then clear it from session
 * 
 * This function outputs HTML directly and should be called in the template
 * where you want the flash message to appear (usually near the top of the page).
 */
function display_flash() {
    // Check if flash message exists in session
    if (isset($_SESSION['flash'])) {
        $type = $_SESSION['flash']['type'];
        $message = htmlspecialchars($_SESSION['flash']['message']); // XSS protection
        
        // Define colors for different message types
        $colors = [
            'success' => '#28a745',  // Green
            'error'   => '#dc3545',  // Red
            'info'    => '#17a2b8',  // Blue
            'warning' => '#ffc107',  // Yellow
        ];
        
        // Get color for message type, default to blue if type not found
        $backgroundColor = $colors[$type] ?? $colors['info'];
        
        // Output styled flash message
        echo "<div style='
            background: {$backgroundColor}; 
            color: white; 
            padding: 12px 15px; 
            border-radius: 5px; 
            margin: 10px 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            font-weight: 500;
        '>";
        echo "<span style='margin-right: 8px;'>";
        
        // Add icon based on message type
        switch ($type) {
            case 'success':
                echo "✅";
                break;
            case 'error':
                echo "❌";
                break;
            case 'warning':
                echo "⚠️";
                break;
            case 'info':
            default:
                echo "ℹ️";
                break;
        }
        
        echo "</span>";
        echo $message;
        echo "</div>";

        // Clear the flash message after displaying it (single-use)
        unset($_SESSION['flash']);
    }
}

/**
 * Check if a flash message exists without displaying it
 * 
 * @return bool True if flash message exists, false otherwise
 */
function has_flash() {
    return isset($_SESSION['flash']);
}

/**
 * Get flash message data without clearing it
 * 
 * @return array|null Flash message array or null if none exists
 */
function get_flash() {
    return $_SESSION['flash'] ?? null;
}

/**
 * Clear flash message without displaying it
 */
function clear_flash() {
    unset($_SESSION['flash']);
}

/**
 * Flash Message Best Practices:
 * 
 * 1. Always set flash messages before redirects
 * 2. Use appropriate message types for user clarity
 * 3. Keep messages concise and actionable
 * 4. Display flash messages prominently on the destination page
 * 5. Messages are automatically cleared after one display
 * 
 * Example workflow:
 * 1. User submits form (POST request)
 * 2. Server processes data
 * 3. Server sets flash message: set_flash('success', 'Data saved!')
 * 4. Server redirects to another page (GET request)
 * 5. New page displays flash: display_flash()
 * 6. Message is cleared from session automatically
 */
