<?php
/**
 * Save Assessment API
 * Persist medical history (answers) for authenticated user
 * Route: POST /backend/save_assessment.php
 */

require_once 'config.php';

// Require authentication
require_user_auth();

$input = get_json_input();
$user_id = get_user_id();
$answers = $input['answers'] ?? [];
$last_check = sanitize_input($input['last_check'] ?? null);
$other = sanitize_input($input['other'] ?? null);

if (!$user_id) {
    send_error('Authentication required', 401);
}

if (empty($answers) && empty($last_check) && empty($other)) {
    send_error('No assessment data provided', 400);
}

// Store answers as JSON
$answers_json = json_encode($answers, JSON_UNESCAPED_UNICODE);

try {
    // Check if a medical_history row already exists for this user
    $stmt = $conn->prepare("SELECT id FROM medical_history WHERE user_id = ? LIMIT 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        // Update existing
        $row = $result->fetch_assoc();
        $mh_id = $row['id'];
        $upd = $conn->prepare("UPDATE medical_history SET answers = ?, last_check = ?, other = ?, updated_at = NOW() WHERE id = ?");
        $upd->bind_param("sssi", $answers_json, $last_check, $other, $mh_id);
        if ($upd->execute()) {
            // (appointments insertion removed) — notifications now use `medical_notifications` table

            // Notifications and automated emails removed per configuration

            log_activity('medical_history_updated', ['user_id' => $user_id, 'mh_id' => $mh_id]);
            send_success('Medical history updated', ['medical_history_id' => $mh_id]);
        } else {
            log_error('Failed to update medical history', ['user_id' => $user_id, 'error' => $conn->error]);
            send_error('Failed to update medical history', 500);
        }
    } else {
        // Insert new row
        $ins = $conn->prepare("INSERT INTO medical_history (user_id, answers, last_check, other, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())");
        $ins->bind_param("isss", $user_id, $answers_json, $last_check, $other);
        if ($ins->execute()) {
            $mh_id = $conn->insert_id;
            // (appointments insertion removed) — notifications now use `medical_notifications` table

            // Notifications and automated emails removed per configuration

            log_activity('medical_history_created', ['user_id' => $user_id, 'mh_id' => $mh_id]);
            send_success('Medical history saved', ['medical_history_id' => $mh_id]);
        } else {
            log_error('Failed to insert medical history', ['user_id' => $user_id, 'error' => $conn->error]);
            send_error('Failed to save medical history', 500);
        }
    }
} catch (Exception $e) {
    log_error('Exception saving medical history', ['user_id' => $user_id, 'exception' => $e->getMessage()]);
    send_error('Server error', 500);
}

?>