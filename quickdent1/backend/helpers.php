<?php
/**
 * Backend Helper Functions
 * Common utility functions for the backend
 */

/**
 * Send JSON response with appropriate headers
 */
function send_json($data, $http_code = 200) {
    // If any stray output was produced (warnings, notices, HTML), capture and log it,
    // then clear the buffer so the response is valid JSON.
    if (ob_get_length()) {
        $raw = ob_get_clean();
        if (!empty($raw)) {
            log_error('Unexpected output before JSON response', ['raw' => $raw]);
        }
    }

    http_response_code($http_code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Send error response
 */
function send_error($message, $http_code = 400, $additional_data = []) {
    send_json([
        'success' => false,
        'message' => $message,
        ...$additional_data
    ], $http_code);
}

/**
 * Send success response
 */
function send_success($message = 'Success', $data = [], $http_code = 200) {
    send_json([
        'success' => true,
        'message' => $message,
        ...$data
    ], $http_code);
}

/**
 * Check if user is authenticated
 */
function check_user_auth() {
    return isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true;
}

/**
 * Check if admin is authenticated
 */
function check_admin_auth() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

/**
 * Get current user ID from session
 */
function get_user_id() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current admin ID from session
 */
function get_admin_id() {
    return $_SESSION['admin_id'] ?? null;
}

/**
 * Validate email format
 */
function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone number (basic)
 */
function is_valid_phone($phone) {
    $phone = preg_replace('/\D+/', '', $phone);
    return strlen($phone) >= 7 && strlen($phone) <= 15;
}

/**
 * Sanitize input string
 */
function sanitize_input($input) {
    if (is_array($input)) {
        return array_map('sanitize_input', $input);
    }
    return trim(htmlspecialchars($input, ENT_QUOTES, 'UTF-8'));
}

/**
 * Validate password strength
 */
function is_strong_password($password) {
    return strlen($password) >= 6;
}

/**
 * Log error message
 */
function log_error($message, $context = []) {
    $log_file = __DIR__ . '/../logs/errors.log';
    @mkdir(__DIR__ . '/../logs', 0755, true);
    $timestamp = date('Y-m-d H:i:s');
    $log_message = "[$timestamp] $message";
    if (!empty($context)) {
        $log_message .= " | Context: " . json_encode($context);
    }
    error_log($log_message . PHP_EOL, 3, $log_file);
}

/**
 * Log activity
 */
function log_activity($action, $details = []) {
    $log_file = __DIR__ . '/../logs/activity.log';
    @mkdir(__DIR__ . '/../logs', 0755, true);
    $timestamp = date('Y-m-d H:i:s');
    $user_id = get_user_id() ?? get_admin_id() ?? 'anonymous';
    $log_message = "[$timestamp] User: $user_id | Action: $action";
    if (!empty($details)) {
        $log_message .= " | Details: " . json_encode($details);
    }
    error_log($log_message . PHP_EOL, 3, $log_file);
}

/**
 * Generate token
 */
function generate_token($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Set secure cookie
 */
function set_secure_cookie($name, $value, $expires = 86400) {
    setcookie(
        $name,
        $value,
        time() + $expires,
        '/',
        '',
        isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        true
    );
}

/**
 * CORS headers for API
 */
function set_cors_headers() {
    header('Access-Control-Allow-Origin: ' . ($_SERVER['HTTP_ORIGIN'] ?? '*'));
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    header('Access-Control-Allow-Credentials: true');
}

/**
 * Handle preflight requests
 */
function handle_preflight() {
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        set_cors_headers();
        http_response_code(200);
        exit;
    }
}

/**
 * Require authentication
 */
function require_user_auth() {
    if (!check_user_auth()) {
        send_error('Authentication required', 401);
    }
}

/**
 * Require admin authentication
 */
function require_admin_auth() {
    if (!check_admin_auth()) {
        send_error('Admin authentication required', 401);
    }
}

/**
 * Get JSON input
 */
function get_json_input() {
    return json_decode(file_get_contents('php://input'), true) ?? [];
}

/**
 * Format API response
 */
function format_response($data, $message = null, $http_code = 200) {
    $response = [
        'success' => $http_code >= 200 && $http_code < 300,
        'data' => $data,
    ];
    if ($message) {
        $response['message'] = $message;
    }
    send_json($response, $http_code);
}

/**
 * Find user by various identifier forms: id, email, phone, username, or profile name.
 * Returns array with keys: 'user' => associative row or null, 'matched_by' => string|null
 */
function find_user_by_identifier($identifier) {
    global $conn;
    $ident = trim((string)$identifier);
    if ($ident === '') return ['user' => null, 'matched_by' => null];

    // numeric id
    if (ctype_digit($ident) && intval($ident) > 0) {
        $id = intval($ident);
        $stmt = $conn->prepare("SELECT id, username, phone, email FROM users WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows) return ['user' => $res->fetch_assoc(), 'matched_by' => 'id'];
    }

    // email
    if (strpos($ident, '@') !== false) {
        $email = strtolower($ident);
        $stmt = $conn->prepare("SELECT id, username, phone, email FROM users WHERE LOWER(email) = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows) return ['user' => $res->fetch_assoc(), 'matched_by' => 'email'];
    }

    // phone: normalize digits and attempt contains-match
    if (preg_match('/\d+/', $ident)) {
        $digits = preg_replace('/\D+/', '', $ident);
        if ($digits !== '') {
            $q = $conn->query("SELECT id, username, phone, email FROM users");
            while ($r = $q->fetch_assoc()) {
                $uph = preg_replace('/\D+/', '', $r['phone'] ?? '');
                if ($uph !== '') {
                    if (strpos($uph, $digits) !== false || strpos($digits, $uph) !== false) {
                        return ['user' => $r, 'matched_by' => 'phone'];
                    }
                }
            }
        }
    }

    // username exact (case-insensitive)
    $uname = strtolower($ident);
    $stmt = $conn->prepare("SELECT id, username, phone, email FROM users WHERE LOWER(username) = ? LIMIT 1");
    $stmt->bind_param('s', $uname);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows) return ['user' => $res->fetch_assoc(), 'matched_by' => 'username'];

    // profile name fuzzy match: try words contained in first/last or combined
    $name = $ident;
    $like = '%' . $conn->real_escape_string($name) . '%';
    $sql = "SELECT p.user_id, u.username, u.phone, u.email FROM profiles p JOIN users u ON p.user_id = u.id WHERE CONCAT_WS(' ', p.first_name, p.last_name, p.middle_name) LIKE ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $like);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows) {
        $row = $res->fetch_assoc();
        return ['user' => ['id' => $row['user_id'], 'username' => $row['username'], 'phone' => $row['phone'], 'email' => $row['email']], 'matched_by' => 'profile_name'];
    }

    return ['user' => null, 'matched_by' => null];
}
?>
