<?php
// config.php - Legacy compatibility layer
// New code should use: require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/wifi_check.php';
require_once __DIR__ . '/includes/auth.php';

session_start();

// mysqli compatibility (legacy)
$conn = null;
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
} catch (mysqli_sql_exception $e) {
    // PDO connection already established above
}

function restrictToSchoolWiFi() {
    $allowed = ['192.168.', '10.0.', '172.16.', '127.0.0.1', '::1'];
    $ip = $_SERVER['REMOTE_ADDR'];
    foreach ($allowed as $range) {
        if (strpos($ip, $range) === 0) return true;
    }
    die("<h2 style='text-align:center;color:red;margin-top:100px;'>❌ Access Denied<br><br>This system can only be accessed while connected to School WiFi.</h2>");
}

function getCboNotificationCount($userId, $pdo) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM events WHERE user_id = :user_id AND status = 'changes_requested'");
    $stmt->execute(['user_id' => $userId]);
    return $stmt->fetch()['count'] ?? 0;
}
