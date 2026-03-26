<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once __DIR__ . '/db.php';

$action = $_GET['action'] ?? 'book';

function jsonBody() {
  $input = file_get_contents('php://input');
  if (!$input) return [];
  $data = json_decode($input, true);
  return is_array($data) ? $data : [];
}

try {
  if ($action === 'book') {
    // User books an appointment - creates record with 'Pending' status for admin review
    $b = jsonBody();
    
    // Log the incoming request
    error_log('[USER_API] Booking request: ' . json_encode($b));
    
    if (!$b['patient'] || !$b['appointment_date'] || !$b['appointment_time_24']) {
      http_response_code(400);
      echo json_encode(['ok' => false, 'error' => 'Missing required fields: patient, appointment_date, appointment_time_24']);
      exit;
    }

    try {
      $stmt = $pdo->prepare("INSERT INTO appointments (patient, appointment_date, appointment_time_24, duration_min, reason, contact, notes, status)
                             VALUES (:patient, :appointment_date, :appointment_time_24, :duration_min, :reason, :contact, :notes, :status)");
      $stmt->execute([
        ':patient' => $b['patient'],
        ':appointment_date' => $b['appointment_date'],
        ':appointment_time_24' => $b['appointment_time_24'],
        ':duration_min' => $b['duration_min'] ?? 30,
        ':reason' => $b['reason'] ?? null,
        ':contact' => $b['contact'] ?? null,
        ':notes' => $b['notes'] ?? null,
        ':status' => 'Pending', // User bookings start as Pending for admin approval
      ]);

      $id = $pdo->lastInsertId();
      error_log('[USER_API] Booking saved with ID: ' . $id);
      
      $stmt2 = $pdo->prepare("SELECT * FROM appointments WHERE id = :id");
      $stmt2->execute([':id' => $id]);
      $appointment = $stmt2->fetch();

      echo json_encode([
        'ok' => true,
        'id' => $id,
        'message' => 'Appointment request submitted! Your booking is pending admin approval.',
        'appointment' => $appointment
      ]);
    } catch (Exception $e) {
      error_log('[USER_API] Error saving booking: ' . $e->getMessage());
      http_response_code(500);
      echo json_encode(['ok' => false, 'error' => 'Failed to save booking', 'details' => $e->getMessage()]);
    }
    exit;
  }

  if ($action === 'available_slots') {
    // Get available time slots for a given date
    $date = $_GET['date'] ?? null;
    if (!$date) {
      http_response_code(400);
      echo json_encode(['error' => 'Missing date parameter']);
      exit;
    }

    // Define working hours (9 AM to 5 PM, 30-min slots)
    $workingHours = [];
    for ($hour = 9; $hour < 17; $hour++) {
      $workingHours[] = sprintf("%02d:00", $hour);
      $workingHours[] = sprintf("%02d:30", $hour);
    }

    // Get booked slots for this date
    $stmt = $pdo->prepare("SELECT appointment_time_24 FROM appointments WHERE appointment_date = :date AND status IN ('Pending', 'Approved')");
    $stmt->execute([':date' => $date]);
    $booked = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);

    // Available slots are working hours minus booked
    $available = array_diff($workingHours, $booked);

    echo json_encode([
      'date' => $date,
      'available_slots' => array_values($available),
      'booked_slots' => $booked
    ]);
    exit;
  }

  if ($action === 'get_user_appointments') {
    // Get appointments for a specific patient
    $patientName = $_GET['patient'] ?? null;
    if (!$patientName) {
      http_response_code(400);
      echo json_encode(['error' => 'Missing patient parameter']);
      exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM appointments WHERE patient = :patient ORDER BY appointment_date DESC, appointment_time_24 DESC");
    $stmt->execute([':patient' => $patientName]);
    echo json_encode($stmt->fetchAll());
    exit;
  }

  http_response_code(400);
  echo json_encode(['error' => 'unknown action']);
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(['error' => 'server error', 'message' => $e->getMessage()]);
}
?>
