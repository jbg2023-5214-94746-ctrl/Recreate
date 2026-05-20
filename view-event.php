<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/wifi_check.php';
require_once __DIR__ . '/includes/helpers.php';

checkSchoolWifi();
requireLogin();

$user = getCurrentUser();
$pageTitle = 'Event Details - CBO Event Manager';

if (!isset($_SESSION['seen_events'])) {
    $_SESSION['seen_events'] = [];
}

$eventId = $_GET['id'] ?? 0;

$sql = "SELECT e.*, u.org_name FROM events e JOIN users u ON e.user_id = u.user_id WHERE e.id = :id";
$params = ['id' => $eventId];

if ($user['role'] === 'cbo') {
    $sql .= " AND e.user_id = :user_id";
    $params['user_id'] = $user['unique_id'];
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$event = $stmt->fetch();

if (!$event) {
    header('Location: my-events.php');
    exit;
}

// Mark this event as seen when CBO views it
if ($user['role'] === 'cbo') {
    if (!isset($_SESSION['seen_events'])) {
        $_SESSION['seen_events'] = [];
    }
    $_SESSION['seen_events'][$event['id']] = $event['updated_at'];
}

$canEdit = $user['role'] === 'cbo' && in_array($event['status'], ['pending', 'changes_requested']);
$canRequestAdjustment = $user['role'] === 'cbo' && $event['status'] === 'approved';

$successMsg = '';
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_adjustment'])) {
    $adjustFields = [];
    if (!empty($_POST['new_start_date'])) $adjustFields['start_date'] = $_POST['new_start_date'];
    if (!empty($_POST['new_end_date'])) $adjustFields['end_date'] = $_POST['new_end_date'];
    if (!empty($_POST['new_venue'])) $adjustFields['venue'] = trim($_POST['new_venue']);
    if (!empty($_POST['new_manager'])) $adjustFields['manager'] = trim($_POST['new_manager']);
    $reason = trim($_POST['adjustment_reason'] ?? '');

    if (empty($adjustFields)) {
        $errorMsg = 'Please select at least one field to adjust.';
    } else {
        $adjustDetails = json_encode([
            'requested_fields' => $adjustFields,
            'reason' => $reason,
            'requested_at' => date('Y-m-d H:i:s'),
        ]);

        $stmt = $pdo->prepare("UPDATE events SET status = 'request_for_change', admin_comments = :details WHERE id = :id");
        $stmt->execute(['details' => $adjustDetails, 'id' => $eventId]);

        $successMsg = '✅ Adjustment request sent to admin. Waiting for approval.';
        $stmt = $pdo->prepare("SELECT e.*, u.org_name FROM events e JOIN users u ON e.user_id = u.user_id WHERE e.id = :id");
        $stmt->execute(['id' => $eventId]);
        $event = $stmt->fetch();
    }
}
?>
<?php include __DIR__ . '/components/header.php'; ?>
<?php include __DIR__ . '/components/sidebar.php'; ?>

<main class="ml-72 p-8 overflow-auto">
    <a href="<?php echo $user['role'] === 'admin' ? 'admin-panel.php' : 'my-events.php'; ?>" class="inline-flex items-center text-blue-600 hover:underline mb-6">← Back</a>

    <?php if ($successMsg): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-6 py-4 rounded-2xl mb-6"><?php echo $successMsg; ?></div>
    <?php endif; ?>

    <?php if ($errorMsg): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-6 py-4 rounded-2xl mb-6"><?php echo htmlspecialchars($errorMsg); ?></div>
    <?php endif; ?>

    <div class="bg-white rounded-3xl shadow-xl p-10 max-w-3xl">
        <h2 class="text-3xl font-bold mb-2"><?php echo htmlspecialchars($event['title']); ?></h2>
        <p class="text-gray-600">By: <strong><?php echo htmlspecialchars($event['org_name']); ?></strong></p>

        <div class="grid grid-cols-2 gap-8 mt-10">
            <div>
                <p class="text-sm text-gray-500">Start Date</p>
                <p class="text-xl"><?php echo formatFullDate($event['start_date']); ?></p>
            </div>
            <div>
                <p class="text-sm text-gray-500">End Date</p>
                <p class="text-xl"><?php echo formatFullDate($event['end_date']); ?></p>
            </div>
        </div>

        <div class="mt-8">
            <p class="text-sm text-gray-500">Venue</p>
            <p class="text-xl"><?php echo htmlspecialchars($event['venue']); ?></p>
        </div>

        <div class="mt-8">
            <p class="text-sm text-gray-500">Event Manager</p>
            <p class="text-xl"><?php echo htmlspecialchars($event['manager']); ?></p>
        </div>

        <div class="mt-10">
            <p class="text-sm text-gray-500 mb-2">Status</p>
            <span class="px-5 py-2 rounded-2xl text-lg font-medium <?php echo getStatusBadge($event['status']); ?>">
                <?php echo ucfirst(str_replace('_', ' ', $event['status'])); ?>
            </span>
        </div>

        <?php if (!empty($event['admin_comments']) && $event['status'] !== 'request_for_change'): ?>
        <div class="mt-10 bg-yellow-50 p-6 rounded-2xl">
            <p class="font-semibold text-yellow-800">Admin Comments:</p>
            <p class="mt-2"><?php echo nl2br(htmlspecialchars($event['admin_comments'])); ?></p>
        </div>
        <?php endif; ?>

        <?php if ($event['status'] === 'request_for_change'): ?>
        <div class="mt-10 bg-blue-50 p-6 rounded-2xl">
            <p class="font-semibold text-blue-800">⏳ Adjustment Request Pending</p>
            <p class="mt-2 text-sm text-gray-600">Your request has been sent to the admin for review.</p>
        </div>
        <?php endif; ?>

        <?php if ($canEdit): ?>
        <div class="mt-10 flex gap-4">
            <a href="edit-event.php?id=<?php echo $event['id']; ?>"
               class="inline-block bg-amber-600 hover:bg-amber-700 text-white px-8 py-4 rounded-2xl font-semibold">
                ✏️ Edit Event Details
            </a>
        </div>
        <?php endif; ?>

        <?php if ($canRequestAdjustment): ?>
        <div class="mt-4">
            <button onclick="document.getElementById('adjustmentModal').classList.remove('hidden')"
                    class="inline-block bg-blue-600 hover:bg-blue-700 text-white px-8 py-4 rounded-2xl font-semibold">
                📝 Request Adjustment
            </button>
        </div>
        <?php endif; ?>
    </div>
