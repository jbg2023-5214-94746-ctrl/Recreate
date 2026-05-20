<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/wifi_check.php';
require_once __DIR__ . '/includes/helpers.php';

checkSchoolWifi();
requireAdmin();

$user = getCurrentUser();
$pageTitle = 'Admin Panel - CBO Event Manager';
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $eventId = $_POST['event_id'] ?? 0;
    $action = $_POST['action'];
    $comments = trim($_POST['comments'] ?? '');

    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = :id");
    $stmt->execute(['id' => $eventId]);
    $targetEvent = $stmt->fetch();

    if ($targetEvent['status'] === 'request_for_change') {
        $adjustData = json_decode($targetEvent['admin_comments'], true);
        $requestedFields = $adjustData['requested_fields'] ?? [];

        if ($action === 'approve') {
            $updates = [];
            if (!empty($requestedFields['start_date'])) $updates['start_date'] = $requestedFields['start_date'];
            if (!empty($requestedFields['end_date'])) $updates['end_date'] = $requestedFields['end_date'];
            if (!empty($requestedFields['venue'])) $updates['venue'] = $requestedFields['venue'];
            if (!empty($requestedFields['manager'])) $updates['manager'] = $requestedFields['manager'];

            if (!empty($updates)) {
                $setClauses = [];
                foreach ($updates as $field => $value) {
                    $setClauses[] = "$field = :$field";
                }
                $setClauses[] = "status = 'approved'";
                $setClauses[] = "admin_comments = :comments";

                $params = $updates;
                $params['comments'] = "Change request approved: " . $comments;
                $params['id'] = $eventId;

                $sql = "UPDATE events SET " . implode(', ', $setClauses) . " WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
            }
        } elseif ($action === 'reject') {
            $stmt = $pdo->prepare("UPDATE events SET status = 'approved', admin_comments = :comments WHERE id = :id");
            $stmt->execute(['comments' => "Change request denied: " . $comments, 'id' => $eventId]);
        } elseif ($action === 'changes') {
            $stmt = $pdo->prepare("UPDATE events SET status = 'changes_requested', admin_comments = :comments WHERE id = :id");
            $stmt->execute(['comments' => $comments, 'id' => $eventId]);
        }
    } else {
        $statusMap = [
            'approve' => 'approved',
            'reject' => 'cancelled',
            'changes' => 'changes_requested',
        ];

        if (isset($statusMap[$action])) {
            $stmt = $pdo->prepare("UPDATE events SET status = :status, admin_comments = :comments WHERE id = :id");
            $stmt->execute([
                'status' => $statusMap[$action],
                'comments' => $comments,
                'id' => $eventId,
            ]);
        } else {
            $error = 'Invalid action.';
        }
    }

    $success = 'Event updated successfully.';
}

$stmt = $pdo->query("SELECT e.*, u.org_name FROM events e JOIN users u ON e.user_id = u.user_id ORDER BY CASE e.status WHEN 'request_for_change' THEN 1 WHEN 'pending' THEN 2 WHEN 'changes_requested' THEN 3 ELSE 4 END, e.created_at DESC");
$events = $stmt->fetchAll();
foreach ($events as &$ev) {
    if (!empty($ev['proposal_path']) && file_exists($ev['proposal_path'])) {
        $ev['proposal_path'] = fileToUrl($ev['proposal_path']);
    }
}
?>
<?php include __DIR__ . '/components/header.php'; ?>
<?php include __DIR__ . '/components/sidebar.php'; ?>

<main class="ml-72 p-8 overflow-auto">
    <h2 class="text-3xl font-bold mb-8">Admin Panel - Event Review</h2>

    <?php if ($success): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-6 py-4 rounded-2xl mb-6">
        <?php echo htmlspecialchars($success); ?>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-6 py-4 rounded-2xl mb-6">
        <?php echo htmlspecialchars($error); ?>
    </div>
    <?php endif; ?>

    <div class="bg-white rounded-3xl shadow overflow-hidden">
        <table class="w-full">
            <thead class="bg-gray-800 text-white">
                <tr>
                    <th class="p-4 text-left">Event Title</th>
                    <th class="p-4 text-left">CBO</th>
                    <th class="p-4 text-left">Date</th>
                    <th class="p-4 text-left">Venue</th>
                    <th class="p-4 text-left">Status</th>
                    <th class="p-4 text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($events as $event): ?>
                <tr class="border-b hover:bg-gray-50">
                    <td class="p-4 font-medium"><?php echo htmlspecialchars($event['title']); ?></td>
                    <td class="p-4"><?php echo htmlspecialchars($event['org_name']); ?></td>
                    <td class="p-4 text-sm">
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
                        <button onclick='showReviewModal(<?php echo json_encode($event, JSON_HEX_APOS | JSON_UNESCAPED_SLASHES); ?>)'
                                class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-xl text-sm">
                            Review
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>

<div id="reviewModal" class="hidden fixed inset-0 bg-black bg-opacity-70 flex items-center justify-center z-50">
    <div class="bg-white rounded-3xl max-w-3xl w-full mx-4 max-h-[90vh] overflow-auto">
        <div class="p-8" id="modalContent"></div>
    </div>
</div>

