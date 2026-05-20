<?php
// sidebar.php
require_once __DIR__ . '/../config/db.php';

$role = $_SESSION['role'] ?? '';
$org_name = $_SESSION['org_name'] ?? '';
$user_id = $_SESSION['unique_id'] ?? '';
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="w-72 bg-gray-900 text-white p-6 flex flex-col h-screen fixed left-0 top-0">
    <h1 class="text-2xl font-bold mb-6">CBO Event Manager</h1>

    <div class="mb-8 p-4 bg-gray-800 rounded-2xl">
        <p class="text-gray-400 text-sm">Logged in as:</p>
        <p class="font-semibold"><?= htmlspecialchars($org_name) ?></p>
        <p class="text-blue-400 text-sm"><?= htmlspecialchars($user_id) ?></p>
    </div>

    <nav class="space-y-2 flex-1">
        <a href="dashboard.php" class="block px-4 py-3 hover:bg-gray-800 rounded-xl <?= $current_page == 'dashboard.php' ? 'bg-gray-700' : '' ?>">
            🏠 Dashboard
        </a>
        <a href="calendar.php" class="block px-4 py-3 hover:bg-gray-800 rounded-xl <?= $current_page == 'calendar.php' ? 'bg-gray-700' : '' ?>">
            📅 Full Calendar
        </a>

        <?php if ($role === 'cbo'): ?>
        <a href="my-events.php" class="block px-4 py-3 hover:bg-gray-800 rounded-xl flex items-center gap-2 <?= $current_page == 'my-events.php' ? 'bg-gray-700' : '' ?>">
             My Events
            <?php
            if (!isset($_SESSION['seen_events'])) {
                $_SESSION['seen_events'] = [];
            }
            $notifStmt = $pdo->prepare("SELECT id, admin_comments, updated_at FROM events WHERE user_id = :user_id AND status IN ('approved','changes_requested')");
            $notifStmt->execute(['user_id' => $_SESSION['user_id']]);
            $unreadEvents = $notifStmt->fetchAll();
            $hasUnread = false;
            foreach ($unreadEvents as $ev) {
                if (!empty($ev['admin_comments'])) {
                    $lastSeen = $_SESSION['seen_events'][$ev['id']] ?? null;
                    if ($lastSeen === null || $ev['updated_at'] > $lastSeen) {
                        $hasUnread = true;
                        break;
                    }
                }
            }
            if ($hasUnread): ?>
                <span class="bg-red-500 text-white text-xs px-2 py-0.5 rounded-full">!</span>
            <?php endif; ?>
        </a>
        <?php endif; ?>

        <?php if ($role === 'cbo'): ?>
            <a href="book-event.php" class="block px-4 py-3 hover:bg-gray-800 rounded-xl <?= $current_page == 'book-event.php' ? 'bg-gray-700' : '' ?>">
                ➕ Book New Event
            </a>
        <?php endif; ?>

        <?php if ($role === 'admin'): ?>
            <a href="admin-panel.php" class="block px-4 py-3 hover:bg-gray-800 rounded-xl <?= $current_page == 'admin-panel.php' ? 'bg-gray-700' : '' ?>">
                ⚙️ Admin Panel
            </a>
        <?php endif; ?>
    </nav>

    <a href="logout.php" class="block px-4 py-3 hover:bg-red-700 rounded-xl mt-auto">
        🚪 Logout
    </a>
</div>
