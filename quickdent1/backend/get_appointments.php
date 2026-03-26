<?php
/**
 * Get Appointments API
 * Retrieve appointments for authenticated user
 * Route: GET /backend/get_appointments.php
 */

require_once 'config.php';

// Require authentication
require_user_auth();

$user_id = get_user_id();

// Get user info
$stmt = $conn->prepare("SELECT username FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    send_error('User not found', 404);
}

$patient_name = $user['username'];

// Get appointments for this patient, ordered by date
$stmt = $conn->prepare(
    "SELECT id, appointment_date, appointment_time_24, reason, status, provider, notes 
     FROM appointments 
     WHERE patient = ? 
     ORDER BY appointment_date DESC, appointment_time_24 DESC 
     LIMIT 50"
);
$stmt->bind_param("s", $patient_name);
$stmt->execute();
$result = $stmt->get_result();

$appointments = [];
while ($row = $result->fetch_assoc()) {
    // Parse notes if JSON
    if (!empty($row['notes'])) {
        $row['notes'] = json_decode($row['notes'], true);
    }
    $appointments[] = $row;
}

log_activity('appointments_retrieved', ['user_id' => $user_id, 'count' => count($appointments)]);

send_success('Appointments retrieved', [
    'appointments' => $appointments,
    'count' => count($appointments)
]);
?>
