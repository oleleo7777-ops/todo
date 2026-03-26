<?php
/**
 * Database Initialization Script
 * Creates all necessary tables and default test accounts
 * 
 * Run this ONCE during first deployment:
 * PHP: php backend/init_db.php
 * Browser: http://localhost/quickdent1/backend/init_db.php
 */

// Get database config without starting session
$db_config = [
    'host' => 'localhost',
    'username' => 'root',
    'password' => '',
    'database' => 'quickdent_db',
    'port' => 4306,
    'charset' => 'utf8mb4'
];

// Create database connection
$conn = new mysqli(
    $db_config['host'],
    $db_config['username'],
    $db_config['password'],
    '',  // Empty database name - will create it first
    $db_config['port']
);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset($db_config['charset']);

// ============================================================================
// STEP 1: Create database if it doesn't exist
// ============================================================================

echo "🔄 Creating database: {$db_config['database']}...\n";
$sql = "CREATE DATABASE IF NOT EXISTS `{$db_config['database']}` CHARACTER SET {$db_config['charset']}";

if ($conn->query($sql) === TRUE) {
    echo "✅ Database created/verified\n\n";
} else {
    die("❌ Error creating database: " . $conn->error . "\n");
}

// Select the database
$conn->select_db($db_config['database']);

// ============================================================================
// STEP 2: Create users table
// ============================================================================

echo "🔄 Creating users table...\n";

$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(255) NOT NULL UNIQUE,
    email VARCHAR(255),
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_phone (phone),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET={$db_config['charset']} COLLATE=utf8mb4_unicode_ci";

if ($conn->query($sql) === TRUE) {
    echo "✅ Users table created/verified\n";
} else {
    die("❌ Error creating users table: " . $conn->error . "\n");
}

// ============================================================================
// STEP X: Create profiles table (for storing extended user profile)
// ============================================================================

echo "🔄 Creating profiles table...\n";

$sql = "CREATE TABLE IF NOT EXISTS profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    first_name VARCHAR(255),
    last_name VARCHAR(255),
    middle_name VARCHAR(255),
    gender VARCHAR(32),
    address VARCHAR(512),
    age INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET={$db_config['charset']} COLLATE=utf8mb4_unicode_ci";

if ($conn->query($sql) === TRUE) {
    echo "✅ Profiles table created/verified\n";
} else {
    die("❌ Error creating profiles table: " . $conn->error . "\n");
}

// ============================================================================
// STEP 3: Create logins table (for tracking user logins)
// ============================================================================

echo "🔄 Creating logins table...\n";

$sql = "CREATE TABLE IF NOT EXISTS logins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45),
    user_agent TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_login_time (login_time)
) ENGINE=InnoDB DEFAULT CHARSET={$db_config['charset']} COLLATE=utf8mb4_unicode_ci";

if ($conn->query($sql) === TRUE) {
    echo "✅ Logins table created/verified\n";
} else {
    die("❌ Error creating logins table: " . $conn->error . "\n");
}

// ============================================================================
// STEP 4: Create appointments table
// ============================================================================

echo "🔄 Creating appointments table...\n";

$sql = "CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient VARCHAR(255) NOT NULL,
    user_id INT,
    appointment_date DATE NOT NULL,
    appointment_time_24 VARCHAR(8),
    duration_min INT DEFAULT 30,
    reason VARCHAR(512),
    provider VARCHAR(128),
    contact VARCHAR(255),
    notes TEXT,
    status VARCHAR(32) DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_appointment_date (appointment_date),
    INDEX idx_status (status),
    INDEX idx_user_id (user_id),
    INDEX idx_patient (patient)
) ENGINE=InnoDB DEFAULT CHARSET={$db_config['charset']} COLLATE=utf8mb4_unicode_ci";

if ($conn->query($sql) === TRUE) {
    echo "✅ Appointments table created/verified\n";
} else {
    die("❌ Error creating appointments table: " . $conn->error . "\n");
}

// ============================================================================
// STEP 5: Create activity_logs table (optional, for tracking)
// ============================================================================

echo "🔄 Creating activity_logs table...\n";

