<?php
/**
 * Check Admin Authentication
 * Verify if admin session is active
 * Route: GET /backend/check_admin_auth.php
 */

// Start session with config
require_once 'config.php';

$is_authenticated = check_admin_auth();

if ($is_authenticated) {
    send_success('Admin is authenticated', [
        'authenticated' => true,
        'admin' => [
            'id' => get_admin_id(),
            'username' => $_SESSION['username'] ?? '',
            'email' => $_SESSION['email'] ?? ''
        ]
    ]);
} else {
    send_success('Not authenticated', [
        'authenticated' => false
    ], 401);
}
?>
