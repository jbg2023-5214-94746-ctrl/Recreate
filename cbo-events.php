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

$stmt = $pdo->prepare("SELECT * FROM events WHERE user_id = :user_id ORDER BY CASE status WHEN 'changes_requested' THEN 1 WHEN 'pending' THEN 2 ELSE 3 END, created_at DESC");
$stmt->execute(['user_id' => $user['unique_id']]);
$events = $stmt->fetchAll();

// Count unread events (have admin comments and not yet seen or updated since last seen)
$unreadCount = 0;
foreach ($events as $e) {
    if (in_array($e['status'], ['approved', 'changes_requested']) && !empty($e['admin_comments'])) {
        $lastSeen = $_SESSION['seen_events'][$e['id']] ?? null;
        if ($lastSeen === null || $e['updated_at'] > $lastSeen) {
            $unreadCount++;
        }
    }
}

// Mark all events on this page as seen
foreach ($events as $e) {
    $_SESSION['seen_events'][$e['id']] = $e['updated_at'];
}

// Clean up: remove entries for events that no longer exist
$validIds = [];
foreach ($events as $e) {
    $validIds[] = $e['id'];
}
$_SESSION['seen_events'] = array_intersect_key($_SESSION['seen_events'], array_flip($validIds));

if (isset($_POST['submit_changes'])) {
    $eventId = (int)$_POST['event_id'];
    $changeDetails = trim($_POST['change_details'] ?? '');

    $stmt = $pdo->prepare("UPDATE events SET change_request_details = :details, status = 'pending', admin_comments = NULL WHERE id = :id AND user_id = :user_id");
    $stmt->execute(['details' => $changeDetails, 'id' => $eventId, 'user_id' => $user['unique_id']]);

    unset($_SESSION['seen_events'][$eventId]);
    header('Location: cbo-events.php?success=1');
    exit;
}

$stats = ['pending' => 0, 'approved' => 0, 'changes_requested' => 0, 'completed' => 0];
foreach ($events as $e) {
    if (isset($stats[$e['status']])) $stats[$e['status']]++;
}
?>
<?php include __DIR__ . '/components/header.php'; ?>
<?php include __DIR__ . '/components/sidebar.php'; ?>

