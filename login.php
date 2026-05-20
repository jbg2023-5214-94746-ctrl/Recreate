<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/wifi_check.php';

checkSchoolWifi();

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orgName = trim($_POST['org_name'] ?? '');
    $userId = trim($_POST['user_id'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($orgName) || empty($userId) || empty($password)) {
        $error = 'All fields are required.';
    } else {
        try {
            $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

            $stmt = $pdo->prepare("SELECT * FROM users WHERE org_name = :org_name AND user_id = :user_id");
            $stmt->execute(['org_name' => $orgName, 'user_id' => $userId]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['unique_id'] = $user['user_id'];
                $_SESSION['org_name'] = $user['org_name'];
                $_SESSION['role'] = $user['role'];
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Invalid credentials.';
            }
        } catch (PDOException $e) {
            $error = 'Database error. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CBO Event Manager - Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="login-page" style="background: url('assets/images/gymnasium-bg.jpg') center/cover no-repeat fixed !important; min-height: 100vh; display: flex; justify-content: center; align-items: center;">
    <div style="position: relative; z-index: 1;" class="max-w-md w-full mx-auto p-6">
        <div class="bg-white shadow-2xl rounded-3xl p-10">
            <h1 class="text-3xl font-bold text-center mb-8">CBO Event Manager</h1>

            <?php if ($error): ?>
            <p class="bg-red-100 text-red-700 p-4 rounded-2xl text-center mb-6"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>

            <form method="POST">
                <input type="text" name="org_name" placeholder="Organization / Admin Name"
                       required class="w-full p-4 border border-gray-300 rounded-2xl mb-4"
                       value="<?php echo htmlspecialchars($orgName ?? ''); ?>">

                <input type="text" name="user_id" placeholder="Unique ID (e.g. ADM-001)"
                       required class="w-full p-4 border border-gray-300 rounded-2xl mb-4 uppercase"
                       value="<?php echo htmlspecialchars($userId ?? ''); ?>">

                <input type="password" name="password" placeholder="Password"
                       required class="w-full p-4 border border-gray-300 rounded-2xl mb-6">

                <button type="submit"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-4 rounded-2xl text-lg">
                    Login
                </button>
            </form>
        </div>
    </div>
</body>
</html>
