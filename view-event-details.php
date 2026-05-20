<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/wifi_check.php';
require_once __DIR__ . '/includes/helpers.php';

checkSchoolWifi();
requireAdmin();

$user = getCurrentUser();
$pageTitle = 'Event Details - CBO Event Manager';

$eventId = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("SELECT e.*, u.org_name as cbo_name, u.user_id as cbo_user_id FROM events e JOIN users u ON e.user_id = u.user_id WHERE e.id = :id");
$stmt->execute(['id' => $eventId]);
$event = $stmt->fetch();

if (!$event) {
    header('Location: admin-panel.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $action = $_POST['action'];
    $comments = trim($_POST['admin_comments'] ?? '');

    $statusMap = [
        'approve' => 'approved',
        'reject' => 'cancelled',
        'changes' => 'changes_requested',
    ];

    if (isset($statusMap[$action])) {
        $stmt = $pdo->prepare("UPDATE events SET status = :status, admin_comments = :comments WHERE id = :id");
        $stmt->execute(['status' => $statusMap[$action], 'comments' => $comments, 'id' => $eventId]);

        $stmt = $pdo->prepare("SELECT e.*, u.org_name as cbo_name, u.user_id as cbo_user_id FROM events e JOIN users u ON e.user_id = u.user_id WHERE e.id = :id");
        $stmt->execute(['id' => $eventId]);
        $event = $stmt->fetch();
    }
}
?>
<?php include __DIR__ . '/components/header.php'; ?>

<div class="flex h-screen">
    <div class="w-72 bg-gray-900 text-white p-6 overflow-y-auto">
        <h1 class="text-2xl font-bold mb-6">Admin Panel</h1>
        <div class="mb-8 p-4 bg-gray-800 rounded-2xl">
            <p class="text-gray-400 text-sm">Logged in as:</p>
            <p class="font-semibold"><?php echo htmlspecialchars($user['org_name']); ?></p>
        </div>
        <nav class="space-y-2">
            <a href="dashboard.php" class="block px-4 py-3 hover:bg-gray-800 rounded-xl transition">🏠 Dashboard</a>
            <a href="calendar.php" class="block px-4 py-3 hover:bg-gray-800 rounded-xl transition">📅 Calendar</a>
            <a href="admin-panel.php" class="block px-4 py-3 hover:bg-gray-800 rounded-xl transition">⚙️ Admin Panel</a>
            <a href="reset-password.php" class="block px-4 py-3 hover:bg-gray-800 rounded-xl transition">🔑 Reset Password</a>
            <a href="logout.php" class="block px-4 py-3 hover:bg-red-700 rounded-xl transition mt-10">🚪 Logout</a>
        </nav>
    </div>

    <main class="flex-1 overflow-y-auto p-8">
        <div class="max-w-5xl mx-auto">
            <div class="mb-6 flex items-center justify-between">
                <a href="admin-panel.php" class="text-blue-600 hover:text-blue-800 flex items-center gap-2">← Back to Admin Panel</a>
                <span class="px-3 py-1 rounded-full text-sm font-semibold <?php echo getStatusBadge($event['status']); ?>">
                    <?php echo ucfirst(str_replace('_', ' ', $event['status'])); ?>
                </span>
            </div>

            <div class="bg-white rounded-2xl shadow-lg p-8 mb-6">
                <h1 class="text-3xl font-bold text-gray-800 mb-2"><?php echo htmlspecialchars($event['title']); ?></h1>
                <div class="flex gap-4 text-sm text-gray-600">
                    <span>📅 Created: <?php echo formatFullDate($event['created_at']); ?></span>
                    <span>🔄 Last Updated: <?php echo formatFullDate($event['updated_at']); ?></span>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-white rounded-2xl shadow-lg p-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">📋 Event Information</h2>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="text-sm text-gray-500 block">CBO Organization</label>
                                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($event['cbo_name']); ?></p>
                                <p class="text-xs text-gray-500">ID: <?php echo htmlspecialchars($event['cbo_user_id']); ?></p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500 block">Event Manager</label>
                                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($event['manager']); ?></p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500 block">Venue</label>
                                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($event['venue']); ?></p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500 block">Duration</label>
                                <p class="font-semibold text-gray-800">
                                    <?php echo formatDate($event['start_date']); ?> → <?php echo formatDate($event['end_date']); ?>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl shadow-lg p-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">💬 Admin Comments</h2>
                        <?php if (!empty($event['admin_comments'])): ?>
                        <div class="bg-blue-50 border-l-4 border-blue-500 p-4 rounded-lg mb-4">
                            <p class="text-gray-700"><?php echo nl2br(htmlspecialchars($event['admin_comments'])); ?></p>
                            <p class="text-xs text-gray-500 mt-2">Last comment from Admin</p>
                        </div>
                        <?php else: ?>
                        <p class="text-gray-500 italic">No comments yet.</p>
                        <?php endif; ?>

                        <form method="POST" class="mt-4">
                            <textarea name="admin_comments" rows="4"
                                      placeholder="Add your comments or feedback here..."
                                      class="w-full p-4 border border-gray-300 rounded-xl focus:outline-none focus:border-blue-500"><?php echo htmlspecialchars($event['admin_comments'] ?? ''); ?></textarea>
                            <div class="flex gap-3 mt-4">
                                <button type="submit" name="update_status" value="1"
                                        onclick="document.getElementById('actionInput').value='approve'; return confirm('Update event status?')"
                                        class="flex-1 bg-green-600 hover:bg-green-700 text-white font-semibold py-3 rounded-xl transition">
                                    ✅ Approve
                                </button>
                                <button type="submit" name="update_status" value="1"
                                        onclick="document.getElementById('actionInput').value='changes'; return confirm('Request changes for this event?')"
                                        class="flex-1 bg-purple-600 hover:bg-purple-700 text-white font-semibold py-3 rounded-xl transition">
                                    ✏️ Request Changes
                                </button>
                                <button type="submit" name="update_status" value="1"
                                        onclick="document.getElementById('actionInput').value='reject'; return confirm('Are you sure you want to reject this event?')"
                                        class="flex-1 bg-red-600 hover:bg-red-700 text-white font-semibold py-3 rounded-xl transition">
                                    ❌ Reject
                                </button>
                            </div>
                            <input type="hidden" name="action" id="actionInput" value="">
                        </form>
                    </div>

                    <?php if (!empty($event['change_request_details'])): ?>
                    <div class="bg-white rounded-2xl shadow-lg p-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">📝 Change Request History</h2>
                        <div class="bg-yellow-50 p-4 rounded-lg">
                            <p class="text-gray-700"><?php echo nl2br(htmlspecialchars($event['change_request_details'])); ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="space-y-6">
                    <div class="bg-white rounded-2xl shadow-lg p-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">📄 Proposal Document</h2>
                        <?php if ($event['proposal_path'] && file_exists($event['proposal_path'])): ?>
                        <div class="bg-green-50 p-4 rounded-lg">
                            <p class="text-sm text-gray-600 mb-2">File uploaded on <?php echo date('M j, Y', filemtime($event['proposal_path'])); ?></p>
                            <a href="<?php echo htmlspecialchars(fileToUrl($event['proposal_path'])); ?>" target="_blank"
                               class="inline-block bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm transition">
                                📎 View Proposal
                            </a>
                        </div>
                        <?php else: ?>
                        <p class="text-gray-500 italic">No proposal uploaded yet.</p>
                        <?php endif; ?>
                    </div>

                    <?php if ($event['status'] === 'completed'): ?>
                    <div class="bg-white rounded-2xl shadow-lg p-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">📋 Post-Event Documents</h2>
                        <?php if ($event['liquidation_path'] && file_exists($event['liquidation_path'])): ?>
                        <div class="mb-3">
                            <label class="text-sm text-gray-500 block">Liquidation Report</label>
                            <a href="<?php echo htmlspecialchars($event['liquidation_path']); ?>" target="_blank" class="text-blue-600 hover:text-blue-800 text-sm">View Document →</a>
                        </div>
                        <?php endif; ?>
                        <?php if ($event['photos_path'] && file_exists($event['photos_path'])): ?>
                        <div class="mb-3">
                            <label class="text-sm text-gray-500 block">Photo Documentation</label>
                            <a href="<?php echo htmlspecialchars($event['photos_path']); ?>" target="_blank" class="text-blue-600 hover:text-blue-800 text-sm">View Document →</a>
                        </div>
                        <?php endif; ?>
                        <?php if ($event['evaluation_path'] && file_exists($event['evaluation_path'])): ?>
                        <div class="mb-3">
                            <label class="text-sm text-gray-500 block">Evaluation Summary</label>
                            <a href="<?php echo htmlspecialchars($event['evaluation_path']); ?>" target="_blank" class="text-blue-600 hover:text-blue-800 text-sm">View Document →</a>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <div class="bg-white rounded-2xl shadow-lg p-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">⏱️ Event Timeline</h2>
                        <div class="space-y-3">
                            <div class="flex items-start gap-3">
                                <div class="w-2 h-2 bg-green-500 rounded-full mt-2"></div>
                                <div>
                                    <p class="font-semibold text-sm">Submitted</p>
                                    <p class="text-xs text-gray-500"><?php echo date('F j, Y g:i A', strtotime($event['created_at'])); ?></p>
                                </div>
                            </div>
                            <?php if ($event['updated_at'] !== $event['created_at']): ?>
                            <div class="flex items-start gap-3">
                                <div class="w-2 h-2 bg-blue-500 rounded-full mt-2"></div>
                                <div>
                                    <p class="font-semibold text-sm">Last Updated</p>
                                    <p class="text-xs text-gray-500"><?php echo date('F j, Y g:i A', strtotime($event['updated_at'])); ?></p>
                                </div>
                            </div>
                            <?php endif; ?>
                            <?php if ($event['status'] === 'approved'): ?>
                            <div class="flex items-start gap-3">
                                <div class="w-2 h-2 bg-green-500 rounded-full mt-2"></div>
                                <div>
                                    <p class="font-semibold text-sm">Approved</p>
                                    <p class="text-xs text-gray-500">Event is ready to proceed</p>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/components/footer.php'; ?>
