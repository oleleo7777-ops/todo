<?php
/**
 * Logout Handler
 * Destroy user/admin session and clear authentication
 * Route: GET/POST /backend/logout.php
 */

require_once 'config.php';

// Log the logout action
$user_id = get_user_id() ?? get_admin_id() ?? null;
if ($user_id) {
    log_activity('logout', ['user_id' => $user_id]);
}

// Clear session data
$_SESSION = [];

// Destroy session
session_destroy();

// Clear cookies
if (isset($_COOKIE['admin_remember_token'])) {
    setcookie('admin_remember_token', '', time() - 3600, '/');
}

// Clear PHPSESSID
setcookie(session_name(), '', time() - 3600, '/');

// Respond with success
send_success('Logged out successfully', [
    'redirect' => '../'
]);
?>