<main class="ml-72 p-8 overflow-auto">
    <div class="max-w-6xl mx-auto">
        <h2 class="text-3xl font-bold mb-2">My Events</h2>
        <p class="text-gray-600 mb-8">Track all your submitted events and respond to admin feedback</p>

        <?php if ($unreadCount > 0): ?>
        <div class="bg-yellow-100 border border-yellow-400 text-yellow-800 px-6 py-4 rounded-2xl mb-6 flex items-center gap-3">
            <span class="text-2xl">⚠️</span>
            <strong>You have <?php echo $unreadCount; ?> new response<?php echo $unreadCount > 1 ? 's' : ''; ?> from the Admin.</strong>
        </div>
        <?php endif; ?>

        <?php if ($_GET['success'] ?? ''): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-6 py-4 rounded-2xl mb-6">
            ✅ Changes submitted successfully! Your event is now pending re-approval.
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-yellow-50 rounded-2xl p-4 text-center border border-yellow-200">
                <div class="text-2xl font-bold text-yellow-700"><?php echo $stats['pending']; ?></div>
                <div class="text-sm text-yellow-600">Pending Approval</div>
            </div>
            <div class="bg-purple-50 rounded-2xl p-4 text-center border border-purple-200">
                <div class="text-2xl font-bold text-purple-700"><?php echo $stats['changes_requested']; ?></div>
                <div class="text-sm text-purple-600">Need Changes</div>
            </div>
            <div class="bg-green-50 rounded-2xl p-4 text-center border border-green-200">
                <div class="text-2xl font-bold text-green-700"><?php echo $stats['approved']; ?></div>
                <div class="text-sm text-green-600">Approved</div>
            </div>
            <div class="bg-blue-50 rounded-2xl p-4 text-center border border-blue-200">
                <div class="text-2xl font-bold text-blue-700"><?php echo $stats['completed']; ?></div>
                <div class="text-sm text-blue-600">Completed</div>
            </div>
        </div>

        <div class="space-y-4">
            <?php if (empty($events)): ?>
            <div class="bg-white rounded-2xl shadow-lg p-12 text-center">
                <h3 class="text-xl font-semibold text-gray-700 mb-2">No Events Yet</h3>
                <p class="text-gray-500 mb-6">You haven't submitted any events yet.</p>
                <a href="book-event.php" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-xl inline-block transition">
                    + Book Your First Event
                </a>
            </div>
            <?php else: foreach ($events as $event): ?>
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden border-l-8
                <?php echo $event['status'] === 'changes_requested' ? 'border-purple-500' : ''; ?>
                <?php echo $event['status'] === 'pending' ? 'border-yellow-500' : ''; ?>
                <?php echo $event['status'] === 'approved' ? 'border-green-500' : ''; ?>
                <?php echo $event['status'] === 'cancelled' ? 'border-red-500' : ''; ?>
                <?php echo $event['status'] === 'completed' ? 'border-blue-500' : ''; ?>">
                <div class="p-6">
                    <div class="flex justify-between items-start mb-4">
                        <div class="flex-1">
                            <h3 class="text-xl font-bold text-gray-800 mb-2"><?php echo htmlspecialchars($event['title']); ?></h3>
                            <div class="flex flex-wrap gap-2 mb-3">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold <?php echo getStatusBadge($event['status']); ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $event['status'])); ?>
                                </span>
                                <span class="px-3 py-1 bg-gray-100 rounded-full text-xs text-gray-600">
                                    📍 <?php echo htmlspecialchars($event['venue']); ?>
                                </span>
                                <span class="px-3 py-1 bg-gray-100 rounded-full text-xs text-gray-600">
                                    👤 <?php echo htmlspecialchars($event['manager']); ?>
                                </span>
                            </div>
                            <p class="text-sm text-gray-500">
                                📅 <?php echo formatDate($event['start_date']); ?> → <?php echo formatDate($event['end_date']); ?>
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="text-xs text-gray-400">Submitted: <?php echo formatDate($event['created_at']); ?></p>
                        </div>
                    </div>

                    <?php if (!empty($event['admin_comments'])): ?>
                    <div class="bg-purple-50 border-l-4 border-purple-500 p-4 rounded-lg mb-4">
                        <p class="text-sm font-semibold text-purple-800 mb-1">📝 Admin Feedback:</p>
                        <p class="text-gray-700 text-sm"><?php echo nl2br(htmlspecialchars($event['admin_comments'])); ?></p>
                    </div>
                    <?php endif; ?>

                    <?php if ($event['status'] === 'changes_requested'): ?>
                    <div class="bg-yellow-50 border border-yellow-300 rounded-xl p-4 mt-4">
                        <div class="flex items-center justify-between flex-wrap gap-4">
                            <div>
                                <p class="text-sm font-semibold text-yellow-800 mb-1">✏️ Changes Required</p>
                                <p class="text-sm text-gray-600">Admin has requested changes to this event.</p>
                            </div>
                            <a href="edit-event.php?id=<?php echo $event['id']; ?>"
                               class="bg-purple-600 hover:bg-purple-700 text-white px-6 py-3 rounded-xl text-sm font-semibold transition inline-flex items-center gap-2">
                                ✏️ Edit & Resubmit Event
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($event['proposal_path'] && file_exists($event['proposal_path'])): ?>
                    <div class="mt-4 pt-4 border-t">
                        <a href="<?php echo htmlspecialchars(fileToUrl($event['proposal_path'])); ?>" target="_blank"
                           class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                            📎 View Proposal Document →
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</main>

<?php include __DIR__ . '/components/footer.php'; ?>
