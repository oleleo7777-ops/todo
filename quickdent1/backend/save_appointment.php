<?php
/**
 * Save Appointment API
 * Create new appointment for authenticated user
 * Route: POST /backend/save_appointment.php
 */

require_once 'config.php';

// Require authentication
require_user_auth();

$input = get_json_input();
$user_id = get_user_id();
$appointment_date = sanitize_input($input['appointment_date'] ?? '');
$appointment_time = sanitize_input($input['appointment_time_24'] ?? '');
$reason = sanitize_input($input['reason'] ?? '');
$duration_min = (int)($input['duration_min'] ?? 30);
$provider = sanitize_input($input['provider'] ?? '');
$contact = sanitize_input($input['contact'] ?? '');

// Validation
if (empty($appointment_date) || empty($appointment_time) || empty($reason)) {
    send_error('Missing required fields', 400);
}

// Validate date format (YYYY-MM-DD)
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $appointment_date)) {
    send_error('Invalid date format', 400);
}

// Validate time format (HH:MM)
if (!preg_match('/^\d{2}:\d{2}$/', $appointment_time)) {
    send_error('Invalid time format', 400);
}

// Check if appointment date is in the future
$appointment_datetime = strtotime($appointment_date . ' ' . $appointment_time);
if ($appointment_datetime <= time()) {
    send_error('Appointment must be in the future', 400);
}

// Get user info
$stmt = $conn->prepare("SELECT username, phone FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    send_error('User not found', 404);
}

$patient_name = $user['username'];
$patient_contact = $contact ?? $user['phone'];

// Insert appointment
$stmt = $conn->prepare(
    "INSERT INTO appointments (user_id, patient, appointment_date, appointment_time_24, reason, duration_min, provider, contact, status, notes) 
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?)"
);

$notes = json_encode(['created_by_user' => $user_id, 'created_at' => date('Y-m-d H:i:s')]);

$stmt->bind_param(
    "issssisss",
    $user_id,
    $patient_name,
    $appointment_date,
    $appointment_time,
    $reason,
    $duration_min,
    $provider,
    $patient_contact,
    $notes
);

// Prevent duplicate appointment: same date, time and same user or patient name
$dup = $conn->prepare("SELECT id FROM appointments WHERE appointment_date = ? AND appointment_time_24 = ? AND (user_id = ? OR patient = ?) LIMIT 1");
$dup->bind_param('ssis', $appointment_date, $appointment_time, $user_id, $patient_name);
$dup->execute();
$dres = $dup->get_result();
if ($dres && $dres->num_rows > 0) {
    $exist = $dres->fetch_assoc();
    $appointment_id = $exist['id'];
    send_success('Appointment already exists', [
        'appointment' => [
            'id' => $appointment_id,
            'date' => $appointment_date,
            'time' => $appointment_time,
            'status' => 'Pending'
        ]
    ], 200);
    exit;
}

if ($stmt->execute()) {
    $appointment_id = $conn->insert_id;
    log_activity('appointment_created', ['appointment_id' => $appointment_id, 'user_id' => $user_id]);
    
    send_success('Appointment saved successfully', [
        'appointment' => [
            'id' => $appointment_id,
            'date' => $appointment_date,
            'time' => $appointment_time,
            'status' => 'Pending'
        ]
    ], 201);
} else {
    log_error('Failed to save appointment', ['user_id' => $user_id, 'error' => $conn->error]);
    send_error('Failed to save appointment', 500);
}
?>
