<?php
require_once __DIR__ . '/config/database.php';

$orgName = 'BUICpEP';
$userId = 'ENG-02-16052026';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("SELECT * FROM users WHERE org_name = :org_name AND user_id = :user_id");
    $stmt->execute(['org_name' => $orgName, 'user_id' => $userId]);
    $user = $stmt->fetch();

    if ($user) {
        echo "<h2 style='color:green;'>✅ Account Found!</h2>";
        echo "User ID: " . htmlspecialchars($user['user_id']) . "<br>";
        echo "Org Name: " . htmlspecialchars($user['org_name']) . "<br>";
        echo "Role: " . htmlspecialchars($user['role']) . "<br>";
        echo "Password Hash: " . htmlspecialchars(substr($user['password'], 0, 40)) . "...<br><br>";

        if (password_verify('1234567890', $user['password'])) {
            echo "<h3 style='color:green;'>✅ Password is correctly hashed</h3>";
        } else {
            echo "<h3 style='color:red;'>❌ Password is NOT hashed correctly</h3>";
        }
    } else {
        echo "<h2 style='color:red;'>❌ Account NOT Found!</h2>";
        echo "No record found with this Organization Name + User ID combination.";
    }
} catch (PDOException $e) {
    echo "<h2 style='color:red;'>❌ Database Error!</h2>";
    echo htmlspecialchars($e->getMessage());
}
?>
