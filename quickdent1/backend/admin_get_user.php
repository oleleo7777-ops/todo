<?php
/**
 * Admin Get User
 * Fetch user + profile by user_id for admin usage
 * Route: GET /backend/admin_get_user.php?user_id=ID
 */

require_once __DIR__ . '/config.php';

// Require admin authentication
require_admin_auth();

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
if ($user_id <= 0) send_error('Missing user_id', 400);

try {
    $stmt = $conn->prepare("SELECT id, username, phone, email FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if (!$res || $res->num_rows === 0) send_error('User not found', 404);
    $user = $res->fetch_assoc();

    $profile = null;
    $p = $conn->prepare("SELECT first_name, last_name, middle_name, gender, address, age, dob FROM profiles WHERE user_id = ? LIMIT 1");
    $p->bind_param('i', $user_id);
    $p->execute();
    $pr = $p->get_result();
    if ($pr && $pr->num_rows > 0) $profile = $pr->fetch_assoc();

    send_success('User loaded', ['user' => $user, 'profile' => $profile]);
} catch (Exception $e) {
    log_error('admin_get_user failed', ['user_id' => $user_id, 'error' => $e->getMessage()]);
    send_error('Failed to load user', 500);
}

?>