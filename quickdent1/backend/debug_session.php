<?php
/**
 * Debug Session (local-only)
 * Returns current PHP session contents in JSON for debugging only.
 * Accessible only from localhost (127.0.0.1 / ::1).
 */

// Allow only localhost to request this endpoint
$remote = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remote, ['127.0.0.1', '::1'])) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

require_once __DIR__ . '/config.php';

// Return session variables
header('Content-Type: application/json');
$s = [];
foreach ($_SESSION as $k => $v) {
    // avoid leaking password hashes
    if ($k === 'password') continue;
    $s[$k] = $v;
}

echo json_encode([
    'success' => true,
    'remote' => $remote,
    'session' => $s
]);

?>