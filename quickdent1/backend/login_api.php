<?php
/**
 * User Login & Registration API
 * Handles user authentication and account creation
 * Routes: POST /backend/login_api.php?action=login|register
 */

// Include config FIRST - this starts the session with proper settings
require_once 'config.php';

$input = get_json_input();
$action = $input['action'] ?? '';

// ==================== REGISTRATION ====================
if ($action === 'register') {
    $username = sanitize_input($input['username'] ?? '');
    $phone_raw = $input['phone'] ?? '';
    $password = $input['password'] ?? '';

    // Remove non-digit characters from phone
    $phone = preg_replace('/\D+/', '', $phone_raw);

    // Validation
    if (empty($username) || empty($phone) || empty($password)) {
        send_error('All fields are required', 400);
    }

    if (strlen($username) < 3) {
        send_error('Username must be at least 3 characters', 400);
    }

    if (!is_valid_phone($phone)) {
        send_error('Phone must be between 7-15 digits', 400);
    }

    if (!is_strong_password($password)) {
        send_error('Password must be at least 6 characters', 400);
    }

    // Check if username already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        log_activity('registration_failed', ['reason' => 'username_exists', 'username' => $username]);
        send_error('Username already exists', 409);
    }

    // Check if phone already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE phone = ? LIMIT 1");
    $stmt->bind_param("s", $phone);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        log_activity('registration_failed', ['reason' => 'phone_exists', 'phone' => $phone]);
        send_error('Phone number already registered', 409);
    }

    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Check if email column exists
    $emailRes = $conn->query("SHOW COLUMNS FROM users LIKE 'email'");
    $hasEmail = ($emailRes && $emailRes->num_rows > 0);

    // Insert new user
    if ($hasEmail) {
        $email = $phone;
        $stmt = $conn->prepare("INSERT INTO users (username, phone, email, password, role) VALUES (?, ?, ?, ?, 'user')");
        $stmt->bind_param("ssss", $username, $phone, $email, $hashed_password);
    } else {
        $stmt = $conn->prepare("INSERT INTO users (username, phone, password, role) VALUES (?, ?, ?, 'user')");
        $stmt->bind_param("sss", $username, $phone, $hashed_password);
    }

    if ($stmt->execute()) {
        log_activity('user_registered', ['username' => $username, 'phone' => $phone]);
        send_success('Registration successful. Please login.', [], 201);
    } else {
        log_error('Registration failed', ['username' => $username, 'error' => $conn->error]);
        send_error('Registration failed. Please try again.', 500);
    }
}

// ==================== LOGIN ====================
else if ($action === 'login') {
    $login_id = sanitize_input($input['username'] ?? '');
    $password = $input['password'] ?? '';

    if (empty($login_id) || empty($password)) {
        send_error('Username and password are required', 400);
    }

    // Check if email column exists
    $emailRes = $conn->query("SHOW COLUMNS FROM users LIKE 'email'");
    $hasEmail = ($emailRes && $emailRes->num_rows > 0);

    // Query user by username, phone, or email
    if ($hasEmail) {
        $sql = "SELECT * FROM users WHERE (username = ? OR phone = ? OR email = ?) AND role = 'user' LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $login_id, $login_id, $login_id);
    } else {
        $sql = "SELECT * FROM users WHERE (username = ? OR phone = ?) AND role = 'user' LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $login_id, $login_id);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows !== 1) {
        log_activity('login_failed', ['reason' => 'user_not_found', 'login_id' => $login_id]);
        send_error('Invalid username/phone or password', 401);
    }

    $user = $result->fetch_assoc();

    // Verify password
    if (!password_verify($password, $user['password'])) {
        log_activity('login_failed', ['reason' => 'wrong_password', 'user_id' => $user['id']]);
        send_error('Invalid username/phone or password', 401);
    }

    // Set session variables
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['phone'] = $user['phone'];
    $_SESSION['email'] = $user['email'] ?? '';
    $_SESSION['user_logged_in'] = true;

    // Log the login to database
    $stmt2 = $conn->prepare("INSERT INTO logins (user_id) VALUES (?)");
    $stmt2->bind_param("i", $user['id']);
    $stmt2->execute();

    log_activity('user_login', ['user_id' => $user['id'], 'username' => $user['username']]);

    // ===== CRITICAL: Session Persistence =====
    // Must write session to disk BEFORE sending JSON response
    // This ensures the session file is committed before the browser receives the redirect
    session_write_close();

    // Send success response with redirect (relative path so it works under subfolders)
    send_success('Login successful', [
        'redirect' => 'user/index.php',
        'authenticated' => true,
        'user' => [
            'id' => $user['id'],
            'username' => $user['username'],
            'phone' => $user['phone']
        ]
    ]);
}

// ==================== INVALID ACTION ====================
else {
    send_error('Invalid action', 400);
}
?>
