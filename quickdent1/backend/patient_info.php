<?php
/**
 * Patient Info API
 * Fetch appointment + linked user/profile/medical history for admin detail view
 * Route: GET /backend/patient_info.php?id=APPOINTMENT_ID
 */

require_once __DIR__ . '/config.php';

// Require admin authentication for patient detail access
require_admin_auth();

header('Content-Type: application/json');

// Ensure we have a mysqli connection in $conn. If config.php for some reason
// didn't initialize it, attempt a safe fallback using $db_config values.
if (!isset($conn) || ($conn instanceof mysqli && $conn->connect_error)) {
    try {
        $host = $db_config['host'] ?? 'localhost';
        $user = $db_config['username'] ?? 'root';
        $pass = $db_config['password'] ?? '';
        $db   = $db_config['database'] ?? '';
        $port = $db_config['port'] ?? 4306;
        $conn = new mysqli($host, $user, $pass, $db, $port);
        if ($conn->connect_error) {
            log_error('patient_info: fallback DB connect failed', ['error' => $conn->connect_error]);
            send_error('Database connection failed', 500);
        }
        $conn->set_charset($db_config['charset'] ?? 'utf8mb4');
    } catch (Exception $e) {
        log_error('patient_info: fallback DB connect exception', ['error' => $e->getMessage()]);
        send_error('Database connection failed', 500);
    }
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    send_error('Missing appointment id', 400);
}

try {
    // Diagnostic log: who requested this and which id
    try {
        if (function_exists('log_activity')) {
            log_activity('patient_info_requested', [
                'requested_id' => $id,
                'session_keys' => array_keys($_SESSION ?? []),
                'cookies' => $_COOKIE ?? []
            ]);
        }
    } catch (Exception $e) { /* ignore logging failures */ }

    // Fetch appointment
    $stmt = $conn->prepare("SELECT * FROM appointments WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if (!$res || $res->num_rows === 0) {
        // log and return clearer message
        log_error('Appointment not found in patient_info', ['id' => $id]);
        send_error('Appointment not found', 404);
    }
    $appointment = $res->fetch_assoc();

    $user = null;
    $profile = null;
    $medical = null;
    // If appointment has a linked user, load their profile and medical history.
    if (!empty($appointment['user_id'])) {
        $uid = intval($appointment['user_id']);
        $u = $conn->prepare("SELECT id, username, phone, email FROM users WHERE id = ? LIMIT 1");
        $u->bind_param('i', $uid);
        $u->execute();
        $ur = $u->get_result();
        if ($ur && $ur->num_rows > 0) {
            $user = $ur->fetch_assoc();
        }

        $p = $conn->prepare("SELECT first_name, last_name, middle_name, gender, address, age FROM profiles WHERE user_id = ? LIMIT 1");
        $p->bind_param('i', $uid);
        $p->execute();
        $pr = $p->get_result();
        if ($pr && $pr->num_rows > 0) {
            $profile = $pr->fetch_assoc();
        }

        $m = $conn->prepare("SELECT id, answers, last_check, other FROM medical_history WHERE user_id = ? LIMIT 1");
        $m->bind_param('i', $uid);
        $m->execute();
        $mr = $m->get_result();
        if ($mr && $mr->num_rows > 0) {
            $medical = $mr->fetch_assoc();
            // decode answers JSON if present
            if (!empty($medical['answers'])) {
                $medical['answers'] = json_decode($medical['answers'], true);
            }
        }
    }

    // Diagnostic: log what was found
    try {
        if (function_exists('log_activity')) {
            log_activity('patient_info_loaded', [
                'appointment_id' => $id,
                'linked_user_id' => $appointment['user_id'] ?? null,
                'found_user' => !empty($user) ? $user['id'] : null,
                'has_profile' => !empty($profile),
                'has_medical' => !empty($medical)
            ]);
        }
    } catch (Exception $e) { /* ignore */ }

    // If no linked user, attempt to find by appointment contact or patient name (read-only lookup)
    if (empty($user)) {
        $candidates = [];
        if (!empty($appointment['contact'])) $candidates[] = $appointment['contact'];
        if (!empty($appointment['patient'])) $candidates[] = $appointment['patient'];
        foreach ($candidates as $cand) {
            if (!$cand) continue;
            $found = find_user_by_identifier($cand);
            if (!empty($found['user'])) {
                $user = $found['user'];
                // load profile and medical history for the matched user
                $uid = intval($user['id']);
                $p = $conn->prepare("SELECT first_name, last_name, middle_name, gender, address, age FROM profiles WHERE user_id = ? LIMIT 1");
                $p->bind_param('i', $uid);
                $p->execute();
                $pr = $p->get_result();
                if ($pr && $pr->num_rows > 0) $profile = $pr->fetch_assoc();

                $m = $conn->prepare("SELECT id, answers, last_check, other FROM medical_history WHERE user_id = ? LIMIT 1");
                $m->bind_param('i', $uid);
                $m->execute();
                $mr = $m->get_result();
                if ($mr && $mr->num_rows > 0) {
                    $medical = $mr->fetch_assoc();
                    if (!empty($medical['answers'])) $medical['answers'] = json_decode($medical['answers'], true);
                }
                // indicate how it was matched
                $appointment['matched_by'] = $found['matched_by'] ?? null;
                break;
            }
        }
    }

    send_success('Patient info loaded', [
        'appointment' => $appointment,
        'user' => $user,
        'profile' => $profile,
        'medical_history' => $medical
    ]);
} catch (Exception $e) {
    log_error('Failed to load patient info', ['id' => $id, 'error' => $e->getMessage()]);
    send_error('Failed to load patient info', 500);
}

?>
