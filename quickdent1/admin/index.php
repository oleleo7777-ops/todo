
<?php

// include the central backend config (move up to project root)
include_once __DIR__ . "/../backend/config.php";

$totalPatients = 0;

// Initialize database tables if they don't exist
$tables = [
    "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(255) NOT NULL UNIQUE,
        email VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('user', 'admin') DEFAULT 'user',
        phone VARCHAR(20),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    "CREATE TABLE IF NOT EXISTS logins (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    "CREATE TABLE IF NOT EXISTS appointments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        patient VARCHAR(255) NOT NULL,
        appointment_date DATE,
        appointment_time_24 VARCHAR(8),
        duration_min INT DEFAULT 30,
        reason VARCHAR(512),
        provider VARCHAR(128),
        contact VARCHAR(255),
        notes TEXT,
        status VARCHAR(32) DEFAULT 'Pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS medical_notifications (
      id INT AUTO_INCREMENT PRIMARY KEY,
      user_id INT DEFAULT NULL,
      patient_name VARCHAR(255) DEFAULT NULL,
      contact VARCHAR(255) DEFAULT NULL,
      message VARCHAR(512) DEFAULT NULL,
      meta JSON DEFAULT NULL,
      is_read TINYINT(1) DEFAULT 0,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      INDEX (user_id),
      INDEX (is_read)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    "CREATE INDEX IF NOT EXISTS idx_apt_date ON appointments (appointment_date)",
    "CREATE INDEX IF NOT EXISTS idx_apt_status ON appointments (status)",
    "CREATE INDEX IF NOT EXISTS idx_login_user ON logins (user_id)"
];

foreach ($tables as $sql) {
    @$conn->query($sql);
}

// Count distinct user_id entries in logins
$sql = "SELECT COUNT(DISTINCT user_id) AS total_patients FROM logins";
$result = $conn->query($sql);

if ($result && $row = $result->fetch_assoc()) {
    $totalPatients = $row['total_patients'];
}



if (isset($error)): ?>
  <p class="error-message"><?= $error ?></p>
  
<?php endif; ?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>QuickDent - Admin Dashboard</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/admin--dashboard.css">
  <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css" rel="stylesheet">
</head>
<body>
  <div id="app"></div>
  <!-- sidebar toggle + overlay for small screens -->
  <button id="adminSidebarToggle" class="hamburger-button admin" aria-label="Toggle menu" aria-expanded="false" title="Menu">☰</button>
  <div id="adminSidebarOverlay" class="sidebar-overlay" style="display:none"></div>

  <script>
    // Pass PHP data to JavaScript
    window.dashboardData = {
      totalPatients: <?php echo $totalPatients; ?>
    };
    // Dynamically set API base path - extract the project root from current URL
    (function() {
      const pathname = window.location.pathname;
      // Extract everything up to /admin/
      const adminIndex = pathname.lastIndexOf('/admin');
      if (adminIndex !== -1) {
        const baseUrl = pathname.substring(0, adminIndex);
        window.QD_ADMIN_API_BASE = baseUrl + '/backend/';
      } else {
        // Fallback to relative path
        window.QD_ADMIN_API_BASE = '../backend/';
      }
      console.log('[API] Base URL set to:', window.QD_ADMIN_API_BASE);
    })();
 </script>

  <script src="js/utils/dashboard-template.js"></script>
  <script src="js/app.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
  <script src="js/pages/dashboard.js"></script>
  <script src="js/pages/appointments.js"></script>

  <script src="js/pages/calendar.js"></script>
  <script src="js/router.js"></script>
</body>
</html>
