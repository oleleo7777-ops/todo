<?php
/**
 * PDO Database Connection
 * Provides PDO interface for APIs that need it
 * Reuses settings from config.php to avoid mismatches
 */

// Include centralized config which initializes $db_config
require_once __DIR__ . '/config.php';

// Map config values for PDO
$DB_HOST = $db_config['host'] ?? 'localhost';
$DB_NAME = $db_config['database'] ?? 'quickdent_db';
$DB_USER = $db_config['username'] ?? 'root';
$DB_PASS = $db_config['password'] ?? '';
$DB_PORT = $db_config['port'] ?? 3306;

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Database connection failed', 'message' => $e->getMessage()]);
    error_log("PDO Connection Error: " . $e->getMessage());
    exit;
}
?>

