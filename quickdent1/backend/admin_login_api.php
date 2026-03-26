<?php
/**
 * Admin Login API
 * Handles admin authentication with security measures
 * Route: POST /backend/admin_login_api.php
 */

// Include config FIRST - this starts the session with proper settings
require_once 'config.php';

$input = get_json_input();
$admin_id = sanitize_input($input['admin_id'] ?? '');
$admin_password = $input['admin_password'] ?? '';
$remember = (bool)($input['remember'] ?? false);

// Validate inputs
if (empty($admin_id) || empty($admin_password)) {
    log_activity('admin_login_attempt', ['status' => 'missing_fields']);
    send_error('Admin ID and password are required', 400);
}

// Query admin user
$sql = "SELECT id, username, password, email FROM users WHERE username = ? AND role = 'admin' LIMIT 1";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    log_error('Admin query failed', ['error' => $conn->error]);
    send_error('Database error', 500);
}

$stmt->bind_param("s", $admin_id);
$stmt->execute();
$result = $stmt->get_result();

// Check if admin exists
if ($result->num_rows !== 1) {
    log_activity('admin_login_failed', ['reason' => 'invalid_credentials', 'admin_id' => $admin_id]);
    send_error('Invalid admin ID or password', 401);
}

$admin = $result->fetch_assoc();

// Verify password using secure password hashing only
// IMPORTANT: password_hash() must be used during admin account creation
if (!password_verify($admin_password, $admin['password'])) {
    log_activity('admin_login_failed', ['reason' => 'wrong_password', 'admin_id' => $admin_id]);
    send_error('Invalid admin ID or password', 401);
}

// Set session variables
$_SESSION['admin_logged_in'] = true;
$_SESSION['admin_id'] = $admin['id'];
$_SESSION['username'] = $admin['username'];
$_SESSION['email'] = $admin['email'] ?? '';

// Optional: Remember me functionality (30 days)
if ($remember) {
    set_secure_cookie('admin_remember_token', generate_token(32), 86400 * 30);
}

log_activity('admin_login', ['admin_id' => $admin['id'], 'username' => $admin['username']]);

// ===== CRITICAL: Session Persistence =====
// Must write session to disk BEFORE sending JSON response
session_write_close();

// Send success response with redirect
send_success('Admin login successful', [
    'redirect' => 'admin/index.php',
    'authenticated' => true,
    'admin' => [
        'id' => $admin['id'],
        'username' => $admin['username']
    ]
]);
?>
