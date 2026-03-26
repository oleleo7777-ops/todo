<?php
/**
 * Get User Info API
 * Retrieve user profile information
 * Route: GET /backend/get_user_info.php
 */

require_once 'config.php';

// Require authentication
require_user_auth();

$user_id = get_user_id();

$stmt = $conn->prepare("SELECT id, username, phone, email, created_at FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    send_error('User not found', 404);
}

log_activity('user_info_retrieved', ['user_id' => $user_id]);

// Fetch profile data if exists
$profile = null;
try {
    $p = $conn->prepare("SELECT first_name, last_name, middle_name, gender, address, age FROM profiles WHERE user_id = ? LIMIT 1");
    $p->bind_param("i", $user_id);
    $p->execute();
    $pres = $p->get_result();
    if ($pres && $pres->num_rows > 0) {
        $profile = $pres->fetch_assoc();
    }
} catch (Exception $e) {
    // ignore profile errors but log
    log_error('Failed to fetch profile', ['user_id' => $user_id, 'error' => $e->getMessage()]);
}

// Fetch medical history if exists
$medical = null;
try {
    $m = $conn->prepare("SELECT answers, last_check, other FROM medical_history WHERE user_id = ? LIMIT 1");
    $m->bind_param("i", $user_id);
    $m->execute();
    $mres = $m->get_result();
    if ($mres && $mres->num_rows > 0) {
        $row = $mres->fetch_assoc();
        $answers = null;
        if ($row['answers']) {
            $decoded = json_decode($row['answers'], true);
            if (json_last_error() === JSON_ERROR_NONE) $answers = $decoded;
        }
        $medical = [
            'answers' => $answers,
            'last_check' => $row['last_check'] ?? null,
            'other' => $row['other'] ?? null
        ];
    }
} catch (Exception $e) {
    log_error('Failed to fetch medical history', ['user_id' => $user_id, 'error' => $e->getMessage()]);
}

send_success('User information retrieved', [
    'user' => $user,
    'profile' => $profile,
    'medical' => $medical
]);
?>
