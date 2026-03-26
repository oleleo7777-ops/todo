<?php
/**
 * Admin Update Profile
 * Allows admin to update a user's account and profile by user_id
 * Route: POST /backend/admin_update_profile.php
 */

require_once __DIR__ . '/config.php';

// Require admin authentication
require_admin_auth();

$input = get_json_input();
$user_id = isset($input['user_id']) ? intval($input['user_id']) : 0;
if ($user_id <= 0) send_error('Missing user_id', 400);

$phone = sanitize_input($input['phone'] ?? '');
$email = sanitize_input($input['email'] ?? '');
$first_name = sanitize_input($input['first_name'] ?? '');
$last_name = sanitize_input($input['last_name'] ?? '');
$middle_name = sanitize_input($input['middle_name'] ?? '');
$gender = sanitize_input($input['gender'] ?? '');
$address = sanitize_input($input['address'] ?? '');
$age = isset($input['age']) && $input['age'] !== '' ? intval($input['age']) : null;

try {
    // Update users table (phone/email) if provided
    if ($phone !== '' || $email !== '') {
        $fields = [];
        $types = '';
        $vals = [];
        if ($phone !== '') { $fields[] = 'phone = ?'; $types .= 's'; $vals[] = $phone; }
        if ($email !== '') { $fields[] = 'email = ?'; $types .= 's'; $vals[] = $email; }
        $types .= 'i'; $vals[] = $user_id;
        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$vals);
        $stmt->execute();
    }

    // Upsert profile
    $pstmt = $conn->prepare("SELECT id FROM profiles WHERE user_id = ? LIMIT 1");
    $pstmt->bind_param('i', $user_id);
    $pstmt->execute();
    $pres = $pstmt->get_result();
    if ($pres && $pres->num_rows > 0) {
        $prow = $pres->fetch_assoc();
        $pid = $prow['id'];
        if ($age === null) {
            $upd = $conn->prepare("UPDATE profiles SET first_name = ?, last_name = ?, middle_name = ?, gender = ?, address = ?, age = NULL, updated_at = NOW() WHERE id = ?");
            $upd->bind_param('sssssi', $first_name, $last_name, $middle_name, $gender, $address, $pid);
        } else {
            $upd = $conn->prepare("UPDATE profiles SET first_name = ?, last_name = ?, middle_name = ?, gender = ?, address = ?, age = ?, updated_at = NOW() WHERE id = ?");
            $upd->bind_param('sssssii', $first_name, $last_name, $middle_name, $gender, $address, $age, $pid);
        }
        $upd->execute();
    } else {
        if ($age === null) {
            $ins = $conn->prepare("INSERT INTO profiles (user_id, first_name, last_name, middle_name, gender, address, age, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NULL, NOW(), NOW())");
            $ins->bind_param('isssss', $user_id, $first_name, $last_name, $middle_name, $gender, $address);
        } else {
            $ins = $conn->prepare("INSERT INTO profiles (user_id, first_name, last_name, middle_name, gender, address, age, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
            $ins->bind_param('isssssi', $user_id, $first_name, $last_name, $middle_name, $gender, $address, $age);
        }
        $ins->execute();
    }

    log_activity('admin_updated_user_profile', ['admin_id' => get_admin_id(), 'user_id' => $user_id]);
    send_success('Profile updated');
} catch (Exception $e) {
    log_error('Admin update profile failed', ['admin_id' => get_admin_id(), 'user_id' => $user_id, 'error' => $e->getMessage()]);
    send_error('Failed to update profile', 500);
}

?>
