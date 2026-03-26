<?php
/**
 * Medical Notifications API
 * GET action=list -> returns recent notifications (admin only)
 * POST action=mark_read -> marks given id as read
 */

require_once __DIR__ . '/config.php';

require_admin_auth();

header('Content-Type: application/json');

$action = $_GET['action'] ?? 'list';

try {
    if ($action === 'list') {
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
        $limit = max(1, min(200, $limit));
        $stmt = $conn->prepare("SELECT n.*, u.username as username FROM medical_notifications n LEFT JOIN users u ON n.user_id = u.id ORDER BY n.created_at DESC LIMIT ?");
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($r = $res->fetch_assoc()) {
            // decode meta when possible
            if (!empty($r['meta'])) {
                $r['meta'] = json_decode($r['meta'], true);
            }
            $rows[] = $r;
        }
        echo json_encode($rows);
        exit;
    }

    if ($action === 'mark_read') {
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        $id = isset($input['id']) ? intval($input['id']) : 0;
        if ($id <= 0) send_error('Missing id', 400);
        $u = $conn->prepare("UPDATE medical_notifications SET is_read = 1 WHERE id = ?");
        $u->bind_param('i', $id);
        $u->execute();
        echo json_encode(['success' => true]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['error' => 'unknown action']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'server error', 'message' => $e->getMessage()]);
}

?>
