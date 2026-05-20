<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/wifi_check.php';
require_once __DIR__ . '/includes/helpers.php';

checkSchoolWifi();
requireCbo();

$user = getCurrentUser();
$pageTitle = 'My Events - CBO Event Manager';

if (!isset($_SESSION['seen_events'])) {
    $_SESSION['seen_events'] = [];
}

$stmt = $pdo->prepare("SELECT * FROM events WHERE user_id = :user_id ORDER BY created_at DESC");
$stmt->execute(['user_id' => $user['unique_id']]);
$events = $stmt->fetchAll();

// Count unread: events with admin comments that haven't been seen or have been updated since last seen
$unreadCount = 0;
foreach ($events as $e) {
    if (in_array($e['status'], ['approved', 'changes_requested']) && !empty($e['admin_comments'])) {
        $lastSeen = $_SESSION['seen_events'][$e['id']] ?? null;
        if ($lastSeen === null || $e['updated_at'] > $lastSeen) {
            $unreadCount++;
        }
    }
}

// Mark all events on this page as seen with current timestamp
foreach ($events as $e) {
    $_SESSION['seen_events'][$e['id']] = $e['updated_at'];
}

// Clean up: remove entries for events that no longer exist
$validIds = [];
foreach ($events as $e) {
    $validIds[] = $e['id'];
}
$_SESSION['seen_events'] = array_intersect_key($_SESSION['seen_events'], array_flip($validIds));
?>
<?php include __DIR__ . '/components/header.php'; ?>
<?php include __DIR__ . '/components/sidebar.php'; ?>

<main class="ml-72 p-8 overflow-auto">
    <h2 class="text-3xl font-bold mb-8">My Events</h2>

    <?php if ($unreadCount > 0): ?>
    <div class="bg-yellow-100 border border-yellow-400 text-yellow-800 px-6 py-4 rounded-2xl mb-6 flex items-center gap-3">
        <span class="text-2xl">⚠️</span>
        <strong>You have <?php echo $unreadCount; ?> new response<?php echo $unreadCount > 1 ? 's' : ''; ?> from the Admin.</strong>
    </div>
    <?php endif; ?>

    <?php if ($_GET['success'] ?? ''): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-6 py-4 rounded-2xl mb-6">
        Event booked successfully! Waiting for admin review.
    </div>
    <?php endif; ?>

    <div class="bg-white rounded-3xl shadow overflow-hidden">
        <table class="w-full">
            <thead class="bg-gray-800 text-white">
                <tr>
                    <th class="p-4 text-left">Event Title</th>
                    <th class="p-4 text-left">Date</th>
                    <th class="p-4 text-left">Venue</th>
                    <th class="p-4 text-left">Status</th>
                    <th class="p-4 text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($events)): ?>
                <tr>
                    <td colspan="5" class="p-12 text-center text-gray-500">You haven't booked any events yet.</td>
                </tr>
                <?php else: foreach ($events as $event): ?>
                <tr class="border-b hover:bg-gray-50">
                    <td class="p-4 font-medium">
                        <?php if ($event['status'] === 'changes_requested'): ?>
                        <span class="text-red-500 font-bold mr-1" title="Admin has requested changes">!</span>
                        <?php endif; ?>
                        <?php echo htmlspecialchars($event['title']); ?>
                    </td>
                    <td class="p-4">
                        <?php echo formatDate($event['start_date']); ?>
                        <?php if ($event['start_date'] !== $event['end_date']): ?>
                        - <?php echo formatDate($event['end_date']); ?>
                        <?php endif; ?>
                    </td>
                    <td class="p-4"><?php echo htmlspecialchars($event['venue']); ?></td>
                    <td class="p-4">
                        <span class="px-3 py-1 rounded-full text-sm <?php echo getStatusBadge($event['status']); ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $event['status'])); ?>
                        </span>
                    </td>
                    <td class="p-4 text-center">
                        <a href="view-event.php?id=<?php echo $event['id']; ?>"
                           class="text-blue-600 hover:underline font-medium">View Details →</a>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</main>

<?php include __DIR__ . '/components/footer.php'; ?>