<script>
function showReviewModal(event) {
    const content = document.getElementById('modalContent');
    const isRequestForChange = event.status === 'request_for_change';
    let comparisonHtml = '';

    if (isRequestForChange) {
        let data;
        try {
            data = JSON.parse(event.admin_comments || '{}');
        } catch(e) {
            data = {};
        }
        const fields = data.requested_fields || {};
        const reason = data.reason || 'No reason provided';

        const arrow = `<span class="text-blue-500 font-bold text-lg mx-2">→</span>`;

        let rows = '';

        if (fields.start_date || fields.end_date) {
            const oldStart = event.start_date;
            const oldEnd = event.end_date;
            const newStart = fields.start_date || oldStart;
            const newEnd = fields.end_date || oldEnd;
            const startChanged = fields.start_date && fields.start_date !== oldStart;
            const endChanged = fields.end_date && fields.end_date !== oldEnd;
            rows += `
                <tr class="border-b">
                    <td class="py-3 font-medium text-gray-700 align-top w-24">
                        📅 Dates
                    </td>
                    <td class="py-3 text-gray-500 align-top">
                        ${oldStart}<br>${oldEnd !== oldStart ? oldEnd : ''}
                    </td>
                    <td class="py-3 text-center align-top text-blue-500">
                        ${arrow}
                    </td>
                    <td class="py-3 font-semibold align-top ${startChanged || endChanged ? 'text-green-700' : 'text-gray-400'}">
                        ${startChanged ? newStart : oldStart}<br>
                        ${endChanged ? newEnd : (oldEnd !== oldStart ? oldEnd : '')}
                        ${(!startChanged && !endChanged) ? '<span class="text-gray-400 text-xs">(no change)</span>' : ''}
                    </td>
                </tr>
            `;
        }

        if (fields.venue) {
            const venueChanged = fields.venue !== event.venue;
            rows += `
                <tr class="border-b">
                    <td class="py-3 font-medium text-gray-700 align-top">
                        📍 Venue
                    </td>
                    <td class="py-3 text-gray-500 align-top">
                        ${event.venue}
                    </td>
                    <td class="py-3 text-center align-top text-blue-500">
                        ${arrow}
                    </td>
                    <td class="py-3 font-semibold align-top ${venueChanged ? 'text-green-700' : 'text-gray-400'}">
                        ${fields.venue}
                        ${!venueChanged ? '<span class="text-gray-400 text-xs">(no change)</span>' : ''}
                    </td>
                </tr>
            `;
        }

        if (fields.manager) {
            const managerChanged = fields.manager !== event.manager;
            rows += `
                <tr>
                    <td class="py-3 font-medium text-gray-700 align-top">
                        👤 Manager
                    </td>
                    <td class="py-3 text-gray-500 align-top">
                        ${event.manager}
                    </td>
                    <td class="py-3 text-center align-top text-blue-500">
                        ${arrow}
                    </td>
                    <td class="py-3 font-semibold align-top ${managerChanged ? 'text-green-700' : 'text-gray-400'}">
                        ${fields.manager}
                        ${!managerChanged ? '<span class="text-gray-400 text-xs">(no change)</span>' : ''}
                    </td>
                </tr>
            `;
        }

        comparisonHtml = `
            <div class="bg-blue-50 border-l-4 border-blue-500 rounded-xl p-5 mb-6">
                <p class="text-sm font-bold text-blue-800 mb-3">📝 Request for Change</p>
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-xs text-gray-500 uppercase">
                            <th class="pb-2 text-left"></th>
                            <th class="pb-2 text-left">Current</th>
                            <th class="pb-2 text-center"></th>
                            <th class="pb-2 text-left">Requested</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${rows}
                    </tbody>
                </table>
                <div class="mt-4 pt-4 border-t border-blue-200">
                    <p class="text-sm text-gray-600"><strong>Reason:</strong> ${reason}</p>
                </div>
            </div>
        `;
    }

    content.innerHTML = `
        <h3 class="text-2xl font-bold mb-1">${event.title}</h3>
        <p class="text-gray-600 mb-6">By: <strong>${event.org_name}</strong></p>
        ${comparisonHtml}
        <div class="grid grid-cols-2 gap-6 text-sm mb-6">
            <div><strong>Start Date:</strong> ${event.start_date}</div>
            <div><strong>End Date:</strong> ${event.end_date}</div>
            <div><strong>Venue:</strong> ${event.venue}</div>
            <div><strong>Manager:</strong> ${event.manager}</div>
        </div>
        ${event.proposal_path ? `
        <div class="mb-6">
            <strong>Proposal Document:</strong><br>
            <a href="${event.proposal_path}" target="_blank"
               class="text-blue-600 hover:underline inline-flex items-center gap-2 mt-1">
                📄 View / Download Proposal
            </a>
        </div>` : ''}
        <form method="POST" class="mt-6">
            <input type="hidden" name="event_id" value="${event.id}">
            <textarea name="comments" rows="4" placeholder="Write comments or required changes..."
                      class="w-full p-4 border border-gray-300 rounded-2xl"></textarea>
            <div class="grid grid-cols-3 gap-4 mt-6">
                <button type="submit" name="action" value="approve"
                        class="py-4 bg-green-600 hover:bg-green-700 text-white rounded-2xl font-semibold">
                    ✅ Approve
                </button>
                <button type="submit" name="action" value="changes"
                        class="py-4 bg-purple-600 hover:bg-purple-700 text-white rounded-2xl font-semibold">
                    ✏️ Request Changes
                </button>
                <button type="submit" name="action" value="reject"
                        class="py-4 bg-red-600 hover:bg-red-700 text-white rounded-2xl font-semibold">
                    ❌ Reject
                </button>
            </div>
        </form>
        <button onclick="document.getElementById('reviewModal').classList.add('hidden')" class="mt-6 w-full text-gray-500 hover:text-gray-700 py-3">
            Cancel
        </button>
    `;
    document.getElementById('reviewModal').classList.remove('hidden');
}
</script>

<?php include __DIR__ . '/components/footer.php'; ?>
