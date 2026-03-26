<?php
/**
 * Check User Authentication
 * Verify if user session is active
 * Route: GET /backend/check_user_auth.php
 */

// Start session with config
require_once 'config.php';

// Check if user is authenticated
$is_authenticated = check_user_auth();

if ($is_authenticated) {
    send_success('User is authenticated', [
        'authenticated' => true,
        'username' => $_SESSION['username'] ?? '',
        'user' => [
            'id' => get_user_id(),
            'username' => $_SESSION['username'] ?? '',
            'phone' => $_SESSION['phone'] ?? '',
            'email' => $_SESSION['email'] ?? ''
        ]
    ], 200);
} else {
    send_success('Not authenticated', [
        'authenticated' => false
    ], 200);
}
?>
