<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/wifi_check.php';

checkSchoolWifi();
requireLogin();

$user = getCurrentUser();
$pageTitle = 'Dashboard - CBO Event Manager';
?>
<?php include __DIR__ . '/components/header.php'; ?>
<?php include __DIR__ . '/components/sidebar.php'; ?>

<main class="ml-72 p-8 overflow-auto">
    <h2 class="text-4xl font-bold mb-2">Welcome back, <?php echo htmlspecialchars($user['org_name']); ?>!</h2>
    <p class="text-gray-600 mb-8">ID: <?php echo htmlspecialchars($user['unique_id']); ?></p>

    <div class="max-w-2xl">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-semibold">📅 This Month's Events</h3>
            <a href="calendar.php" class="text-blue-600 hover:underline text-sm">Full Calendar →</a>
        </div>

        <?php
        $type = 'mini';
        include __DIR__ . '/components/calendar.php';
        ?>
    </div>
</main>

<?php include __DIR__ . '/components/footer.php'; ?>
