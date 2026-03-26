<?php
/**
 * Update User API
 * Update user profile information
 * Route: POST /backend/update_user.php
 */

require_once 'config.php';

// Require authentication
require_user_auth();

$input = get_json_input();
$user_id = get_user_id();
$phone = sanitize_input($input['phone'] ?? '');
$email = sanitize_input($input['email'] ?? '');
$password = $input['password'] ?? null;

// Profile fields (optional)
$first_name = sanitize_input($input['first_name'] ?? '');
$last_name = sanitize_input($input['last_name'] ?? '');
$middle_name = sanitize_input($input['middle_name'] ?? '');
$gender = sanitize_input($input['gender'] ?? '');
$address = sanitize_input($input['address'] ?? '');
$age = isset($input['age']) ? intval($input['age']) : null;

// Validation
if (empty($phone)) {
    send_error('Phone is required', 400);
}

if (!is_valid_phone($phone)) {
    send_error('Invalid phone number', 400);
}

if (!empty($email) && !is_valid_email($email)) {
    send_error('Invalid email address', 400);
}

// Check if new phone is already in use by another user
if ($phone !== $_SESSION['phone']) {
    $stmt = $conn->prepare("SELECT id FROM users WHERE phone = ? AND id != ? LIMIT 1");
    $stmt->bind_param("si", $phone, $user_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        send_error('Phone number already in use', 409);
    }
}

// Build update query
if ($password) {
    if (!is_strong_password($password)) {
        send_error('Password must be at least 6 characters', 400);
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE users SET phone = ?, email = ?, password = ? WHERE id = ?");
    $stmt->bind_param("sssi", $phone, $email, $hashedPassword, $user_id);
} else {
    $stmt = $conn->prepare("UPDATE users SET phone = ?, email = ? WHERE id = ?");
    $stmt->bind_param("ssi", $phone, $email, $user_id);
}

if ($stmt->execute()) {
    // Update session
    $_SESSION['phone'] = $phone;
    $_SESSION['email'] = $email;

    log_activity('user_updated', ['user_id' => $user_id, 'fields' => ['phone', 'email', $password ? 'password' : null]]);

    // Upsert profile details into `profiles` table if any profile fields were provided
    $profile_upsert_ok = true;
    $profile_upsert_error = null;
    try {
        $hasProfileData = ($first_name !== '' || $last_name !== '' || $middle_name !== '' || $gender !== '' || $address !== '' || $age !== null);
        if ($hasProfileData) {
            $pstmt = $conn->prepare("SELECT id FROM profiles WHERE user_id = ? LIMIT 1");
            $pstmt->bind_param("i", $user_id);
            $pstmt->execute();
            $pres = $pstmt->get_result();
            if ($pres && $pres->num_rows > 0) {
                $prow = $pres->fetch_assoc();
                $pid = $prow['id'];
                $upd = $conn->prepare("UPDATE profiles SET first_name = ?, last_name = ?, middle_name = ?, gender = ?, address = ?, age = ?, updated_at = NOW() WHERE id = ?");
                // Ensure age and pid are integers for bind_param
                $age_val = ($age === null) ? null : intval($age);
                if ($age_val === null) {
                    // bind as string and set to NULL via SQL using COALESCE
                    $upd = $conn->prepare("UPDATE profiles SET first_name = ?, last_name = ?, middle_name = ?, gender = ?, address = ?, age = NULL, updated_at = NOW() WHERE id = ?");
                    $upd->bind_param("sssssi", $first_name, $last_name, $middle_name, $gender, $address, $pid);
                } else {
                    $upd->bind_param("sssssii", $first_name, $last_name, $middle_name, $gender, $address, $age_val, $pid);
                }
                $upd->execute();
            } else {
                $ins = $conn->prepare("INSERT INTO profiles (user_id, first_name, last_name, middle_name, gender, address, age, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
                $age_val = ($age === null) ? null : intval($age);
                if ($age_val === null) {
                    $ins = $conn->prepare("INSERT INTO profiles (user_id, first_name, last_name, middle_name, gender, address, age, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NULL, NOW(), NOW())");
                    $ins->bind_param("isssss", $user_id, $first_name, $last_name, $middle_name, $gender, $address);
                } else {
                    $ins->bind_param("isssssi", $user_id, $first_name, $last_name, $middle_name, $gender, $address, $age_val);
                }
                $ins->execute();
            }
        }
    } catch (Exception $e) {
        $profile_upsert_ok = false;
        $profile_upsert_error = $e->getMessage();
        log_error('Failed to upsert profile', ['user_id' => $user_id, 'error' => $e->getMessage()]);
        // continue; do not block user update because profile upsert failed
    }

    $extra = [];
    if (isset($profile_upsert_ok)) $extra['profile_upsert'] = ['ok' => $profile_upsert_ok, 'error' => $profile_upsert_error];
    send_success('User information updated successfully', array_merge($extra, [
        'user' => [
            'username' => $_SESSION['username'] ?? null,
            'phone' => $phone,
            'email' => $email
        ]
    ]));
} else {
    log_error('Failed to update user', ['user_id' => $user_id, 'error' => $conn->error]);
    send_error('Failed to update user information', 500);
}
?>
