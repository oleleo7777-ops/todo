<?php
require_once __DIR__ . '/db.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? 'list';

function jsonBody() {
  $input = file_get_contents('php://input');
  if (!$input) return [];
  $data = json_decode($input, true);
  return is_array($data) ? $data : [];
}

try {
  if ($action === 'list') {
    // Return all appointments. Prefer linked profile first_name, then user.username, then appointments.patient
    $sql = "SELECT appointments.*, COALESCE(NULLIF(profiles.first_name, ''), NULLIF(users.username, ''), appointments.patient) AS patient
             FROM appointments
             LEFT JOIN users ON appointments.user_id = users.id
             LEFT JOIN profiles ON users.id = profiles.user_id
             ORDER BY appointment_date DESC, appointment_time_24 ASC";
    $stmt = $pdo->query($sql);
    echo json_encode($stmt->fetchAll());
    exit;
  }

  if ($action === 'stats') {
    $today = date('Y-m-d');
    $weekAgo = date('Y-m-d', strtotime('-6 days'));

    // total appointments
    $stmt = $pdo->query("SELECT COUNT(*) AS total_appointments FROM appointments");
    $total = $stmt->fetch();

    // pending appointments
    $stmt = $pdo->query("SELECT COUNT(*) AS pending_appointments FROM appointments WHERE LOWER(COALESCE(status,'pending')) = 'pending'");
    $pending = $stmt->fetch();

    // today's appointments - use DATE() so DATETIME columns match
    $stmt = $pdo->prepare("SELECT COUNT(*) AS todays_appointments FROM appointments WHERE DATE(appointment_date) = :today");
    $stmt->execute([':today' => $today]);
    $todayRow = $stmt->fetch();

    // total distinct patients
    $stmt = $pdo->query("SELECT COUNT(DISTINCT patient) AS total_patients FROM appointments");
    $patients = $stmt->fetch();

    // weekly distinct patients
    $weekAgo = date('Y-m-d', strtotime('-6 days'));
  $stmt = $pdo->prepare("SELECT COUNT(DISTINCT patient) AS weekly_patients 
             FROM appointments 
             WHERE DATE(appointment_date) BETWEEN :weekAgo AND :today");
$stmt->execute([':weekAgo' => $weekAgo, ':today' => $today]);
$weekly = $stmt->fetch();


    echo json_encode([
      'total_appointments' => (int)($total['total_appointments'] ?? 0),
      'pending_appointments' => (int)($pending['pending_appointments'] ?? 0),
      'todays_appointments' => (int)($todayRow['todays_appointments'] ?? 0),
      'total_patients' => (int)($patients['total_patients'] ?? 0),
      'weekly_patients' => (int)($weekly['weekly_patients'] ?? 0),
    ]);
    exit;
}


  // Recent appointments for dashboard/calendar widgets
  if ($action === 'recent') {
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 6;
    if ($limit <= 0) $limit = 6;
    // Prefer linked profile first name for recent list as well
    $sql = "SELECT appointments.*, COALESCE(NULLIF(profiles.first_name, ''), NULLIF(users.username, ''), appointments.patient) AS patient
            FROM appointments
            LEFT JOIN users ON appointments.user_id = users.id
            LEFT JOIN profiles ON users.id = profiles.user_id
            ORDER BY appointment_date DESC, appointment_time_24 DESC LIMIT :limit";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    echo json_encode($stmt->fetchAll());
    exit;
  }



  if ($action === 'create') {
    $b = jsonBody();
    // If the user is authenticated, attach their user_id and prefer their contact info
    $user_id = $_SESSION['user_id'] ?? null;
    $patientName = $b['patient'] ?? ($_SESSION['username'] ?? 'Patient');
    $contactValue = $b['contact'] ?? ($_SESSION['phone'] ?? null) ?? null;

    // Log session / cookie state to help diagnose missing session when requests come from the user UI
    try {
      if (function_exists('log_activity')) {
        log_activity('appointment_create_attempt', [
          'session_user_id' => $user_id ?? null,
          'session_keys' => array_keys($_SESSION ?? []),
          'cookies' => $_COOKIE ?? []
        ]);
      }
    } catch (Exception $e) {
      // ignore logging errors
    }

    $stmt = $pdo->prepare("INSERT INTO appointments (patient, user_id, appointment_date, appointment_time_24, duration_min, reason, provider, contact, notes, status)
                           VALUES (:patient, :user_id, :appointment_date, :appointment_time_24, :duration_min, :reason, :provider, :contact, :notes, :status)");
      try {
        // Prevent duplicate appointment: same date, time and patient or linked user (recent)
        $dupCheckSql = "SELECT id FROM appointments WHERE appointment_date = :appointment_date AND appointment_time_24 = :appointment_time_24 AND (patient = :patient OR user_id = :user_id) LIMIT 1";
        $dupStmt = $pdo->prepare($dupCheckSql);
        $dupStmt->execute([
          ':appointment_date' => $b['appointment_date'] ?? null,
          ':appointment_time_24' => $b['appointment_time_24'] ?? null,
          ':patient' => $patientName,
          ':user_id' => $user_id,
        ]);
        $existing = $dupStmt->fetch();
        if ($existing && !empty($existing['id'])) {
          // Return existing appointment instead of creating duplicate
          $stmt2 = $pdo->prepare("SELECT * FROM appointments WHERE id = :id");
          $stmt2->execute([':id' => $existing['id']]);
          echo json_encode($stmt2->fetch());
          exit;
        }

        $stmt->execute([
          ':patient' => $patientName,
          ':user_id' => $user_id,
          ':appointment_date' => $b['appointment_date'] ?? null,
          ':appointment_time_24' => $b['appointment_time_24'] ?? null,
          ':duration_min' => $b['duration_min'] ?? 30,
          ':reason' => $b['reason'] ?? null,
          ':provider' => $b['provider'] ?? null,
          ':contact' => $contactValue,
          ':notes' => $b['notes'] ?? null,
          ':status' => $b['status'] ?? 'Pending',
        ]);
      } catch (PDOException $e) {
        // If the appointments table doesn't have a user_id column (older schema), retry without it
        if (strpos($e->getMessage(), 'Unknown column') !== false || strpos($e->getCode(), '42') === 0) {
          $stmt2 = $pdo->prepare("INSERT INTO appointments (patient, appointment_date, appointment_time_24, duration_min, reason, provider, contact, notes, status)
                                 VALUES (:patient, :appointment_date, :appointment_time_24, :duration_min, :reason, :provider, :contact, :notes, :status)");
          $stmt2->execute([
            ':patient' => $patientName,
            ':appointment_date' => $b['appointment_date'] ?? null,
            ':appointment_time_24' => $b['appointment_time_24'] ?? null,
            ':duration_min' => $b['duration_min'] ?? 30,
            ':reason' => $b['reason'] ?? null,
            ':provider' => $b['provider'] ?? null,
            ':contact' => $contactValue,
            ':notes' => $b['notes'] ?? null,
            ':status' => $b['status'] ?? 'Pending',
          ]);
        } else {
          throw $e;
        }
      }
    $id = $pdo->lastInsertId();
    $stmt2 = $pdo->prepare("SELECT * FROM appointments WHERE id = :id");
    $stmt2->execute([':id' => $id]);
      // If appointment wasn't linked to a user (no session user_id), try to auto-link by contact or patient name
      if (empty($user_id)) {
        try {
          $identifier = $contactValue ?: $patientName;
          if (!empty($identifier) && function_exists('find_user_by_identifier')) {
            $found = find_user_by_identifier($identifier);
            if (!empty($found['user']) && !empty($found['user']['id'])) {
              $matchedUid = intval($found['user']['id']);
              $up = $pdo->prepare("UPDATE appointments SET user_id = :uid WHERE id = :id");
              $up->execute([':uid' => $matchedUid, ':id' => $id]);
              // refresh selected row
              $stmt2->execute([':id' => $id]);
            }
          }
        } catch (Exception $e) {
          // ignore linking errors - appointment is still created
        }
      }
    echo json_encode($stmt2->fetch());
    exit;
  }

  // (debug/seed endpoints removed)

  if ($action === 'update') {
    $b = jsonBody();
    if (!isset($b['id'])) { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'Missing id']); exit; }

    // Build dynamic set clause
    $fields = ['patient','appointment_date','appointment_time_24','duration_min','reason','provider','contact','notes','status'];
    $set = [];
    $params = [ ':id' => $b['id'] ];
    foreach ($fields as $f) {
      if (array_key_exists($f, $b)) {
        $set[] = "$f = :$f";
        $params[":$f"] = $b[$f];
      }
    }
    if (empty($set)) { echo json_encode(['ok'=>true]); exit; }

    $sql = "UPDATE appointments SET ".implode(', ', $set)." WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    echo json_encode(['ok' => true]);
    exit;
  }

  if ($action === 'delete') {
    $b = jsonBody();
    if (!isset($b['id'])) { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'Missing id']); exit; }
    $stmt = $pdo->prepare("DELETE FROM appointments WHERE id = :id");
    $stmt->execute([':id' => $b['id']]);
    echo json_encode(['ok' => true]);
    exit;
  }

  if ($action === 'by_date') {
    $date = $_GET['date'] ?? null;
    if (!$date) { http_response_code(400); echo json_encode(['error'=>'Missing date']); exit; }
    // support DATE or DATETIME in appointment_date
    $stmt = $pdo->prepare("SELECT * FROM appointments WHERE DATE(appointment_date) = :d ORDER BY appointment_time_24 ASC");
    $stmt->execute([':d' => $date]);
    echo json_encode($stmt->fetchAll());
    exit;
  }

  http_response_code(400);
  echo json_encode(['error' => 'unknown action']);
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(['error' => 'server error', 'message' => $e->getMessage()]);
}