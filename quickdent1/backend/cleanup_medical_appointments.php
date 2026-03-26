<?php
/**
 * Cleanup medical-related appointment rows created earlier
 * POST to this endpoint (admin only) will delete appointments where status = 'Medical'
 */

require_once __DIR__ . '/config.php';

require_admin_auth();

header('Content-Type: application/json');

try {
    // First, select rows to back up (legacy reason OR status)
    $sel = $conn->prepare("SELECT id, patient, user_id, appointment_date, appointment_time_24, duration_min, reason, provider, contact, notes, status, created_at, updated_at FROM appointments WHERE reason = ? OR status = ?");
    $reasonLegacy = 'Medical history submitted';
    $status = 'Medical';
    $sel->bind_param('ss', $reasonLegacy, $status);
    $sel->execute();
    $res = $sel->get_result();
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;

    // Prepare backups directory
    $backupDir = __DIR__ . '/../backups';
    if (!is_dir($backupDir)) {
        @mkdir($backupDir, 0755, true);
    }
    $timestamp = date('Y_m_d_His');
    $backupFile = $backupDir . "/appointments_medical_backup_{$timestamp}.csv";

    $deletedCount = 0;
    if (!empty($rows)) {
        // Write CSV backup
        $fp = fopen($backupFile, 'w');
        if ($fp) {
            // headers
            fputcsv($fp, array_keys($rows[0]));
            foreach ($rows as $r) {
                fputcsv($fp, $r);
            }
            fclose($fp);
        }

        // Delete by id list to ensure we remove only backed-up rows
        $ids = array_map(function($r){ return intval($r['id']); }, $rows);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $types = str_repeat('i', count($ids));
        $delSql = "DELETE FROM appointments WHERE id IN ($placeholders)";
        $del = $conn->prepare($delSql);
        // bind params dynamically
        $delParams = array_merge([$types], $ids);
        // mysqli requires references
        $tmp = [];
        foreach ($delParams as $k => $v) $tmp[$k] = &$delParams[$k];
        call_user_func_array([$del, 'bind_param'], $tmp);
        $del->execute();
        $deletedCount = $conn->affected_rows;
    }

    echo json_encode(['success' => true, 'backed_up' => count($rows), 'backup_file' => $backupFile, 'deleted' => $deletedCount]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

?>
