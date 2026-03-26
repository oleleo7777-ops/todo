<?php
/**
 * Admin Link Appointment to User
 * POST { appointment_id, identifier }
 * identifier may be user_id (int) or email/phone/username (string)
 */

require_once __DIR__ . '/config.php';

require_admin_auth();

$input = get_json_input();
$appointment_id = isset($input['appointment_id']) ? intval($input['appointment_id']) : 0;
$identifier = $input['identifier'] ?? '';

if ($appointment_id <= 0 || !$identifier) send_error('Missing parameters', 400);

try {
    $found = find_user_by_identifier($identifier);
    if (empty($found['user'])) {
        send_error('User not found', 404);
    }
    $user_id = intval($found['user']['id']);
    $matched_by = $found['matched_by'] ?? null;

    $u2 = $conn->prepare("UPDATE appointments SET user_id = ? WHERE id = ?");
    $u2->bind_param('ii', $user_id, $appointment_id);
    $u2->execute();

    log_activity('admin_link_appointment', ['admin_id' => get_admin_id(), 'appointment_id' => $appointment_id, 'user_id' => $user_id, 'matched_by' => $matched_by]);

    send_success('Appointment linked', ['user_id' => $user_id, 'matched_by' => $matched_by]);
} catch (Exception $e) {
    log_error('Failed to link appointment', ['error' => $e->getMessage()]);
    send_error('Failed to link appointment', 500);
}

?>
