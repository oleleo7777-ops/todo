<?php
/**
 * Database Configuration & Initialization
 * Centralized database connection and global settings
 */

// Configure session before starting
if (session_status() === PHP_SESSION_NONE) {
    // Set session configuration
    session_set_cookie_params([
        'lifetime' => 0,                  // Until browser closes
        'path' => '/',                    // Available site-wide
        'domain' => '',                   // Current domain
        'secure' => false,                // HTTP OK for development
        'httponly' => true,               // Security: prevent JS access
        'samesite' => 'Lax'               // CSRF protection
    ]);
    
    // Set session name
    session_name('QUICKDENT_SESSION');
    
    // Start session
    session_start();
}

// Application debug flag (disabled by default for production)
$APP_DEBUG = false;
putenv('APP_DEBUG=' . ($APP_DEBUG ? 'true' : 'false'));

// Configure PHP error display based on debug flag
if ($APP_DEBUG) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(0);
}

// Start output buffering to capture any stray output and prevent invalid JSON responses
if (!ob_get_level()) {
    ob_start();
}

// Database configuration
$db_config = [
    'host' => 'localhost',
    'username' => 'root',
    'password' => '',
    'database' => 'quickdent_db',
    'port' => 4306,
    'charset' => 'utf8mb4'
];
// Admin contact for notifications (can be overridden via ADMIN_EMAIL env var)
$ADMIN_EMAIL = getenv('ADMIN_EMAIL') ?: 'admin@localhost';
// Create database connection and ensure database exists (helps first-time XAMPP setups)
try {
    // Connect to MySQL server without selecting a database so we can create it if missing
    $tmpConn = new mysqli(
        $db_config['host'],
        $db_config['username'],
        $db_config['password'],
        '',
        $db_config['port']
    );

    if ($tmpConn->connect_error) {
        throw new Exception("MySQL server connection failed: " . $tmpConn->connect_error);
    }

    // Create database if it doesn't exist
    $createSql = "CREATE DATABASE IF NOT EXISTS `" . $tmpConn->real_escape_string($db_config['database']) . "` CHARACTER SET " . $tmpConn->real_escape_string($db_config['charset']) . " COLLATE " . $tmpConn->real_escape_string($db_config['charset'] . '_unicode_ci');
    $tmpConn->query($createSql);

    // Close temporary connection
    $tmpConn->close();

    // Now connect to the configured database
    $conn = new mysqli(
        $db_config['host'],
        $db_config['username'],
        $db_config['password'],
        $db_config['database'],
        $db_config['port']
    );

    if ($conn->connect_error) {
        throw new Exception("Database connection failed: " . $conn->connect_error);
    }

    // Set charset
    if (!$conn->set_charset($db_config['charset'])) {
        throw new Exception("Failed to set charset: " . $conn->error);
    }

    // Enable error reporting
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Database connection or creation failed',
        'error' => $_ENV['DISPLAY_ERRORS'] === 'true' ? $e->getMessage() : null
    ]);
    error_log("Database connection/creation error: " . $e->getMessage());
    exit;
}

// Include helper functions
require_once __DIR__ . '/helpers.php';

// Do not force a global Content-Type here — API endpoints should set it when returning JSON.
// Set CORS headers (useful for APIs), and handle preflight if needed.
set_cors_headers();
handle_preflight();

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 1; mode=block');

// Set default timezone
date_default_timezone_set('UTC');
?>