$sql = "CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    activity_type VARCHAR(100) NOT NULL,
    details JSON,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_activity_type (activity_type),
    INDEX idx_user_id (user_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET={$db_config['charset']} COLLATE=utf8mb4_unicode_ci";

if ($conn->query($sql) === TRUE) {
    echo "✅ Activity logs table created/verified\n\n";
} else {
    die("❌ Error creating activity logs table: " . $conn->error . "\n");
}

// ============================================================================
// STEP X: Create medical_history table
// ============================================================================

echo "🔄 Creating medical_history table...\n";

$sql = "CREATE TABLE IF NOT EXISTS medical_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    answers JSON,
    last_check DATE DEFAULT NULL,
    other TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET={$db_config['charset']} COLLATE=utf8mb4_unicode_ci";

if ($conn->query($sql) === TRUE) {
    echo "✅ medical_history table created/verified\n\n";
} else {
    die("❌ Error creating medical_history table: " . $conn->error . "\n");
}

// ============================================================================
// STEP 6: Create default test accounts
// ============================================================================

echo "🔄 Creating default test accounts...\n\n";

// Check if admin already exists
$check_admin = $conn->prepare("SELECT id FROM users WHERE username = 'admin' AND role = 'admin' LIMIT 1");
$check_admin->execute();
$admin_exists = $check_admin->get_result()->num_rows > 0;

if (!$admin_exists) {
    // Create admin account
    $admin_username = 'admin';
    $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
    $admin_email = 'admin@quickdent.local';
    $admin_phone = '1234567890';

    $stmt = $conn->prepare(
        "INSERT INTO users (username, email, password, phone, role) VALUES (?, ?, ?, ?, 'admin')"
    );
    $stmt->bind_param("ssss", $admin_username, $admin_email, $admin_password, $admin_phone);

    if ($stmt->execute()) {
        echo "✅ Admin account created:\n";
        echo "   📧 Username: admin\n";
        echo "   🔐 Password: admin123\n";
        echo "   📱 Phone: 1234567890\n\n";
    } else {
        echo "⚠️  Admin account may already exist: " . $conn->error . "\n\n";
    }
    $stmt->close();
} else {
    echo "⚠️  Admin account already exists (skipped)\n\n";
}

// Check if test user already exists
$check_user = $conn->prepare("SELECT id FROM users WHERE username = 'testuser' AND role = 'user' LIMIT 1");
$check_user->execute();
$user_exists = $check_user->get_result()->num_rows > 0;

if (!$user_exists) {
    // Create test user account
    $user_username = 'testuser';
    $user_password = password_hash('password123', PASSWORD_DEFAULT);
    $user_email = 'testuser@quickdent.local';
    $user_phone = '5551234567';

    $stmt = $conn->prepare(
        "INSERT INTO users (username, email, password, phone, role) VALUES (?, ?, ?, ?, 'user')"
    );
    $stmt->bind_param("ssss", $user_username, $user_email, $user_password, $user_phone);

    if ($stmt->execute()) {
        echo "✅ Test user account created:\n";
        echo "   📧 Username: testuser\n";
        echo "   🔐 Password: password123\n";
        echo "   📱 Phone: 5551234567\n\n";
    } else {
        echo "⚠️  User account may already exist: " . $conn->error . "\n\n";
    }
    $stmt->close();
} else {
    echo "⚠️  Test user account already exists (skipped)\n\n";
}

// Create additional demo users
$demo_users = [
    ['john_small', '0987654321', 'john@example.com'],
    ['sarah_dental', '5559876543', 'sarah@example.com'],
    ['mike_patient', '5553334444', 'mike@example.com']
];

foreach ($demo_users as $demo) {
    $check = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
    $check->bind_param("s", $demo[0]);
    $check->execute();
    
    if ($check->get_result()->num_rows == 0) {
        $hashed_pass = password_hash('password123', PASSWORD_DEFAULT);
        $stmt = $conn->prepare(
            "INSERT INTO users (username, phone, email, password, role) VALUES (?, ?, ?, ?, 'user')"
        );
        $stmt->bind_param("ssss", $demo[0], $demo[1], $demo[2], $hashed_pass);
        
        if ($stmt->execute()) {
            echo "✅ Demo user created: {$demo[0]} (password: password123)\n";
        }
        $stmt->close();
    }
    $check->close();
}

// ============================================================================
// STEP 7: Verification
// ============================================================================

echo "\n🔄 Verifying database state...\n\n";

// Count users
$result = $conn->query("SELECT COUNT(*) as count FROM users");
$row = $result->fetch_assoc();
echo "📊 Total users: {$row['count']}\n";

// List all users
$result = $conn->query("SELECT id, username, email, phone, role FROM users ORDER BY role DESC, created_at ASC");
echo "\n📋 User accounts:\n";
echo str_repeat("-", 80) . "\n";
printf("%-5s | %-20s | %-30s | %-15s | %-10s\n", "ID", "Username", "Email", "Phone", "Role");
echo str_repeat("-", 80) . "\n";

while ($row = $result->fetch_assoc()) {
    printf("%-5d | %-20s | %-30s | %-15s | %-10s\n", 
        $row['id'], 
        $row['username'], 
        $row['email'] ?? 'N/A',
        $row['phone'] ?? 'N/A',
        $row['role']
    );
}
echo str_repeat("-", 80) . "\n";

// Final message
echo "\n" . str_repeat("=", 80) . "\n";
echo "✅ DATABASE INITIALIZATION COMPLETE!\n";
echo str_repeat("=", 80) . "\n";
echo "\n📝 Test Accounts for Login:\n\n";
echo "🔹 ADMIN (Dashboard at /quickdent1/admin/):\n";
echo "   Username: admin\n";
echo "   Password: admin123\n\n";
echo "🔹 USER (Book Appointment at /quickdent1/user/):\n";
echo "   Username: testuser\n";
echo "   Password: password123\n\n";
echo "   OR any of these demo users with password: password123\n";
echo "   - john_small\n";
echo "   - sarah_dental\n";
echo "   - mike_patient\n\n";
echo "⚠️  IMPORTANT: Delete this file (init_db.php) after initialization!\n";
echo str_repeat("=", 80) . "\n";

$conn->close();
?>
