<?php
/**
 * Debug Profile (local-only)
 * Returns the `profiles` row for the currently authenticated user.
 * Accessible only from localhost for safety.
 */

// Restrict to localhost
$remote = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remote, ['127.0.0.1', '::1'])) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

require_once __DIR__ . '/config.php';

// Require auth so we know which user to inspect
require_user_auth();

$user_id = get_user_id();

header('Content-Type: application/json');

if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'No authenticated user']);
    exit;
}

try {
    $stmt = $conn->prepare("SELECT * FROM profiles WHERE user_id = ? LIMIT 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $profile = $res->fetch_assoc() ?: null;

    echo json_encode([
        'success' => true,
        'user_id' => $user_id,
        'profile' => $profile
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

?>
