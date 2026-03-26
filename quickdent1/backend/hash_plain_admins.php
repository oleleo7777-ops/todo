<?php
/**
 * One-off: Hash any admin passwords that appear to be stored in plaintext.
 * Usage (run once):
 *   http://localhost:8080/quickdent1/backend/hash_plain_admins.php
 * This script is safe: it only updates rows where password_get_info() indicates no algorithm.
 * After verifying success, DELETE this file.
 */

require_once __DIR__ . '/config.php';
header('Content-Type: application/json');

try {
    $res = $conn->query("SELECT id, username, password FROM users WHERE role = 'admin'");
    if (!$res) throw new Exception('DB error: ' . $conn->error);

    $updated = [];
    while ($row = $res->fetch_assoc()) {
        $pwd = $row['password'];
        $info = password_get_info($pwd);
        if ($info['algo'] === 0) {
            // plaintext detected, hash it
            $new = password_hash($pwd, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->bind_param('si', $new, $row['id']);
            if ($stmt->execute()) {
                $updated[] = ['id' => $row['id'], 'username' => $row['username']];
            }
        }
    }

    echo json_encode(['success' => true, 'updated_count' => count($updated), 'updated' => $updated]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    error_log('hash_plain_admins.php error: ' . $e->getMessage());
}

?>