</main>

<div id="adjustmentModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-3xl max-w-lg w-full mx-4 shadow-2xl max-h-[90vh] overflow-y-auto">
        <div class="p-8">
            <div class="flex justify-between items-start mb-6">
                <h3 class="text-2xl font-bold">Request Adjustment</h3>
                <button onclick="document.getElementById('adjustmentModal').classList.add('hidden')" class="text-gray-500 hover:text-gray-700">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form method="POST">
                <div class="space-y-4">
                    <div class="bg-gray-50 p-4 rounded-2xl">
                        <p class="text-sm font-medium mb-3">Select fields to adjust:</p>

                        <label class="flex items-center gap-3 mb-3 cursor-pointer">
                            <input type="checkbox" id="chk_dates" class="w-4 h-4 text-blue-600" onchange="toggleField('dateFields')">
                            <span>Change Dates</span>
                        </label>
                        <div id="dateFields" class="hidden grid grid-cols-2 gap-3 ml-7">
                            <div>
                                <label class="text-xs text-gray-500">New Start Date</label>
                                <input type="date" name="new_start_date" class="w-full p-2 border border-gray-300 rounded-xl text-sm">
                            </div>
                            <div>
                                <label class="text-xs text-gray-500">New End Date</label>
                                <input type="date" name="new_end_date" class="w-full p-2 border border-gray-300 rounded-xl text-sm">
                            </div>
                        </div>

                        <label class="flex items-center gap-3 mb-3 cursor-pointer">
                            <input type="checkbox" id="chk_venue" class="w-4 h-4 text-blue-600" onchange="toggleField('venueField')">
                            <span>Change Venue</span>
                        </label>
                        <div id="venueField" class="hidden ml-7 mb-3">
                            <input type="text" name="new_venue" placeholder="New venue" class="w-full p-2 border border-gray-300 rounded-xl text-sm">
                        </div>

                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="checkbox" id="chk_manager" class="w-4 h-4 text-blue-600" onchange="toggleField('managerField')">
                            <span>Change Event Manager</span>
                        </label>
                        <div id="managerField" class="hidden ml-7 mt-2">
                            <input type="text" name="new_manager" placeholder="New event manager" class="w-full p-2 border border-gray-300 rounded-xl text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2">Reason for Adjustment</label>
                        <textarea name="adjustment_reason" rows="3" placeholder="Explain why you need this adjustment..."
                                  class="w-full p-3 border border-gray-300 rounded-xl text-sm"></textarea>
                    </div>
                </div>

                <div class="flex gap-3 mt-6">
                    <button type="submit" name="request_adjustment"
                            class="flex-1 bg-blue-600 hover:bg-blue-700 text-white py-3 rounded-2xl font-semibold">
                        Submit Request
                    </button>
                    <button type="button" onclick="document.getElementById('adjustmentModal').classList.add('hidden')"
                            class="px-6 py-3 bg-gray-200 hover:bg-gray-300 rounded-2xl font-semibold">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleField(id) {
    const el = document.getElementById(id);
    el.classList.toggle('hidden');
    const inputs = el.querySelectorAll('input');
    inputs.forEach(input => {
        if (el.classList.contains('hidden')) {
            input.removeAttribute('required');
            input.value = '';
        }
    });
}
</script>

<?php include __DIR__ . '/components/footer.php'; ?>
