<?php
require_once __DIR__ . '/config/database.php';

$ip = $_SERVER['REMOTE_ADDR'];
$isLocal = ($ip === '127.0.0.1' || $ip === '::1' || strpos($ip, '192.168.') === 0);

$message = '';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    $usersStmt = $pdo->query("SELECT id, user_id, org_name, role FROM users ORDER BY role, org_name");
    $users = $usersStmt->fetchAll();
} catch (PDOException $e) {
    $message = "<p class='text-red-600'>❌ Database error: " . htmlspecialchars($e->getMessage()) . "</p>";
    $users = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset'])) {
    $userId = trim($_POST['user_id'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';

    if (empty($userId) || empty($newPassword)) {
        $message = "<p class='text-red-600'>❌ All fields are required!</p>";
    } elseif (strlen($newPassword) < 6) {
        $message = "<p class='text-red-600'>❌ Password must be at least 6 characters!</p>";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE user_id = :user_id");
            $stmt->execute(['user_id' => $userId]);

            if ($stmt->fetch()) {
                $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = :password WHERE user_id = :user_id");
                $stmt->execute(['password' => $hashed, 'user_id' => $userId]);
                $message = "<p class='text-green-600'>✅ Password for <strong>" . htmlspecialchars($userId) . "</strong> has been reset successfully!</p>";
            } else {
                $message = "<p class='text-red-600'>❌ User not found!</p>";
            }
        } catch (PDOException $e) {
            $message = "<p class='text-red-600'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="login-page">
    <div class="max-w-md w-full bg-white rounded-3xl shadow-xl p-8">
        <h1 class="text-2xl font-bold text-center mb-6">🔐 Reset Password</h1>

        <?php if ($message): ?>
        <div class="mb-6"><?php echo $message; ?></div>
        <?php endif; ?>

        <form method="POST" class="space-y-5">
            <div>
                <label class="block text-sm font-medium mb-2">Select User</label>
                <select name="user_id" required class="w-full p-3 border border-gray-300 rounded-xl">
                    <option value="">-- Select User --</option>
                    <?php foreach ($users as $u): ?>
                    <option value="<?php echo htmlspecialchars($u['user_id']); ?>">
                        <?php echo htmlspecialchars($u['user_id']); ?> - <?php echo htmlspecialchars($u['org_name']); ?> (<?php echo $u['role']; ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium mb-2">New Password</label>
                <input type="text" name="new_password" placeholder="Enter new password (min 6 characters)" required
                       class="w-full p-3 border border-gray-300 rounded-xl">
            </div>

            <button type="submit" name="reset"
                    class="w-full bg-red-600 hover:bg-red-700 text-white font-semibold py-3 rounded-xl transition">
                Reset Password
            </button>
        </form>

        <div class="mt-6 text-center text-sm text-gray-500">
            <a href="dashboard.php" class="text-blue-600 hover:underline">← Back to Dashboard</a>
        </div>
    </div>
</body>
</html>
