<?php
/**
 * Link Appointments Migration
 *
 * Run this once (as admin) to link existing appointments to users by matching
 * `contact` (phone/email) or `patient` name using the existing helper
 * `find_user_by_identifier()`.
 *
 * Usage (browser): /backend/link_appointments.php
 * Usage (cli): php link_appointments.php
 */

require_once __DIR__ . '/config.php';

// Require admin to run this migration
require_admin_auth();

header('Content-Type: application/json');

$limit = 1000; // safety limit

try {
    // Ensure `user_id` column exists; if not, add it safely (no FK added automatically)
    $colRes = $conn->query("SHOW COLUMNS FROM appointments LIKE 'user_id'");
    if (!$colRes || $colRes->num_rows === 0) {
        // Add nullable user_id column and an index for performance
        $alterSql = "ALTER TABLE appointments ADD COLUMN user_id INT NULL AFTER patient, ADD INDEX idx_user_id (user_id)";
        $conn->query($alterSql);
    }

    $rows = [];
    $q = $conn->prepare("SELECT id, patient, contact, appointment_date FROM appointments WHERE (user_id IS NULL OR user_id = 0) AND (COALESCE(contact, '') <> '' OR COALESCE(patient, '') <> '') LIMIT ?");
    $q->bind_param('i', $limit);
    $q->execute();
    $res = $q->get_result();
    while ($r = $res->fetch_assoc()) $rows[] = $r;

    $matched = 0;
    $updated = [];
    foreach ($rows as $row) {
        $identifier = trim($row['contact'] ?: $row['patient']);
        if (!$identifier) continue;
        $found = find_user_by_identifier($identifier);
        if (!empty($found['user']) && !empty($found['user']['id'])) {
            $uid = intval($found['user']['id']);
            $stmt = $conn->prepare("UPDATE appointments SET user_id = ? WHERE id = ?");
            $stmt->bind_param('ii', $uid, $row['id']);
            $ok = $stmt->execute();
            if ($ok) {
                $matched++;
                $updated[] = ['appointment_id' => $row['id'], 'user_id' => $uid, 'matched_by' => $found['matched_by'] ?? null];
            }
        }
    }

    echo json_encode([
        'success' => true,
        'scanned' => count($rows),
        'matched' => $matched,
        'updated' => $updated
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

?>
