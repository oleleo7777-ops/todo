<?php
/**
 * Time Slots API
 * Returns available time slots for appointment booking
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/db.php';

$action = $_GET['action'] ?? 'list';

try {
    if ($action === 'list') {
        // Return default time slots (8 AM to 6 PM, 30-min intervals)
        $timeSlots = [];
        
        for ($hour = 8; $hour < 18; $hour++) {
            $timeSlots[] = [
                'time' => sprintf('%02d:00', $hour),
                'time_24' => sprintf('%02d:00', $hour),
                'available' => 1
            ];
            
            if ($hour < 17) {  // Don't add 5:30 PM
                $timeSlots[] = [
                    'time' => sprintf('%02d:30', $hour),
                    'time_24' => sprintf('%02d:30', $hour),
                    'available' => 1
                ];
            }
        }
        
        echo json_encode($timeSlots);
        exit;
    }
    
    if ($action === 'create') {
        // Handle time slot creation (admin only)
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['time_24'])) {
            http_response_code(400);
            echo json_encode(['error' => 'time_24 required']);
            exit;
        }
        
        // For now, just return success (slots are dynamically generated)
        echo json_encode(['success' => true]);
        exit;
    }
    
    if ($action === 'update') {
        // Handle time slot update
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'id required']);
            exit;
        }
        
        echo json_encode(['success' => true]);
        exit;
    }
    
    if ($action === 'delete') {
        // Handle time slot deletion
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'id required']);
            exit;
        }
        
        echo json_encode(['success' => true]);
        exit;
    }
    
    // Invalid action
    http_response_code(400);
    echo json_encode(['error' => 'Invalid action']);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
